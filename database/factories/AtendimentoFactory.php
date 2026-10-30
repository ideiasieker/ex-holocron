<?php

namespace Database\Factories;

use App\Enums\ModalidadeAtendimento;
use App\Models\Atendimento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Atendimento>
 */
class AtendimentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'descricao' => fake('pt_BR')->paragraph(),
            'realizado_em' => now(),
            'modalidade' => ModalidadeAtendimento::Presencial,
        ];
    }
}
