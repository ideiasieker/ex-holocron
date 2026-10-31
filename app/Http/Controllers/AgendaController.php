<?php

namespace App\Http\Controllers;

use App\Models\Equipe;
use App\Models\User;
use App\Services\Agenda;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Agenda em lista, dia, semana e mês, com filtros de tipo, pessoa ou equipe
 * e busca (especificação 8.1; núcleo D-11, D-23a, D-33).
 */
class AgendaController extends Controller
{
    public function __invoke(Request $request, Agenda $agenda): View
    {
        $filtros = $request->validate([
            'modo' => ['nullable', 'in:lista,dia,semana,mes'],
            'data' => ['nullable', 'date'],
            'tipos' => ['nullable', 'array'],
            'tipos.*' => ['in:'.implode(',', array_keys(Agenda::TIPOS))],
            'pessoa' => ['nullable', 'string', 'max:30'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $usuario = $request->user();
        $modo = $filtros['modo'] ?? 'semana';
        $data = Carbon::parse($filtros['data'] ?? today())->startOfDay();
        $tipos = $filtros['tipos'] ?? array_keys(Agenda::TIPOS);

        [$de, $ate, $anterior, $proxima, $titulo] = match ($modo) {
            'dia' => [$data, $data, $data->copy()->subDay(), $data->copy()->addDay(), $data->translatedFormat('l, d \d\e F \d\e Y')],
            'mes' => [
                $data->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY),
                $data->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY),
                $data->copy()->subMonthNoOverflow(),
                $data->copy()->addMonthNoOverflow(),
                $data->translatedFormat('F \d\e Y'),
            ],
            'lista' => [$data, $data->copy()->addDays(29), $data->copy()->subDays(30), $data->copy()->addDays(30), 'De '.$data->format('d/m/Y').' a '.$data->copy()->addDays(29)->format('d/m/Y')],
            default => [
                $data->copy()->startOfWeek(Carbon::MONDAY),
                $data->copy()->endOfWeek(Carbon::SUNDAY),
                $data->copy()->subWeek(),
                $data->copy()->addWeek(),
                'Semana de '.$data->copy()->startOfWeek(Carbon::MONDAY)->format('d/m').' a '.$data->copy()->endOfWeek(Carbon::SUNDAY)->format('d/m/Y'),
            ],
        };

        $pessoas = $this->pessoas($filtros['pessoa'] ?? null, $usuario);
        $itens = $agenda->itens($usuario, $de, $ate, $tipos, $pessoas, (string) ($filtros['q'] ?? ''));

        return view('agenda.index', [
            'modo' => $modo,
            'data' => $data,
            'de' => $de,
            'ate' => $ate,
            'anterior' => $anterior,
            'proxima' => $proxima,
            'titulo' => $titulo,
            'filtros' => $filtros,
            'tipos' => $tipos,
            'itens' => $itens,
            'porDia' => $itens->groupBy(fn (array $item): string => $item['inicio']->format('Y-m-d')),
            'atrasados' => $modo === 'lista' && $data->isToday() ? $agenda->atrasados($usuario, $tipos, $pessoas) : collect(),
            'usuarios' => User::query()->where('ativo', true)->orderBy('name')->get(['id', 'name']),
            'equipes' => Equipe::query()->where('ativo', true)->orderBy('nome')->get(['id', 'nome']),
        ]);
    }

    /**
     * Filtro de atribuição: meus, de uma pessoa ou de uma equipe (especificação 8.1).
     *
     * @return list<int>|null
     */
    private function pessoas(?string $filtro, User $usuario): ?array
    {
        return match (true) {
            $filtro === 'meus' => [$usuario->id],
            is_numeric($filtro) => [(int) $filtro],
            is_string($filtro) && str_starts_with($filtro, 'equipe-') => DB::table('equipe_usuario')->where('equipe_id', (int) substr($filtro, 7))->pluck('usuario_id')->map(fn ($id): int => (int) $id)->all(),
            default => null,
        };
    }
}
