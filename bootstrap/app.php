<?php

use App\Http\Middleware\ExigirDoisFatores;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // O app roda atrás do Traefik (EasyPanel) e da Cloudflare: confia nos
        // cabeçalhos X-Forwarded-* para gerar URLs com https e o domínio certo.
        $middleware->trustProxies(at: '*');

        // 2FA obrigatório em todas as rotas web de usuário autenticado.
        $middleware->appendToGroup('web', ExigirDoisFatores::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
