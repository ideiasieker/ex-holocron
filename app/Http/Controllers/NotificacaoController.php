<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Avisos do próprio usuário (sino da topbar e página Notificações).
 * Cada aviso pode estar lido ou não lido, e na caixa de entrada ou arquivado.
 */
class NotificacaoController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:nao_lidas,lidas'],
            'aba' => ['nullable', 'in:caixa,arquivadas'],
        ]);

        $aba = $filtros['aba'] ?? 'caixa';

        $notificacoes = $request->user()->notifications()
            ->when($aba === 'arquivadas', fn ($consulta) => $consulta->whereNotNull('arquivada_em'), fn ($consulta) => $consulta->whereNull('arquivada_em'))
            ->when(($filtros['estado'] ?? null) === 'nao_lidas', fn ($consulta) => $consulta->whereNull('read_at'))
            ->when(($filtros['estado'] ?? null) === 'lidas', fn ($consulta) => $consulta->whereNotNull('read_at'))
            ->when(filled($filtros['q'] ?? null), fn ($consulta) => $consulta->where('data', 'like', '%'.addcslashes(trim($filtros['q']), '%_\\').'%'))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('notificacoes.index', [
            'notificacoes' => $notificacoes,
            'filtros' => $filtros,
            'aba' => $aba,
            'naoLidas' => $request->user()->unreadNotifications()->count(),
            'arquivadas' => $request->user()->notifications()->whereNotNull('arquivada_em')->count(),
        ]);
    }

    public function marcarTodasComoLidas(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function lida(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['read_at' => now()]);

        return back();
    }

    public function naoLida(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['read_at' => null]);

        return back();
    }

    public function arquivar(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['arquivada_em' => now()]);

        return back();
    }

    public function desarquivar(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['arquivada_em' => null]);

        return back();
    }
}
