<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Controller;
use App\Services\Auditoria;
use App\Services\DoisFatores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DoisFatoresController extends Controller
{
    /**
     * Tentativas de código por usuário antes do bloqueio temporário (D30).
     */
    public const MAXIMO_TENTATIVAS = 5;

    private const SESSAO_SEGREDO_PENDENTE = 'dois_fatores.segredo_pendente';

    public function __construct(private DoisFatores $doisFatores) {}

    /**
     * Cadastro do autenticador no primeiro acesso, com QR Code.
     */
    public function configurar(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario->precisaDeDoisFatores()) {
            return redirect()->route('inicio');
        }

        if ($usuario->temDoisFatoresAtivo()) {
            return redirect()->route('dois-fatores.verificar');
        }

        $segredo = $request->session()->get(self::SESSAO_SEGREDO_PENDENTE)
            ?? tap($this->doisFatores->gerarSegredo(), fn (string $novo) => $request->session()->put(self::SESSAO_SEGREDO_PENDENTE, $novo));

        return view('auth.dois-fatores.configurar', [
            'qrCode' => $this->doisFatores->qrCodeSvg($usuario, $segredo),
            'segredo' => trim(chunk_split($segredo, 4, ' ')),
        ]);
    }

    public function ativar(Request $request): RedirectResponse
    {
        $request->validate(['codigo' => ['required', 'string']]);

        $usuario = $request->user();
        $segredo = $request->session()->get(self::SESSAO_SEGREDO_PENDENTE);

        if ($usuario->temDoisFatoresAtivo() || $segredo === null) {
            return redirect()->route('dois-fatores.configurar');
        }

        $this->garantirQueNaoEstaBloqueado($request);

        $codigos = $this->doisFatores->ativar($usuario, $segredo, $request->string('codigo')->toString());

        if ($codigos === null) {
            $this->registrarFalha($request);
        }

        RateLimiter::clear($this->chaveLimite($request));

        $request->session()->forget(self::SESSAO_SEGREDO_PENDENTE);
        $request->session()->regenerate();
        $request->session()->put(DoisFatores::SESSAO_VERIFICADO, $usuario->id);

        return redirect()->route('dois-fatores.codigos')->with(DoisFatores::SESSAO_CODIGOS, $codigos);
    }

    /**
     * Mostra os códigos de recuperação uma única vez, logo após a ativação.
     */
    public function codigos(Request $request): View|RedirectResponse
    {
        $codigos = $request->session()->get(DoisFatores::SESSAO_CODIGOS);

        if (! is_array($codigos)) {
            return redirect()->route('inicio');
        }

        return view('auth.dois-fatores.codigos', ['codigos' => $codigos]);
    }

    public function verificar(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();

        if (! $usuario->precisaDeDoisFatores()) {
            return redirect()->route('inicio');
        }

        if (! $usuario->temDoisFatoresAtivo()) {
            return redirect()->route('dois-fatores.configurar');
        }

        if ($request->session()->get(DoisFatores::SESSAO_VERIFICADO) === $usuario->id) {
            return redirect()->route('inicio');
        }

        return view('auth.dois-fatores.verificar', [
            'diasConfianca' => (int) config('auth.dois_fatores.confiar_navegador_dias'),
        ]);
    }

    public function confirmar(Request $request): RedirectResponse
    {
        $request->validate(['codigo' => ['required', 'string']]);

        $usuario = $request->user();

        if (! $usuario->temDoisFatoresAtivo()) {
            return redirect()->route('dois-fatores.configurar');
        }

        $this->garantirQueNaoEstaBloqueado($request);

        if (! $this->doisFatores->verificar($usuario, $request->string('codigo')->toString())) {
            $this->registrarFalha($request);
        }

        RateLimiter::clear($this->chaveLimite($request));

        $request->session()->regenerate();
        $request->session()->put(DoisFatores::SESSAO_VERIFICADO, $usuario->id);

        $resposta = redirect()->intended(route('inicio', absolute: false));

        if ($request->boolean('confiar_navegador')) {
            $resposta->withCookie($this->doisFatores->cookieNavegadorConfiavel($usuario));
        }

        return $resposta;
    }

    /**
     * Código errado conta como tentativa falha na auditoria (D14, D30).
     *
     * @throws ValidationException
     */
    private function registrarFalha(Request $request): never
    {
        RateLimiter::hit($this->chaveLimite($request));

        app(Auditoria::class)->registrar(
            acao: AcaoAuditoria::TentativaFalha,
            entidade: 'users',
            entidadeId: $request->user()->id,
            dadosDepois: ['etapa' => 'dois_fatores'],
        );

        throw ValidationException::withMessages([
            'codigo' => 'Código inválido. Confira o código no aplicativo autenticador e tente de novo.',
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function garantirQueNaoEstaBloqueado(Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($this->chaveLimite($request), self::MAXIMO_TENTATIVAS)) {
            return;
        }

        throw ValidationException::withMessages([
            'codigo' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->chaveLimite($request))]),
        ]);
    }

    private function chaveLimite(Request $request): string
    {
        return 'dois-fatores|'.$request->user()->id;
    }
}
