<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\MensagemInterna;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MensagemInternaTest extends TestCase
{
    use RefreshDatabase;

    private function enviar(User $de, User $para, string $assunto = 'Pedido', string $corpo = 'Preciso da procuração.'): MensagemInterna
    {
        $this->actingAs($de)->post(route('mensagens.store'), [
            'destinatarios' => [$para->id], 'assunto' => $assunto, 'corpo' => $corpo,
        ])->assertRedirect();

        return MensagemInterna::query()->where('assunto', $assunto)->latest('id')->firstOrFail();
    }

    public function test_envia_e_o_destinatario_ve_na_caixa_de_recebidas(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $mensagem = $this->enviar($ana, $bruno, 'Procuração do cliente X');

        $this->actingAs($bruno)->get(route('mensagens.index', ['aba' => 'recebidas']))->assertSee('Procuração do cliente X');
        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'enviadas']))->assertSee('Procuração do cliente X');
        $this->actingAs($ana)->get(route('mensagens.show', $mensagem))->assertOk();
    }

    public function test_abrir_marca_como_lida_para_quem_recebeu(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $mensagem = $this->enviar($ana, $bruno);

        $this->assertNull($mensagem->destinatarios()->whereKey($bruno->id)->first()->pivot->lida_em);
        $this->actingAs($bruno)->get(route('mensagens.show', $mensagem))->assertOk();
        $this->assertNotNull($mensagem->fresh()->destinatarios()->whereKey($bruno->id)->first()->pivot->lida_em);
    }

    public function test_quem_nao_participa_nao_ve_a_conversa(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $intruso = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $mensagem = $this->enviar($ana, $bruno);

        $this->actingAs($intruso)->get(route('mensagens.show', $mensagem))->assertForbidden();
    }

    public function test_resposta_entra_na_mesma_conversa_e_sobe_na_lista(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $mensagem = $this->enviar($ana, $bruno, 'Conversa original');

        $this->actingAs($bruno)->post(route('mensagens.responder', $mensagem), ['corpo' => 'Segue a procuração.'])->assertRedirect();

        $this->assertSame(1, MensagemInterna::query()->whereNull('resposta_a_id')->where('assunto', 'Conversa original')->count());
        $this->assertSame(1, MensagemInterna::query()->where('resposta_a_id', $mensagem->id)->count());
    }

    public function test_vincula_a_processo_e_busca_encontra_pelo_texto_e_pelo_remetente(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana Lima']);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $mensagem = $this->enviar($ana, $bruno, 'Assunto qualquer', 'Texto com palavra-chave Ibiporã.');
        $processo = Processo::factory()->create();

        $this->actingAs($bruno)->post(route('mensagens.vincular', $mensagem), ['processo_id' => $processo->id])->assertRedirect();
        $this->assertSame($processo->id, $mensagem->fresh()->processo_id);

        $this->actingAs($bruno)->get(route('mensagens.index', ['aba' => 'recebidas', 'q' => 'Ibiporã']))->assertSee('Assunto qualquer');
        $this->actingAs($bruno)->get(route('mensagens.index', ['aba' => 'recebidas', 'q' => 'Ana Lima']))->assertSee('Assunto qualquer');
        $this->actingAs($bruno)->get(route('mensagens.index', ['aba' => 'recebidas', 'q' => 'palavra que não existe']))->assertViewHas('conversas', fn ($conversas) => $conversas->count() === 0);
    }
}
