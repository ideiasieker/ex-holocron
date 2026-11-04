<?php

namespace App\Http\Controllers;

use App\Enums\SituacaoTarefa;
use App\Models\Tarefa;
use App\Services\Agenda;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Área de Trabalho: tarefas abertas, agenda da semana e notificações.
 * Sempre do próprio usuário, reaproveitando a Agenda.
 */
class InicioController extends Controller
{
    public function __invoke(Request $request, Agenda $agenda): View
    {
        $usuario = $request->user();
        $tipos = ['audiencia', 'prazo', 'tarefa', 'evento'];
        $proximos = $agenda->itens($usuario, today(), today()->addDays(7), $tipos, [$usuario->id]);

        $tarefasAbertas = Tarefa::query()
            ->whereHas('responsaveis', fn ($consulta) => $consulta->whereKey($usuario->id))
            ->whereIn('situacao', [SituacaoTarefa::Pendente, SituacaoTarefa::EmAndamento]);

        return view('inicio', [
            'tarefasAbertas' => (clone $tarefasAbertas)->orderBy('data')->limit(10)->get(['id', 'codigo_publico', 'descricao', 'data', 'situacao']),
            'agenda' => $proximos->take(10),
            'notificacoes' => $usuario->notifications()->limit(8)->get(),
        ]);
    }
}
