<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\MensagemInterna;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MensagemAgrupadaPorPessoaTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversa_com_uma_pessoa_aparece_em_pessoas_e_com_varias_em_grupos(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana Teste']);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Bruno Teste']);
        $carla = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Carla Teste']);

        $this->actingAs($ana)->post(route('mensagens.store'), ['destinatarios' => [$bruno->id], 'assunto' => 'Assunto em dupla', 'corpo' => 'Oi']);
        $this->actingAs($ana)->post(route('mensagens.store'), ['destinatarios' => [$bruno->id, $carla->id], 'assunto' => 'Assunto do grupo', 'corpo' => 'Oi todos']);

        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'internas']))
            ->assertOk()
            ->assertSee('Pessoas')
            ->assertSee('Grupos')
            ->assertSee('Assunto em dupla')
            ->assertSee('Assunto do grupo');

        $this->assertCount(2, MensagemInterna::query()->whereNull('resposta_a_id')->get());
    }
}
