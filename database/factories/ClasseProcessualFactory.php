<?php

namespace Database\Factories;

use App\Enums\TipoClasseProcessual;
use App\Models\ClasseProcessual;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClasseProcessual>
 */
class ClasseProcessualFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => 'Classe '.fake()->unique()->numerify('####'),
            'codigo_cnj' => fake()->unique()->numerify('#####'),
            'tipo' => TipoClasseProcessual::Judicial,
            'ativo' => true,
        ];
    }
}
