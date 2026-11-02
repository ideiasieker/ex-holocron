<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoPublicacao;
use App\Models\Andamento;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Services\Agenda;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Área de Trabalho (especificação 8.1): KPIs, o que vence nos próximos dias,
 * atrasos, movimentações recentes e notificações. Sempre do próprio usuário,
 * reaproveitando a Agenda.
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, Agenda $agenda): View
    {
        $usuario = $request->user();
        $tipos = ['audiencia', 'prazo', 'tarefa', 'evento'];
        $proximos = $agenda->itens($usuario, today(), today()->addDays(7), $tipos, [$usuario->id]);
        $atrasados = $agenda->atrasados($usuario, ['prazo', 'tarefa'], [$usuario->id]);

        $movimentacoes = Andamento::query()
            ->with('processo:id,codigo_publico,numero_cnj,objeto')
            ->whereIn('processo_id', Processo::query()->visiveisPara($usuario)->select('id'))
            ->latest('data')
            ->limit(8)
            ->get();

        return view('inicio', [
            'proximos' => $proximos,
            'atrasados' => $atrasados,
            'movimentacoes' => $movimentacoes,
            'notificacoes' => $usuario->notifications()->limit(6)->get(),
            'indicadores' => [
                'Vence hoje' => $proximos->filter(fn (array $item): bool => $item['inicio']->isToday() && $item['tipo'] !== 'evento')->count(),
                'Próximos 7 dias' => $proximos->where('tipo', '!=', 'evento')->count(),
                'Atrasados' => $atrasados->count(),
                'Publicações a tratar' => Publicacao::query()->where('situacao', SituacaoPublicacao::NaoTratada)->count(),
                'Notificações novas' => $usuario->unreadNotifications()->count(),
            ],
        ]);
    }
}
