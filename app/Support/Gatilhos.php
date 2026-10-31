<?php

namespace App\Support;

use App\Enums\GatilhoWorkflow;
use App\Services\MotorWorkflow;

/**
 * Avisa o motor de fluxos que um evento aconteceu (D10). Os fluxos rodam na
 * fila, depois do commit.
 */
class Gatilhos
{
    /**
     * @param  array<string, mixed>  $contexto
     */
    public static function disparar(GatilhoWorkflow $gatilho, array $contexto): void
    {
        if (Importacao::emCurso()) {
            return;
        }

        app(MotorWorkflow::class)->disparar($gatilho, array_filter($contexto, fn (mixed $valor): bool => $valor !== null));
    }
}
