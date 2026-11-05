<?php

namespace Tests\Feature;

use App\Models\MensagemInterna;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncluirNaConversaTest extends TestCase
{
    use RefreshDatabase;

    public function test_participante_inclui_pessoa_e_ela_passa_a_ver_a_conversa(): void
    {
        $autor = User::factory()->semDoisFatores()->create();
        $destinatario = User::factory()->semDoisFatores()->create();
        $novata = User::factory()->semDoisFatores()->create();
        $mensagem = MensagemInterna::query()->create(['remetente_id' => $autor->id, 'assunto' => 'Processo X', 'corpo' => 'Olá']);
        $mensagem->destinatarios()->attach($destinatario->id);

        $this->actingAs($novata)->get(route('mensagens.show', $mensagem))->assertForbidden();

        $this->actingAs($destinatario)->post(route('mensagens.incluir', $mensagem), ['usuarios' => [$novata->id]])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($novata)->get(route('mensagens.show', $mensagem))->assertOk()->assertSee('Olá');
    }

    public function test_quem_nao_participa_nao_inclui_ninguem(): void
    {
        $autor = User::factory()->semDoisFatores()->create();
        $destinatario = User::factory()->semDoisFatores()->create();
        $estranho = User::factory()->semDoisFatores()->create();
        $mensagem = MensagemInterna::query()->create(['remetente_id' => $autor->id, 'assunto' => 'Processo Y', 'corpo' => 'Oi']);
        $mensagem->destinatarios()->attach($destinatario->id);

        $this->actingAs($estranho)->post(route('mensagens.incluir', $mensagem), ['usuarios' => [$estranho->id]])->assertForbidden();
    }
}
