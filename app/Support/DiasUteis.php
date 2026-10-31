<?php

namespace App\Support;

use App\Enums\AbrangenciaFeriado;
use App\Models\Feriado;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Dias úteis forenses: pula sábados, domingos e os dias sem expediente
 * cadastrados em "feriados" (feriado, suspensão ou recesso) de abrangência
 * nacional ou do tribunal informado.
 *
 * Feriados estaduais e municipais ainda não entram: dependem de ligar o
 * tribunal à UF e ao município, o que vem com o cálculo de prazos da Fase 3.
 */
class DiasUteis
{
    public static function eUtil(CarbonInterface $dia, ?string $tribunal = null): bool
    {
        if ($dia->isWeekend()) {
            return false;
        }

        return ! Feriado::query()
            ->whereDate('data', $dia->toDateString())
            ->where(function ($consulta) use ($tribunal): void {
                $consulta->where('abrangencia', AbrangenciaFeriado::Nacional);

                if (filled($tribunal)) {
                    $consulta->orWhere(fn ($doTribunal) => $doTribunal
                        ->where('abrangencia', AbrangenciaFeriado::Tribunal)
                        ->where('tribunal', mb_strtoupper($tribunal)));
                }
            })
            ->exists();
    }

    /**
     * Avança a quantidade de dias úteis a partir da data (a própria data não
     * conta), mantendo a hora.
     */
    public static function somar(CarbonInterface $data, int $dias, ?string $tribunal = null): Carbon
    {
        $dia = Carbon::parse($data);
        $restantes = $dias;

        while ($restantes > 0) {
            $dia = $dia->addDay();

            if (self::eUtil($dia, $tribunal)) {
                $restantes--;
            }
        }

        return $dia;
    }

    /**
     * Volta a quantidade de dias úteis a partir da data (a própria data não conta).
     */
    public static function subtrair(CarbonInterface $data, int $dias, ?string $tribunal = null): Carbon
    {
        $dia = Carbon::parse($data->toDateString());
        $restantes = $dias;

        while ($restantes > 0) {
            $dia = $dia->subDay();

            if (self::eUtil($dia, $tribunal)) {
                $restantes--;
            }
        }

        return $dia;
    }
}
