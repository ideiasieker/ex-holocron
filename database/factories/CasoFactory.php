<?php

namespace Database\Factories;

use App\Enums\SituacaoCaso;
use App\Models\Caso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Caso>
 */
class CasoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'descricao' => fake('pt_BR')->sentence(12),
            'situacao' => SituacaoCaso::Aberto,
        ];
    }
}
