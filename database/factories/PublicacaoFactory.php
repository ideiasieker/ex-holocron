<?php

namespace Database\Factories;

use App\Enums\FontePublicacao;
use App\Models\Publicacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Publicacao>
 */
class PublicacaoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fonte' => FontePublicacao::Djen,
            'tribunal' => 'TJRJ',
            'numero_processo_bruto' => ProcessoFactory::numeroCnjValido(),
            'tipo_ato' => 'Intimação',
            'data_disponibilizacao' => now()->toDateString(),
            'conteudo' => fake('pt_BR')->paragraph(4),
            'coletado_em' => now(),
        ];
    }
}
