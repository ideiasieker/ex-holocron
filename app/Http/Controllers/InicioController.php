<?php

namespace App\Http\Controllers;

use App\Enums\MostrarEtiquetaEm;
use App\Enums\SituacaoTarefa;
use App\Models\Etiqueta;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\Agenda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Área de Trabalho: tarefas (com filtros por responsável e situação), agenda da semana e notificações.
 * Por padrão, as tarefas do próprio usuário a concluir.
 */
class InicioController extends Controller
{
    /**
     * Situações do filtro. "Atrasada" é pendente com data passada (não é gravada).
     */
    public const SITUACOES_FILTRO = [
        'pendente' => 'Pendente',
        'atrasada' => 'Atrasada',
        'feita' => 'Feita',
        'concluida' => 'Concluída',
    ];

    public function __invoke(Request $request, Agenda $agenda): View
    {
        $usuario = $request->user();
        $tipos = ['audiencia', 'prazo', 'tarefa', 'evento'];
        $proximos = $agenda->itens($usuario, today(), today()->addDays(7), $tipos, [$usuario->id]);
        $filtros = $this->filtrosDasTarefas($request, $usuario);

        $consultaTarefas = $this->tarefasDoFiltro($usuario, $filtros);

        return view('inicio', [
            'tarefas' => (clone $consultaTarefas)->orderBy('data')->limit(10)->get(),
            'totalTarefas' => (clone $consultaTarefas)->count(),
            'tarefasAtrasadas' => Tarefa::query()
                ->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereKey($usuario->id))
                ->where('situacao', SituacaoTarefa::Pendente)
                ->whereDate('data', '<', today())
                ->count(),
            'filtrosTarefas' => $filtros,
            'situacoesFiltro' => $this->opcoesEmOrdemAlfabetica(self::SITUACOES_FILTRO),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'responsaveisFiltro' => $this->opcoesEmOrdemAlfabetica(User::query()->where('ativo', true)->pluck('name', 'id')->all()),
            'etiquetasTarefa' => Etiqueta::ativas(MostrarEtiquetaEm::Tarefa),
            'agenda' => $proximos->take(10),
            'notificacoes' => $usuario->notifications()->limit(8)->get(),
        ]);
    }

    /**
     * Opções do filtro em ordem alfabética pelo texto (sem diferenciar acento nem maiúscula).
     *
     * @param  array<int|string, string>  $opcoes
     * @return array<int|string, string>
     */
    private function opcoesEmOrdemAlfabetica(array $opcoes): array
    {
        uasort($opcoes, fn (string $a, string $b): int => strcmp(Str::lower(Str::ascii($a)), Str::lower(Str::ascii($b))));

        return $opcoes;
    }

    /**
     * Sem filtro enviado, o padrão é o próprio usuário e as situações a concluir. Com o filtro enviado,
     * cada campo mostra só o que está marcado; nada marcado em um campo não mostra tarefa alguma.
     *
     * @return array{responsaveis: list<int>, situacoes: list<string>}
     */
    private function filtrosDasTarefas(Request $request, User $usuario): array
    {
        if (! $request->boolean('filtrado')) {
            return ['responsaveis' => [$usuario->id], 'situacoes' => ['pendente', 'feita']];
        }

        return [
            'responsaveis' => array_values(array_unique(array_map('intval', (array) $request->input('responsavel', [])))),
            'situacoes' => array_values(array_intersect((array) $request->input('situacao', []), array_keys(self::SITUACOES_FILTRO))),
        ];
    }

    /**
     * @param  array{responsaveis: list<int>, situacoes: list<string>}  $filtros
     */
    private function tarefasDoFiltro(User $usuario, array $filtros): Builder
    {
        return Tarefa::query()
            ->visiveisPara($usuario)
            ->with(['responsaveis', 'etiquetas', 'processo.contatos'])
            ->when($filtros['responsaveis'] === [] || $filtros['situacoes'] === [], fn (Builder $consulta) => $consulta->whereRaw('1 = 0'))
            ->when($filtros['responsaveis'] !== [], fn (Builder $consulta) => $consulta
                ->whereHas('responsaveis', fn (Builder $responsaveis) => $responsaveis->whereIn('users.id', $filtros['responsaveis'])))
            ->when($filtros['situacoes'] !== [], fn (Builder $consulta) => $consulta
                ->where(function (Builder $situacao) use ($filtros): void {
                    $escolhidas = $filtros['situacoes'];

                    // Com "Pendente", todas as pendentes entram; "Atrasada" sozinha pega só as vencidas.
                    if (in_array('pendente', $escolhidas, true)) {
                        $situacao->orWhere('situacao', SituacaoTarefa::Pendente);
                    } elseif (in_array('atrasada', $escolhidas, true)) {
                        $situacao->orWhere(fn (Builder $vencidas) => $vencidas
                            ->where('situacao', SituacaoTarefa::Pendente)
                            ->whereDate('data', '<', today()));
                    }

                    if (in_array('feita', $escolhidas, true)) {
                        $situacao->orWhere('situacao', SituacaoTarefa::Feita);
                    }

                    if (in_array('concluida', $escolhidas, true)) {
                        $situacao->orWhere('situacao', SituacaoTarefa::Concluida);
                    }
                }));
    }
}
