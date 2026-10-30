<?php

namespace Database\Factories;

use App\Models\Tratamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tratamento>
 */
class TratamentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->randomElement(['Sr.', 'Sra.', 'Dr.', 'Dra.', 'Exmo.', 'Exma.', 'Prof.', 'Profa.']),
            'ativo' => true,
        ];
    }
}
