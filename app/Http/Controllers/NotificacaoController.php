<?php

namespace App\Http\Controllers;

use App\Models\LembreteEnviado;
use App\Services\LembretesClientes;
use App\Support\Exportacao;
use App\Support\OrdenarLista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Notifications\DatabaseNotification;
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
            'tipo' => ['nullable', 'in:nome_duplicado'],
            'aba' => ['nullable', 'in:caixa,arquivadas'],
            'formato' => ['nullable', 'in:'.implode(',', Exportacao::FORMATOS)],
        ]);

        $aba = $filtros['aba'] ?? 'caixa';

        $notificacoes = $request->user()->notifications()
            ->when($aba === 'arquivadas', fn ($consulta) => $consulta->whereNotNull('arquivada_em'), fn ($consulta) => $consulta->whereNull('arquivada_em'))
            ->when(($filtros['estado'] ?? null) === 'nao_lidas', fn ($consulta) => $consulta->whereNull('read_at'))
            ->when(($filtros['estado'] ?? null) === 'lidas', fn ($consulta) => $consulta->whereNotNull('read_at'))
            ->when(($filtros['tipo'] ?? null) === 'nome_duplicado', fn ($consulta) => $consulta->where('data->tipo', 'nome_duplicado'))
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
            'selecionada' => $selecionada = $this->selecionada($request),
            'anteriorSel' => $selecionada ? $this->vizinha($request, $selecionada, true) : null,
            'proximaSel' => $selecionada ? $this->vizinha($request, $selecionada, false) : null,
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

    /**
     * Tela de leitura de uma notificação, com anterior e próxima na ordem da caixa.
     */
    public function mostrar(Request $request, string $notificacao): View
    {
        $atual = $request->user()->notifications()->whereKey($notificacao)->firstOrFail();

        return view('notificacoes.mostrar', [
            'notificacao' => $atual,
            'anterior' => $this->vizinha($request, $atual, true),
            'proxima' => $this->vizinha($request, $atual, false),
        ]);
    }

    public function lida(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['read_at' => now()]);

        // Na leitura, marcar como lida abre a próxima não lida (ou a anterior, se não houver).
        if ($request->boolean('seguir')) {
            $seguinte = $this->proximaNaoLida($request, $notificacao);

            return $seguinte !== null
                ? redirect()->route('notificacoes.index', ['sel' => $seguinte->id])
                : redirect()->route('notificacoes.index');
        }

        return back();
    }

    /**
     * Notificação da caixa (não arquivada) logo depois da atual, na ordem da lista: a mais antiga primeiro.
     * Com "anterior", a mais nova.
     */
    private function vizinha(Request $request, DatabaseNotification $atual, bool $anterior): ?DatabaseNotification
    {
        $consulta = $request->user()->notifications()->whereNull('arquivada_em');

        return $consulta
            ->where(function ($mesmaData) use ($atual, $anterior): void {
                $mesmaData->where('created_at', $anterior ? '>' : '<', $atual->created_at)
                    ->orWhere(fn ($empate) => $empate->where('created_at', $atual->created_at)->where('id', $anterior ? '>' : '<', $atual->id));
            })
            ->orderBy('created_at', $anterior ? 'asc' : 'desc')
            ->orderBy('id', $anterior ? 'asc' : 'desc')
            ->first();
    }

    /**
     * Próxima não lida na ordem da caixa (mais antiga); sem ela, a não lida mais nova.
     */
    private function proximaNaoLida(Request $request, string $atual): ?DatabaseNotification
    {
        $base = $request->user()->notifications()->whereNull('arquivada_em')->whereNull('read_at')->whereKeyNot($atual);
        $registro = $request->user()->notifications()->whereKey($atual)->firstOrFail();

        return (clone $base)
            ->where(fn ($consulta) => $consulta->where('created_at', '<', $registro->created_at)->orWhere(fn ($empate) => $empate->where('created_at', $registro->created_at)->where('id', '<', $registro->id)))
            ->orderByDesc('created_at')->orderByDesc('id')->first()
            ?? (clone $base)->orderBy('created_at')->orderBy('id')->first();
    }

    public function naoLida(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['read_at' => null]);

        return back();
    }

    /**
     * Notificação aberta no painel de leitura da lista (sel=ID), quando houver.
     */
    private function selecionada(Request $request): ?DatabaseNotification
    {
        $id = $request->query('sel');

        return $id === null ? null : $request->user()->notifications()->whereKey($id)->first();
    }

    public function arquivar(Request $request, string $notificacao): RedirectResponse
    {
        $atual = $request->user()->notifications()->whereKey($notificacao)->firstOrFail();
        $seguinte = $request->boolean('seguir') ? ($this->vizinha($request, $atual, false) ?? $this->vizinha($request, $atual, true)) : null;

        $atual->update(['arquivada_em' => now()]);

        return $seguinte !== null
            ? redirect()->route('notificacoes.index', ['sel' => $seguinte->id])
            : redirect()->route('notificacoes.index');
    }

    public function desarquivar(Request $request, string $notificacao): RedirectResponse
    {
        $request->user()->notifications()->whereKey($notificacao)->update(['arquivada_em' => null]);

        return back();
    }
}
