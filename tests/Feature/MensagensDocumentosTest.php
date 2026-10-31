<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\MensagemInterna;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MensagensDocumentosTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversa_resposta_sugestao_cnj_e_sigilo(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Ana']);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario, 'name' => 'Bruno']);
        $carla = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Carla']);
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $processo = Processo::factory()->create();

        $this->actingAs($ana)->post(route('mensagens.store'), ['destinatarios' => [$bruno->id], 'assunto' => 'Petição', 'corpo' => 'Veja o processo '.$processo->numeroCnjFormatado().' hoje.'])->assertSessionHasNoErrors();
        $mensagem = MensagemInterna::query()->firstOrFail();
        $this->assertSame(1, $bruno->notifications()->count());

        $this->actingAs($bruno)->get(route('mensagens.index'))->assertOk()->assertSee('Petição');
        // Sugestão de processo pelo CNJ aparece, mas não é aplicada sozinha.
        $this->actingAs($bruno)->get(route('mensagens.show', $mensagem))->assertOk()->assertSee('Vincular esta conversa');
        $this->assertNull($mensagem->fresh()->processo_id);

        $this->actingAs($bruno)->post(route('mensagens.responder', $mensagem), ['corpo' => 'Feito.'])->assertRedirect();
        $this->assertSame(1, $ana->notifications()->count());

        $this->actingAs($bruno)->post(route('mensagens.vincular', $mensagem), ['processo_id' => $processo->id])->assertRedirect();
        $this->assertSame($processo->id, $mensagem->fresh()->processo_id);

        // Quem não participa não vê; o administrador vê (com auditoria).
        $this->actingAs($carla)->get(route('mensagens.show', $mensagem))->assertForbidden();
        $this->actingAs($admin)->get(route('mensagens.show', $mensagem))->assertOk()->assertSee('Feito.');
    }

    public function test_telas_de_documentos_abrem(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);

        foreach ([route('documentos.lista', 'contratos'), route('documentos.lista', 'procuracoes'), route('documentos.modelos'), route('documentos.posterior', 'jurisprudencia')] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
