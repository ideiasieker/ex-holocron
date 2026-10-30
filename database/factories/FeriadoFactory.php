<?php

namespace Database\Factories;

use App\Enums\AbrangenciaFeriado;
use App\Enums\TipoDiaSemExpediente;
use App\Models\Feriado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feriado>
 */
class FeriadoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'data' => now()->startOfYear()->addDays(fake()->numberBetween(1, 360))->toDateString(),
            'tipo' => TipoDiaSemExpediente::Feriado,
            'abrangencia' => AbrangenciaFeriado::Nacional,
            'descricao' => 'Feriado de teste',
        ];
    }
}
