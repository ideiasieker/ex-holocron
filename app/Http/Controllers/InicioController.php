<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoPublicacao;
use App\Models\Andamento;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\Timesheet;
use App\Models\User;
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

        $escopo = $request->query('atividades') === 'todos' ? 'todos' : 'meus';
        $usuarioFiltrado = $escopo === 'todos' ? ($request->integer('atividades_usuario') ?: null) : null;
        $atividadesDaSemana = fn () => Timesheet::query()
            ->where('iniciado_em', '>=', now()->startOfWeek())
            ->when($escopo === 'meus', fn ($consulta) => $consulta->where('usuario_id', $usuario->id))
            ->when($usuarioFiltrado !== null, fn ($consulta) => $consulta->where('usuario_id', $usuarioFiltrado));

        return view('inicio', [
            'proximos' => $proximos,
            'atrasados' => $atrasados,
            'escopoAtividades' => $escopo,
            'usuarioAtividades' => $usuarioFiltrado,
            'usuariosAtivos' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'atividades' => $atividadesDaSemana()->with(['usuario:id,name', 'tarefa:id,descricao', 'processo:id,numero_cnj'])->latest('iniciado_em')->limit(12)->get(),
            'minutosDaSemana' => (int) $atividadesDaSemana()->sum('minutos'),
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
