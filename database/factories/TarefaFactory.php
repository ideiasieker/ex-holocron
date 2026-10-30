<?php

namespace Database\Factories;

use App\Enums\OrigemTarefa;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoTarefa;
use App\Models\ListaTarefa;
use App\Models\Tarefa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Para testes. No sistema, tarefas nascem pelo serviço App\Services\Tarefas.
 *
 * @extends Factory<Tarefa>
 */
class TarefaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'descricao' => fake('pt_BR')->sentence(4),
            'data' => today()->addDays(5),
            'lista_id' => fn (): int => ListaTarefa::query()->firstOrCreate(['nome_busca' => 'geral'], ['nome' => 'Geral'])->id,
            'prioridade' => PrioridadeTarefa::Media,
            'situacao' => SituacaoTarefa::Pendente,
            'origem' => OrigemTarefa::Manual,
        ];
    }
}
