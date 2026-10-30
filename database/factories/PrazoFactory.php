<?php

namespace Database\Factories;

use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Para testes. No sistema, prazos nascem pelo serviço App\Services\Prazos,
 * que grava a versão 1 no histórico.
 *
 * @extends Factory<Prazo>
 */
class PrazoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'processo_id' => Processo::factory(),
            'descricao' => 'Contestação',
            'tipo' => TipoPrazo::Legal,
            'data_inicio' => now()->toDateString(),
            'dias' => 15,
            'tipo_contagem' => TipoContagem::DiasUteis,
            'data_fim' => now()->addWeekdays(15)->toDateString(),
            'responsavel_id' => User::factory(),
            'versao' => 1,
        ];
    }
}
