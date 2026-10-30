<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Avisos do próprio usuário (sino da topbar e página Notificações).
 */
class NotificacaoController extends Controller
{
    public function index(Request $request): View
    {
        return view('notificacoes.index', [
            'notificacoes' => $request->user()->notifications()->paginate(30),
        ]);
    }

    public function marcarTodasComoLidas(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
