<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Período das telas com visão por tempo (Agenda e Tarefas): lista com início
 * e fim escolhidos (até um ano), dia, semana, mês e ano.
 */
class Periodo
{
    public const MODOS = ['lista' => 'Lista', 'dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês', 'ano' => 'Ano'];

    /**
     * @return array{de: Carbon, ate: Carbon, anterior: Carbon, proxima: Carbon, titulo: string}
     */
    public static function calcular(string $modo, Carbon $data, ?string $de = null, ?string $ate = null): array
    {
        [$inicio, $fim, $anterior, $proxima, $titulo] = match ($modo) {
            'dia' => [$data, $data, $data->copy()->subDay(), $data->copy()->addDay(), $data->translatedFormat('l, d \d\e F \d\e Y')],
            'mes' => [
                $data->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY),
                $data->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
                $data->copy()->subMonthNoOverflow(),
                $data->copy()->addMonthNoOverflow(),
                $data->translatedFormat('F \d\e Y'),
            ],
            'ano' => [$data->copy()->startOfYear(), $data->copy()->endOfYear()->startOfDay(), $data->copy()->subYear(), $data->copy()->addYear(), (string) $data->year],
            'lista' => (function () use ($data, $de, $ate): array {
                // Padrão: do 1º dia ao último dia do ano vigente.
                $inicio = Carbon::parse($de ?? $data->copy()->startOfYear())->startOfDay();
                $fim = Carbon::parse($ate ?? $data->copy()->endOfYear())->startOfDay();
                $dias = (int) $inicio->diffInDays($fim) + 1;

                return [$inicio, $fim, $inicio->copy()->subDays($dias), $inicio->copy()->addDays($dias), 'De '.$inicio->format('d/m/Y').' a '.$fim->format('d/m/Y')];
            })(),
            default => [
                $data->copy()->startOfWeek(Carbon::MONDAY),
                $data->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
                $data->copy()->subWeek(),
                $data->copy()->addWeek(),
                'Semana de '.$data->copy()->startOfWeek(Carbon::MONDAY)->format('d/m').' a '.$data->copy()->endOfWeek(Carbon::SUNDAY)->format('d/m/Y'),
            ],
        };

        return ['de' => $inicio, 'ate' => $fim, 'anterior' => $anterior, 'proxima' => $proxima, 'titulo' => $titulo];
    }

    /**
     * Regras de validação dos campos de período.
     *
     * @return array<string, mixed>
     */
    public static function regras(?string $de): array
    {
        return [
            'modo' => ['nullable', 'in:'.implode(',', array_keys(self::MODOS)).',periodo,todas'],
            'data' => ['nullable', 'date'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de', 'before_or_equal:'.Carbon::parse($de ?: today())->addYear()->toDateString()],
        ];
    }
}
