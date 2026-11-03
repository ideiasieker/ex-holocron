<?php

namespace App\Http\Controllers;

use App\Models\LembreteEnviado;
use App\Services\LembretesClientes;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Avisos do próprio usuário (sino da topbar e página Notificações).
 * Cada aviso pode estar lido ou não lido, e na caixa de entrada ou arquivado.
 */
class NotificacaoController extends Controller
{
    public function index(Request $request): View|Response|StreamedResponse|BinaryFileResponse
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:nao_lidas,lidas'],
            'aba' => ['nullable', 'in:caixa,arquivadas'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $aba = $filtros['aba'] ?? 'caixa';

        $notificacoes = $request->user()->notifications()
            ->when($aba === 'arquivadas', fn ($consulta) => $consulta->whereNotNull('arquivada_em'), fn ($consulta) => $consulta->whereNull('arquivada_em'))
            ->when(($filtros['estado'] ?? null) === 'nao_lidas', fn ($consulta) => $consulta->whereNull('read_at'))
            ->when(($filtros['estado'] ?? null) === 'lidas', fn ($consulta) => $consulta->whereNotNull('read_at'))
            ->when(filled($filtros['q'] ?? null), fn ($consulta) => $consulta->where('data', 'like', '%'.addcslashes(trim($filtros['q']), '%_\\').'%'));

        $notificacoes = OrdenarLista::aplicar($notificacoes, $request, [
            'data' => 'notifications.created_at',
            'estado' => 'notifications.read_at',
        ], 'data', 'desc');

        if (($formato = Exportacao::formato($request)) !== null) {
            $linhas = $notificacoes->get()->map(fn ($notificacao): array => [
                $notificacao->created_at?->format('d/m/Y H:i'),
                $notificacao->data['titulo'] ?? 'Aviso',
                $notificacao->data['mensagem'] ?? '',
                $notificacao->read_at ? 'Lida' : 'Não lida',
            ])->all();

            return Exportacao::responder($formato, 'notificacoes-'.now()->format('Y-m-d-His'), 'Notificações', ['Data', 'Aviso', 'Mensagem', 'Estado'], $linhas);
        }

        $notificacoes = $notificacoes->paginate(30)->withQueryString();

        return view('notificacoes.index', [
            'notificacoes' => $notificacoes,
            'filtros' => $filtros,
            'aba' => $aba,
            'naoLidas' => $request->user()->unreadNotifications()->count(),
            'arquivadas' => $request->user()->notifications()->whereNotNull('arquivada_em')->count(),
            'lembretesComFalha' => $this->lembretesComFalha($request),
        ]);
    }

    /**
     * Lembretes a clientes que não foram enviados. Só administradores veem e reenviam.
     *
     * @return Collection<int, LembreteEnviado>
     */
    private function lembretesComFalha(Request $request): Collection
    {
        if (! $request->user()?->eAdministrador()) {
            return collect();
        }

        return LembreteEnviado::query()
            ->with('contato')
            ->whereIn('situacao', [LembreteEnviado::FALHOU, LembreteEnviado::SEM_CANAL])
            ->latest()
            ->limit(100)
            ->get();
    }

    public function reenviarLembrete(Request $request, LembreteEnviado $lembrete, LembretesClientes $lembretes): RedirectResponse
    {
        abort_unless($request->user()?->eAdministrador(), 403, 'Só o administrador reenvia lembretes.');

        $situacao = $lembretes->reenviar($lembrete);

        $mensagem = match ($situacao) {
            LembreteEnviado::ENVIADO => 'Lembrete reenviado ao cliente.',
            LembreteEnviado::SEM_CANAL => 'O cliente continua sem e-mail cadastrado.',
            default => 'O reenvio falhou de novo. Veja o motivo na lista.',
        };

        return back()->with('status', $mensagem);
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
