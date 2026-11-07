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
            ->assertSee('Oi')
            ->assertSee('Oi todos');

        $this->assertCount(2, MensagemInterna::query()->whereNull('resposta_a_id')->get());
    }

    public function test_duas_conversas_com_a_mesma_pessoa_ficam_numa_linha_do_tempo(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana Teste']);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Bruno Teste']);

        $this->actingAs($ana)->post(route('mensagens.store'), ['destinatarios' => [$bruno->id], 'assunto' => 'Primeiro assunto', 'corpo' => 'Corpo um']);
        $this->actingAs($bruno)->post(route('mensagens.store'), ['destinatarios' => [$ana->id], 'assunto' => 'Segundo assunto', 'corpo' => 'Corpo dois']);

        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'internas']))
            ->assertOk()
            ->assertSee('mensagens/pessoa/'.$bruno->codigo_publico)
            ->assertDontSee('mensagens/'.MensagemInterna::query()->where('assunto', 'Primeiro assunto')->value('id'));

        $this->actingAs($ana)->get(route('mensagens.pessoa', $bruno))
            ->assertOk()
            ->assertSee('Corpo um')
            ->assertSee('Corpo dois');
    }

    public function test_lista_mostra_a_ultima_mensagem_da_conversa_e_nao_a_primeira(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana Teste']);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Bruno Teste']);

        $this->actingAs($ana)->post(route('mensagens.store'), ['destinatarios' => [$bruno->id], 'assunto' => 'Abertura', 'corpo' => 'Primeira fala']);
        $abertura = MensagemInterna::query()->where('assunto', 'Abertura')->firstOrFail();
        $this->actingAs($bruno)->post(route('mensagens.responder', $abertura), ['corpo' => 'Resposta mais recente']);

        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'internas']))
            ->assertOk()
            ->assertSee('Resposta mais recente')
            ->assertDontSee('Primeira fala');
    }
}
