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

class EnvioEmailTest extends TestCase
{
    use RefreshDatabase;

    private function caixaComAlias(User $dono, string $alias = 'ana@djuric.test', bool $ativa = true): EnderecoEmail
    {
        $caixa = CaixaEmail::query()->firstOrCreate(['endereco' => 'contato@djuric.test'], [
            'nome' => 'Contato', 'smtp_servidor' => 'smtp.test', 'smtp_porta' => 465,
            'imap_servidor' => 'imap.test', 'imap_porta' => 993, 'seguranca' => 'ssl', 'login' => 'contato@djuric.test',
            'senha' => 'senha-de-teste', 'ativo' => $ativa,
        ]);

        return EnderecoEmail::query()->create(['caixa_id' => $caixa->id, 'endereco' => $alias, 'usuario_id' => $dono->id, 'nome_exibicao' => 'Ana']);
    }

    public function test_envia_pelo_alias_do_usuario_e_grava_em_enviados(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $alias = $this->caixaComAlias($ana);

        $this->actingAs($ana)->post(route('mensagens.email.enviar'), [
            'alias_id' => $alias->id, 'para' => 'cliente@exemplo.com, outro@exemplo.com', 'assunto' => 'Documentos', 'corpo' => 'Segue a lista.',
        ])->assertRedirect();

        Mail::assertSent(EmailCaixaMensagem::class, fn (EmailCaixaMensagem $m) => $m->assunto === 'Documentos' && $m->hasTo('cliente@exemplo.com'));

        $enviado = EmailSincronizado::query()->where('direcao', DirecaoEmail::Enviado)->sole();
        $this->assertSame($ana->id, $enviado->usuario_id);
        $this->assertSame(['cliente@exemplo.com', 'outro@exemplo.com'], $enviado->destinatarios);
        $this->assertNotEmpty($enviado->message_id);
    }

    public function test_copia_oculta_vai_no_envio_mas_fica_so_no_registro_do_remetente(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $alias = $this->caixaComAlias($ana);

        $this->actingAs($ana)->post(route('mensagens.email.enviar'), [
            'alias_id' => $alias->id, 'para' => 'cliente@exemplo.com', 'copia_oculta' => 'auditoria@exemplo.com',
            'assunto' => 'Com Cco', 'corpo' => 'Oi.',
        ])->assertRedirect();

        Mail::assertSent(EmailCaixaMensagem::class, fn (EmailCaixaMensagem $m) => $m->assunto === 'Com Cco' && $m->hasBcc('auditoria@exemplo.com') && ! $m->hasTo('auditoria@exemplo.com'));

        $enviado = EmailSincronizado::query()->where('direcao', DirecaoEmail::Enviado)->sole();
        $this->assertSame(['auditoria@exemplo.com'], $enviado->copias_ocultas);
        $this->assertSame([], $enviado->copias);
    }

    public function test_nao_envia_por_alias_de_outro_usuario(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $aliasDoBruno = $this->caixaComAlias($bruno, 'bruno@djuric.test');

        $this->actingAs($ana)->post(route('mensagens.email.enviar'), [
            'alias_id' => $aliasDoBruno->id, 'para' => 'cliente@exemplo.com', 'assunto' => 'Oi', 'corpo' => 'Teste',
        ])->assertNotFound();

        Mail::assertNothingSent();
        $this->assertSame(0, EmailSincronizado::query()->count());
    }

    public function test_caixa_inativa_nao_envia(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $alias = $this->caixaComAlias($ana, 'ana@djuric.test', false);

        $this->actingAs($ana)->post(route('mensagens.email.enviar'), [
            'alias_id' => $alias->id, 'para' => 'cliente@exemplo.com', 'assunto' => 'Oi', 'corpo' => 'Teste',
        ])->assertSessionHasErrors('envio');

        Mail::assertNothingSent();
    }

    public function test_excluir_vai_para_a_lixeira_com_motivo(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $alias = $this->caixaComAlias($ana);
        $email = EmailSincronizado::query()->create([
            'caixa_id' => $alias->caixa_id, 'endereco_id' => $alias->id, 'usuario_id' => $ana->id, 'direcao' => DirecaoEmail::Recebido,
            'message_id' => 'x@y', 'conversa' => hash('sha256', 'x'), 'assunto' => 'Excluir isto', 'remetente' => 'a@b.com',
            'destinatarios' => ['ana@djuric.test'], 'copias' => [], 'anexos' => [], 'data_email' => now(),
        ]);

        $this->actingAs($ana)->post(route('mensagens.email.excluir', $email), ['motivo' => 'Spam'])->assertRedirect();

        $this->assertSoftDeleted('emails_sincronizados', ['id' => $email->id]);
        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'email', 'pasta' => 'lixeira']))->assertSee('Excluir isto');
        $this->actingAs($ana)->get(route('mensagens.index', ['aba' => 'email', 'pasta' => 'recebidos']))->assertDontSee('Excluir isto');
    }

    public function test_tela_de_novo_email_so_mostra_os_aliases_do_usuario(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->caixaComAlias($ana, 'ana@djuric.test');
        $this->caixaComAlias($bruno, 'bruno@djuric.test');

        $this->actingAs($ana)->get(route('mensagens.email.novo'))->assertOk()->assertSee('ana@djuric.test')->assertDontSee('bruno@djuric.test');
    }
}
