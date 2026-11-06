<?php

namespace App\Integrations;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ConsultorFeriados
{
    private const CACHE_TTL_DAYS = 7;

    private const TRIBUNAL_ENDPOINTS = [
        'TJ-SP' => 'https://www.tjsp.jus.br',
        'TJ-RJ' => 'https://www.tjrj.jus.br',
        'TJ-MG' => 'https://www.tjmg.jus.br',
        'STJ' => 'https://www.stj.jus.br',
        'STF' => 'https://www.stf.jus.br',
    ];

    private const FERIADOS_ESTADUAIS = [
        'SP' => [
            '09-07', // Revolução Constitucionalista
        ],
        'RJ' => [
            '23-04', // São Jorge (RJ)
        ],
        'MG' => [
            '21-04', // Tiradentes (feriado estadual em MG também)
        ],
    ];

    public function obterFeriados(string $tribunal, int $ano): array
    {
        $cacheKey = "feriados_tribunal:{$tribunal}:{$ano}";

        return Cache::remember($cacheKey, now()->addDays(self::CACHE_TTL_DAYS), function () use ($tribunal, $ano) {
            $feriados = $this->feriadosFederais($ano);
            $estaduais = $this->obterFeriadosEstaduais($tribunal, $ano);
            $suspensoes = $this->obterSuspensoes($tribunal, $ano);

            return array_merge($feriados, $estaduais, $suspensoes);
        });
    }

    private function feriadosFederais(int $ano): array
    {
        return [
            Carbon::create($ano, 1, 1),    // Ano Novo
            Carbon::create($ano, 4, 21),   // Tiradentes
            Carbon::create($ano, 5, 1),    // Dia do Trabalho
            Carbon::create($ano, 9, 7),    // Independência
            Carbon::create($ano, 10, 12),  // Nossa Senhora Aparecida
            Carbon::create($ano, 11, 2),   // Finados
            Carbon::create($ano, 11, 15),  // Proclamação da República
            Carbon::create($ano, 11, 20),  // Consciência Negra
            Carbon::create($ano, 12, 25),  // Natal
        ];
    }

    private function obterFeriadosEstaduais(string $tribunal, int $ano): array
    {
        // Extrair UF do tribunal (ex: TJ-SP → SP)
        $uf = explode('-', $tribunal)[1] ?? null;

        if (! $uf || ! isset(self::FERIADOS_ESTADUAIS[$uf])) {
            return [];
        }

        $feriados = [];
        foreach (self::FERIADOS_ESTADUAIS[$uf] as $data) {
            [$mes, $dia] = explode('-', $data);
            $feriados[] = Carbon::create($ano, $mes, $dia);
        }

        return $feriados;
    }

    private function obterSuspensoes(string $tribunal, int $ano): array
    {
        // TODO: implementar consulta real aos portais dos tribunais
        // Por enquanto, retorna array vazio. Integração a ser feita depois.

        try {
            if (isset(self::TRIBUNAL_ENDPOINTS[$tribunal])) {
                return $this->consultarSuspensoesDeTribunal($tribunal, $ano);
            }
        } catch (\Exception $e) {
            \Log::warning("Erro ao consultar suspensões de $tribunal: {$e->getMessage()}");
        }

        return [];
    }

    private function consultarSuspensoesDeTribunal(string $tribunal, int $ano): array
    {
        // Placeholder para integração futura com portais dos tribunais
        // Cada tribunal tem um endpoint diferente para consultar suspensões

        return [];
    }

    public function ehFeriado(Carbon $data, string $tribunal, int $ano): bool
    {
        $feriados = $this->obterFeriados($tribunal, $ano);

        foreach ($feriados as $feriado) {
            if ($data->isSameDay($feriado)) {
                return true;
            }
        }

        return false;
    }

    public function contarDiasUteisBetween(Carbon $dataInicio, Carbon $dataFim, string $tribunal): int
    {
        $count = 0;
        $data = $dataInicio->copy();
        $ano = $data->year;

        while ($data <= $dataFim) {
            if (! $data->isWeekend() && ! $this->ehFeriado($data, $tribunal, $ano)) {
                $count++;
            }
            $data->addDay();
        }

        return $count;
    }
}
