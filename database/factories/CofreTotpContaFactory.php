<?php

namespace Database\Factories;

use App\Models\CofreTotpConta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Dados fictícios. Segredo de teste, nunca de produção.
 *
 * @extends Factory<CofreTotpConta>
 */
class CofreTotpContaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'titulo' => 'Portal de teste '.fake()->unique()->numberBetween(1, 9999),
            'emissor' => 'Portal de teste',
            'conta' => fake()->safeEmail(),
            'segredo' => 'JBSWY3DPEHPK3PXP',
            'digitos' => 6,
            'periodo' => 30,
            'algoritmo' => 'sha1',
            'criado_por' => User::factory()->administrador()->semDoisFatores(),
        ];
    }
}
