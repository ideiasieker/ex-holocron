<?php

namespace App\Http\Controllers;

use App\Models\Caso;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\Timesheet;
use App\Models\User;
use App\Services\Cronometro;
use App\Support\Periodo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use LogicException;

/**
 * Timesheet (especificação 7.5): cada usuário lança só as próprias horas,
 * sempre com referência a processo ou caso; um cronômetro por usuário, que
 * continua contando com a aba fechada. Todos veem (regime aberto).
 */
class TimesheetController extends Controller
{
    public function index(Request $request, Cronometro $cronometro): View
    {
        $filtros = $request->validate([
            'modo' => ['nullable', 'in:lista,dia,semana,mes,ano'],
            'data' => ['nullable', 'date'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'usuario' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $modo = $filtros['modo'] ?? 'semana';
        $periodo = Periodo::calcular($modo, Carbon::parse($filtros['data'] ?? today())->startOfDay(), $filtros['de'] ?? null, $filtros['ate'] ?? null);
        $usuarioId = (int) ($filtros['usuario'] ?? $request->user()->id);

        $registros = Timesheet::query()
            ->with(['tarefa:id,descricao', 'processo:id,codigo_publico,numero_cnj,objeto', 'caso:id,codigo_publico,descricao'])
            ->where('usuario_id', $usuarioId)
            ->whereBetween('iniciado_em', [$periodo['de']->copy()->startOfDay(), $periodo['ate']->copy()->endOfDay()])
            ->orderByDesc('iniciado_em')
            ->get();

        return view('timesheet.index', [
            'registros' => $registros,
            'totalMinutos' => (int) $registros->sum('minutos'),
            'periodo' => $periodo,
            'modo' => $modo,
            'usuarioId' => $usuarioId,
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'proprio' => $usuarioId === $request->user()->id,
            'ativo' => $cronometro->ativo($request->user()),
        ]);
    }

    /**
     * Lançamento manual de horas já trabalhadas.
     */
    public function store(Request $request, Cronometro $cronometro): RedirectResponse
    {
        $dados = $request->validate([
            'atividade' => ['nullable', 'string', 'max:255'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
            'caso_id' => ['nullable', 'integer', 'exists:casos,id'],
            'tarefa_id' => ['nullable', 'integer', 'exists:tarefas,id'],
            'dia' => ['required', 'date', 'before_or_equal:today'],
            'inicio' => ['required', 'date_format:H:i'],
            'fim' => ['required', 'date_format:H:i'],
        ]);

        [$tarefa, $processo, $caso] = $this->referencias($request, $dados);

        try {
            $cronometro->lancar(
                $request->user(),
                Carbon::parse($dados['dia'].' '.$dados['inicio']),
                Carbon::parse($dados['dia'].' '.$dados['fim']),
                (string) ($dados['atividade'] ?? ''),
                $tarefa, $processo, $caso,
            );
        } catch (LogicException $erro) {
            throw ValidationException::withMessages(['atividade' => $erro->getMessage()]);
        }

        return back()->with('status', 'Horas lançadas.');
    }

    /**
     * Inicia o cronômetro (da tela do Timesheet ou de uma tarefa).
     */
    public function iniciar(Request $request, Cronometro $cronometro): RedirectResponse
    {
        $dados = $request->validate([
            'atividade' => ['nullable', 'string', 'max:255'],
            'processo_id' => ['nullable', 'integer', 'exists:processos,id'],
            'caso_id' => ['nullable', 'integer', 'exists:casos,id'],
            'tarefa_id' => ['nullable', 'integer', 'exists:tarefas,id'],
        ]);

        [$tarefa, $processo, $caso] = $this->referencias($request, $dados);

        try {
            $cronometro->iniciar($request->user(), (string) ($dados['atividade'] ?? $tarefa?->descricao ?? ''), $tarefa, $processo, $caso);
        } catch (LogicException $erro) {
            throw ValidationException::withMessages(['atividade' => $erro->getMessage()]);
        }

        return back()->with('status', 'Cronômetro iniciado. Ele continua contando mesmo com a aba fechada.');
    }

    public function destroy(Request $request, Timesheet $timesheet): RedirectResponse
    {
        abort_unless($timesheet->usuario_id === $request->user()->id, 403, 'Cada usuário mexe só nas próprias horas.');
        abort_if($timesheet->estaCorrendo(), 422, 'Pare o cronômetro antes de excluir.');

        $timesheet->excluir((string) $request->input('motivo', 'Lançamento excluído pelo próprio usuário.'));

        return back()->with('status', 'Lançamento excluído.');
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array{0: ?Tarefa, 1: ?Processo, 2: ?Caso}
     */
    private function referencias(Request $request, array $dados): array
    {
        $tarefa = isset($dados['tarefa_id']) ? Tarefa::query()->find($dados['tarefa_id']) : null;
        $processo = isset($dados['processo_id']) ? Processo::query()->find($dados['processo_id']) : null;
        $caso = isset($dados['caso_id']) ? Caso::query()->find($dados['caso_id']) : null;

        if ($processo !== null && ! $processo->visivelPara($request->user())) {
            abort(403, 'Este processo é restrito.');
        }

        return [$tarefa, $processo, $caso];
    }
}
