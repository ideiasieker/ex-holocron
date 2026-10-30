<?php

namespace Database\Factories;

use App\Models\Qualificacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Qualificacao>
 */
class QualificacaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => ucfirst(fake('pt_BR')->unique()->words(2, true)),
            'polo' => null,
            'representa_cliente' => false,
            'ativo' => true,
        ];
    }
}
