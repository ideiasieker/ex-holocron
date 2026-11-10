<?php

namespace Tests\Feature;

use App\Models\Atendimento;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtendimentoSemDataNaListaTest extends TestCase
{
    use RefreshDatabase;

    public function test_atendimento_criado_pelo_evento_aparece_na_primeira_pagina_com_a_data_marcada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        for ($i = 0; $i < 12; $i++) {
            Atendimento::query()->create(['descricao' => "Realizado {$i}", 'realizado_em' => now()->subDays($i + 1), 'modalidade' => 'presencial']);
        }

        $teste = Atendimento::query()->create(['descricao' => 'Teste do evento', 'realizado_em' => null, 'modalidade' => 'presencial']);
        Evento::query()->create([
            'titulo' => 'Teste do evento', 'inicio' => now()->addDays(3)->setTime(10, 0), 'criado_por' => $admin->id, 'atendimento_id' => $teste->id,
        ]);

        $this->actingAs($admin)->get(route('atendimentos.index'))
            ->assertSee('Teste do evento')
            ->assertSee(now()->addDays(3)->setTime(10, 0)->format('d/m/Y H:i'));
    }
}
