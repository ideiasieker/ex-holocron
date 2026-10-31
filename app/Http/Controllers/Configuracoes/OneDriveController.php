<?php

namespace App\Http\Controllers\Configuracoes;

use App\Exceptions\OneDriveException;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Services\OneDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Configurações › Integrações › OneDrive (D02; especificação 8.2; D58):
 * conectar a conta do escritório, escolher a pasta raiz (com validação de
 * acesso) e dizer a pasta de cada área dentro de PROCESSOS.
 */
class OneDriveController extends Controller
{
    public function __construct(private OneDrive $onedrive) {}

    public function index(Request $request): View
    {
        $conexao = ConexaoOneDrive::atual();
        $pasta = (string) $request->query('pasta', 'root');
        $pastas = [];
        $atual = null;
        $erro = null;

        // Navegador de pastas para escolher a raiz.
        if ($conexao?->refresh_token && $request->boolean('escolher')) {
            try {
                $atual = $pasta === 'root' ? ['id' => 'root', 'name' => 'Meus arquivos', 'parentReference' => []] : $this->onedrive->dados($pasta);
                $pastas = array_values(array_filter($this->onedrive->filhos($pasta), fn (array $item): bool => isset($item['folder'])));
            } catch (OneDriveException $falha) {
                $erro = $falha->getMessage();
            }
        }

        return view('configuracoes.onedrive', [
            'configurado' => $this->onedrive->configurado(),
            'conexao' => $conexao,
            'escolhendo' => $request->boolean('escolher'),
            'atual' => $atual,
            'pastas' => $pastas,
            'erro' => $erro,
            'areas' => Area::query()->orderBy('nome')->get(),
        ]);
    }

    public function conectar(Request $request): RedirectResponse
    {
        if (! $this->onedrive->configurado()) {
            return back()->withErrors(['onedrive' => 'Faltam ONEDRIVE_CLIENT_ID e ONEDRIVE_CLIENT_SECRET no .env deste ambiente (pelo painel do EasyPanel).']);
        }

        $estado = Str::random(40);
        $request->session()->put('onedrive_estado', $estado);

        return redirect()->away($this->onedrive->urlDeAutorizacao($estado));
    }

    /**
     * Volta do login da Microsoft. O "state" protege contra conexão forjada.
     */
    public function retorno(Request $request): RedirectResponse
    {
        $esperado = $request->session()->pull('onedrive_estado');

        if (blank($esperado) || ! hash_equals($esperado, (string) $request->query('state'))) {
            return redirect()->route('configuracoes.onedrive.index')->withErrors(['onedrive' => 'O retorno do login não confere. Tente conectar de novo.']);
        }

        if ($request->filled('error')) {
            return redirect()->route('configuracoes.onedrive.index')->withErrors(['onedrive' => 'A Microsoft não autorizou: '.$request->query('error_description', $request->query('error'))]);
        }

        try {
            $conexao = $this->onedrive->conectar((string) $request->query('code'), $request->user());
        } catch (OneDriveException $erro) {
            return redirect()->route('configuracoes.onedrive.index')->withErrors(['onedrive' => $erro->getMessage()]);
        }

        return redirect()->route('configuracoes.onedrive.index', $conexao->raiz_item_id ? [] : ['escolher' => 1])
            ->with('status', "OneDrive conectado: {$conexao->conta_email}.".($conexao->raiz_item_id ? '' : ' Agora escolha a pasta raiz.'));
    }

    /**
     * Pasta raiz: o sistema confere que consegue listar a pasta antes de gravar.
     */
    public function raiz(Request $request): RedirectResponse
    {
        $dados = $request->validate(['item_id' => ['required', 'string', 'max:200']]);

        try {
            $item = $this->onedrive->dados($dados['item_id']);

            if (! isset($item['folder'])) {
                throw new OneDriveException('Escolha uma pasta, não um arquivo.');
            }

            $this->onedrive->filhos($item['id']);
        } catch (OneDriveException $erro) {
            return back()->withErrors(['onedrive' => $erro->getMessage()]);
        }

        $caminho = trim(Str::after((string) ($item['parentReference']['path'] ?? ''), 'root:').'/'.$item['name'], '/');
        $this->onedrive->conexao()->update(['raiz_item_id' => $item['id'], 'raiz_caminho' => $caminho]);

        return redirect()->route('configuracoes.onedrive.index')->with('status', "Pasta raiz: {$caminho}. Os vínculos usam o id da pasta, então renomear ou mover lá não perde nada.");
    }

    /**
     * Pasta de cada área dentro de PROCESSOS (especificação 8.3), ex.: "CR" e "CR - CRIMINAL".
     */
    public function areas(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'areas' => ['array'],
            'areas.*.pasta_prefixo' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z]+$/'],
            'areas.*.pasta_nome' => ['nullable', 'string', 'max:120', 'required_with:areas.*.pasta_prefixo'],
        ], [
            'areas.*.pasta_prefixo.regex' => 'O prefixo tem só letras, sem números (ex.: CR).',
            'areas.*.pasta_nome.required_with' => 'Informe o nome da pasta da área (ex.: CR - CRIMINAL).',
        ]);

        // Várias áreas podem dividir a mesma pasta (ex.: todas em "N - NOVOS", com prefixo N),
        // mas cada prefixo fica numa pasta só, e cada pasta tem um prefixo só.
        $pares = collect($dados['areas'] ?? [])
            ->filter(fn (array $area): bool => filled($area['pasta_prefixo'] ?? null))
            ->map(fn (array $area): array => [mb_strtoupper($area['pasta_prefixo']), mb_strtolower(trim((string) $area['pasta_nome']))]);

        foreach (['prefixo' => 0, 'pasta' => 1] as $nome => $lado) {
            $outro = 1 - $lado;

            if ($pares->groupBy(fn (array $par): string => $par[$lado])->contains(fn ($grupo): bool => $grupo->pluck($outro)->unique()->count() > 1)) {
                throw ValidationException::withMessages(['areas' => $nome === 'prefixo'
                    ? 'O mesmo prefixo precisa ir para a mesma pasta.'
                    : 'A mesma pasta precisa ter o mesmo prefixo nas áreas que a dividem.']);
            }
        }

        foreach ($dados['areas'] ?? [] as $id => $area) {
            Area::query()->whereKey((int) $id)->update([
                'pasta_prefixo' => filled($area['pasta_prefixo'] ?? null) ? mb_strtoupper($area['pasta_prefixo']) : null,
                'pasta_nome' => filled($area['pasta_nome'] ?? null) ? trim($area['pasta_nome']) : null,
            ]);
        }

        return redirect()->route('configuracoes.onedrive.index')->with('status', 'Pastas das áreas atualizadas.');
    }

    public function desconectar(): RedirectResponse
    {
        ConexaoOneDrive::atual()?->update(['access_token' => null, 'refresh_token' => null, 'expira_em' => null]);

        return redirect()->route('configuracoes.onedrive.index')->with('status', 'OneDrive desconectado. Os vínculos com as pastas ficam guardados para quando conectar de novo.');
    }
}
