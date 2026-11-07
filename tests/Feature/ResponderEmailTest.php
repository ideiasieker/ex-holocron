<?php

namespace Tests\Feature;

use App\Enums\DirecaoEmail;
use App\Enums\Perfil;
use App\Mail\EmailCaixaMensagem;
use App\Models\CaixaEmail;
use App\Models\EmailSincronizado;
use App\Models\EnderecoEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResponderEmailTest extends TestCase
{
    use RefreshDatabase;

    private function recebido(User $dono): array
    {
        $caixa = CaixaEmail::query()->create([
            'nome' => 'Contato', 'endereco' => 'contato@djuric.test', 'smtp_servidor' => 'smtp.test', 'smtp_porta' => 465,
            'imap_servidor' => 'imap.test', 'imap_porta' => 993, 'seguranca' => 'ssl', 'login' => 'contato@djuric.test',
            'senha' => 'senha-de-teste', 'ativo' => true,
        ]);
        $alias = EnderecoEmail::query()->create(['caixa_id' => $caixa->id, 'endereco' => 'ana@djuric.test', 'usuario_id' => $dono->id]);
        $email = EmailSincronizado::query()->create([
            'caixa_id' => $caixa->id, 'endereco_id' => $alias->id, 'usuario_id' => $dono->id, 'direcao' => DirecaoEmail::Recebido,
            'message_id' => 'original@cliente.test', 'conversa' => hash('sha256', 'raiz'), 'assunto' => 'Documentos',
            'remetente' => 'cliente@exemplo.com', 'destinatarios' => ['ana@djuric.test'], 'copias' => [], 'anexos' => [],
            'data_email' => now(),
        ]);

        return [$alias, $email];
    }

    public function test_resposta_mantem_a_conversa_e_o_cabecalho_de_resposta(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        [$alias, $original] = $this->recebido($ana);

        $this->actingAs($ana)->post(route('mensagens.email.enviar'), [
            'alias_id' => $alias->id, 'para' => 'cliente@exemplo.com', 'assunto' => 'Re: Documentos',
            'corpo' => 'Recebi, obrigado.', 'responde_a' => $original->codigo_publico,
        ])->assertRedirect();

        Mail::assertSent(EmailCaixaMensagem::class, fn (EmailCaixaMensagem $m) => $m->respondeA === '<original@cliente.test>');

        $resposta = EmailSincronizado::query()->where('direcao', DirecaoEmail::Enviado)->sole();
        $this->assertSame($original->conversa, $resposta->conversa);
    }

    public function test_resposta_aceita_copia_e_copia_oculta(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        [$alias, $original] = $this->recebido($ana);

        $this->actingAs($ana)->post(route('mensagens.email.enviar'), [
            'alias_id' => $alias->id, 'para' => 'cliente@exemplo.com', 'assunto' => 'Re: Documentos',
            'corpo' => 'Segue cópia.', 'responde_a' => $original->codigo_publico,
            'copia' => 'socio@djuric.test', 'copia_oculta' => 'arquivo@djuric.test',
        ])->assertRedirect();

        $resposta = EmailSincronizado::query()->where('direcao', DirecaoEmail::Enviado)->sole();
        $this->assertSame(['socio@djuric.test'], $resposta->copias);
        $this->assertSame(['arquivo@djuric.test'], $resposta->copias_ocultas);
    }

    public function test_so_responde_a_email_recebido_pelo_proprio_usuario(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        [$alias, $doAna] = $this->recebido($ana);

        $this->actingAs($bruno)->post(route('mensagens.email.enviar'), [
            'alias_id' => $alias->id, 'para' => 'cliente@exemplo.com', 'assunto' => 'Re', 'corpo' => 'Oi', 'responde_a' => $doAna->codigo_publico,
        ])->assertNotFound();

        Mail::assertNothingSent();
    }

    public function test_so_o_administrador_restaura_da_lixeira(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        [, $email] = $this->recebido($ana);
        $email->excluir('Teste');

        $this->actingAs($ana)->post(route('mensagens.email.restaurar', $email))->assertForbidden();
        $this->assertSoftDeleted('emails_sincronizados', ['id' => $email->id]);

        $this->actingAs($admin)->post(route('mensagens.email.restaurar', $email))->assertRedirect();
        $this->assertNull($email->fresh()->deleted_at);
    }
}
