<?php

namespace Tests\Feature;

use App\Enums\DirecaoEmail;
use App\Enums\Perfil;
use App\Jobs\GravarLogAuditoria;
use App\Models\CaixaEmail;
use App\Models\EmailSincronizado;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class MensagemEmailTelaTest extends TestCase
{
    use RefreshDatabase;

    private function email(?User $dono, array $extra = []): EmailSincronizado
    {
        return EmailSincronizado::query()->create(array_merge([
            'caixa_id' => $this->caixa()->id,
            'usuario_id' => $dono?->id,
            'direcao' => DirecaoEmail::Recebido,
            'message_id' => 'msg-'.uniqid(),
            'conversa' => hash('sha256', uniqid()),
            'assunto' => 'Pedido de documentos',
            'remetente' => 'cliente@exemplo.com',
            'destinatarios' => ['ana@djuric.test'],
            'copias' => [],
            'corpo_texto' => 'Segue o pedido.',
            'anexos' => [],
            'data_email' => now(),
        ], $extra));
    }

    private function caixa(): CaixaEmail
    {
        return CaixaEmail::query()->firstOrCreate(['endereco' => 'contato@djuric.test'], [
            'nome' => 'Contato', 'senha' => 'senha-de-teste', 'ativo' => true,
        ]);
    }

    public function test_cada_um_ve_so_os_proprios_emails_e_o_administrador_ve_todos(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $daAna = $this->email($ana, ['assunto' => 'Da Ana']);
        $doBruno = $this->email($bruno, ['assunto' => 'Do Bruno']);

        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'email']))
            ->assertSee('Da Ana')->assertDontSee('Do Bruno');

        $this->actingAs($admin)->get(route('mensagens.index', ['aba' => 'email']))
            ->assertSee('Da Ana')->assertSee('Do Bruno');

        $this->actingAs($ana)->get(route('mensagens.email.show', $doBruno))->assertNotFound();
        $this->actingAs($ana)->get(route('mensagens.email.show', $daAna))->assertOk();
    }

    public function test_administrador_nao_tem_aba_todas_e_filtra_por_usuario_no_e_mail(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('mensagens.index'))
            ->assertOk()
            ->assertDontSee('Todas (administrador)');

        $this->actingAs($admin)->get(route('mensagens.index', ['aba' => 'email']))
            ->assertOk()
            ->assertSee('name="usuario"', false)
            ->assertDontSee('Todas (administrador)');
    }

    public function test_administrador_abrir_email_alheio_gera_auditoria(): void
    {
        Bus::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $daAna = $this->email($ana);

        $this->actingAs($admin)->get(route('mensagens.email.show', $daAna))->assertOk();

        Bus::assertDispatched(GravarLogAuditoria::class);
    }

    public function test_sugestao_de_processo_so_vira_vinculo_quando_confirmada(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $processo = Processo::factory()->create();
        $email = $this->email($ana, ['processo_sugerido_id' => $processo->id]);

        $this->actingAs($ana)->get(route('mensagens.email.show', $email))->assertSee('Confirmar esta sugestão');
        $this->assertNull($email->fresh()->processo_id);

        $this->actingAs($ana)->post(route('mensagens.email.vincular', $email), ['processo_id' => $processo->id])->assertRedirect();

        $this->assertSame($processo->id, $email->fresh()->processo_id);
    }
}
