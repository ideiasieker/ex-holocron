<?php

namespace Database\Factories;

use App\Enums\OrigemLancamento;
use App\Enums\SituacaoLancamento;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Para testes. No sistema, lançamentos nascem pelo serviço App\Services\Financeiro.
 *
 * @extends Factory<Lancamento>
 */
class LancamentoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => TipoLancamento::Receita,
            'honorario' => false,
            'descricao' => 'Lançamento de teste',
            'valor' => 1000,
            'data_competencia' => today()->toDateString(),
            'situacao' => SituacaoLancamento::Previsto,
            'origem' => OrigemLancamento::Manual,
        ];
    }
}
