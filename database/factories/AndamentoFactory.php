<?php

namespace Database\Factories;

use App\Enums\FontePublicacao;
use App\Models\Andamento;
use App\Models\Processo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Andamento>
 */
class AndamentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'processo_id' => Processo::factory(),
            'data' => now(),
            'descricao' => 'Juntada de petição.',
            'fonte' => FontePublicacao::Datajud,
        ];
    }
}
