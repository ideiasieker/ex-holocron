<?php

namespace App\Http\Middleware;

use App\Services\Permissoes;
use App\Support\Menu;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia a rota de um item do menu que o usuário não pode acessar (exceção ou perfil),
 * mesmo digitando o endereço direto. Rotas que não são item do menu passam sem checagem.
 */
class ExigirItemDoMenu
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();
        $rota = $request->route();

        if ($usuario === null || $rota === null || $rota->getName() === null) {
            return $next($request);
        }

        $chave = Menu::chaveDaRota($rota->getName(), array_values($rota->parameters()));

        if ($chave !== null && ! app(Permissoes::class)->podeItem($usuario, $chave)) {
            abort(403);
        }

        return $next($request);
    }
}
