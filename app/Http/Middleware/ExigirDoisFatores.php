<?php

namespace App\Http\Middleware;

use App\Services\DoisFatores;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nenhuma rota de usuário autenticado funciona sem o 2FA: quem não tem o
 * autenticador cadastrado vai para o cadastro, e quem tem precisa informar o
 * código nesta sessão (ou estar num navegador confiável). A exceção é o
 * usuário com 2FA dispensado pelo administrador (D33).
 */
class ExigirDoisFatores
{
    /**
     * Rotas liberadas antes da verificação: as próprias telas do 2FA e a saída.
     *
     * @var list<string>
     */
    private const ROTAS_LIBERADAS = ['dois-fatores.*', 'logout'];

    public function __construct(private DoisFatores $doisFatores) {}

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario === null || ! $usuario->precisaDeDoisFatores() || $request->routeIs(...self::ROTAS_LIBERADAS)) {
            return $next($request);
        }

        if ($request->session()->get(DoisFatores::SESSAO_VERIFICADO) === $usuario->id) {
            return $next($request);
        }

        if ($usuario->temDoisFatoresAtivo() && $this->doisFatores->navegadorConfiavel($request, $usuario)) {
            $request->session()->put(DoisFatores::SESSAO_VERIFICADO, $usuario->id);

            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Verificação em duas etapas pendente.');
        }

        return redirect()->guest(route(
            $usuario->temDoisFatoresAtivo() ? 'dois-fatores.verificar' : 'dois-fatores.configurar',
        ));
    }
}
