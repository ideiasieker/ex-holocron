<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoTarefa;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Services\Agenda;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Área de Trabalho (especificação 8.1): três KPIs clicáveis (tarefas, publicações,
 * prazos e audiências) e, abaixo, as tarefas abertas, a agenda da semana e as
 * notificações. Sempre do próprio usuário, reaproveitando a Agenda.
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, Agenda $agenda): View
    {
        $usuario = $request->user();
        $tipos = ['audiencia', 'prazo', 'tarefa', 'evento'];
        $proximos = $agenda->itens($usuario, today(), today()->addDays(7), $tipos, [$usuario->id]);
        $atrasados = $agenda->atrasados($usuario, ['prazo', 'tarefa'], [$usuario->id]);

        $tarefasAbertas = Tarefa::query()
            ->whereHas('responsaveis', fn ($consulta) => $consulta->whereKey($usuario->id))
            ->whereIn('situacao', [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento]);

        $prazosEAudiencias = $proximos->whereIn('tipo', ['prazo', 'audiencia']);

        return view('inicio', [
            'kpis' => [
                [
                    'rotulo' => 'Tarefas',
                    'valor' => (clone $tarefasAbertas)->count(),
                    'subtitulo' => 'abertas',
                    'url' => route('tarefas.index'),
                ],
                [
                    'rotulo' => 'Publicações',
                    'valor' => Publicacao::query()->where('situacao', SituacaoPublicacao::NaoTratada)->count(),
                    'subtitulo' => 'a tratar',
                    'url' => route('publicacoes.index'),
                ],
                [
                    'rotulo' => 'Prazos e Audiências',
                    'valor' => $prazosEAudiencias->count(),
                    'subtitulo' => $atrasados->count() > 0 ? $atrasados->count().' atrasados' : 'nos próximos 7 dias',
                    'alerta' => $atrasados->count() > 0,
                    'url' => route('prazos-audiencias.index'),
                ],
            ],
            'tarefasAbertas' => (clone $tarefasAbertas)->orderBy('data')->limit(10)->get(['id', 'codigo_publico', 'descricao', 'data', 'situacao']),
            'agenda' => $proximos->take(10),
            'notificacoes' => $usuario->notifications()->limit(8)->get(),
        ]);
    }
}
