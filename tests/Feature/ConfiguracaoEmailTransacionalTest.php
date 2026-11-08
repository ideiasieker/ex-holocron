<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Jobs\GravarLogAuditoria;
use App\Mail\ResumoDiario;
use App\Models\Audiencia;
use App\Models\ConfiguracaoEmail;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Models\UsuarioEmail;
use App\Notifications\Aviso;
use App\Notifications\PublicacaoSemProcesso;
use App\Notifications\RedefinicaoSenha;
use App\Notifications\TarefaAguardandoConferencia;
use App\Services\Email\EmailTransacional;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\SentMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage as SymfonySentMessage;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class ConfiguracaoEmailTransacionalTest extends TestCase
{
    use RefreshDatabase;

    private function dados(array $extra = []): array
    {
        return array_merge([
            'servidor' => 'smtp.hostinger.com', 'porta' => 465, 'criptografia' => 'ssl', 'usuario' => 'avisos@djuricadvocacia.com.br',
            'senha' => 'senha-forte-de-teste', 'remetente_endereco' => 'avisos@djuricadvocacia.com.br', 'remetente_nome' => 'Holocron Djuric', 'ativo' => 1,
        ], $extra);
    }

    public function test_administrador_salva_e_a_senha_fica_criptografada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.email-transacional.salvar'), $this->dados())->assertRedirect();

        $config = ConfiguracaoEmail::atual();
        $this->assertSame('senha-forte-de-teste', $config->senha);
        $this->assertStringNotContainsString('senha-forte-de-teste', (string) \DB::table('configuracoes_email')->value('senha'));
    }

    public function test_senha_em_branco_mantem_a_atual(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $this->actingAs($admin)->post(route('configuracoes.email-transacional.salvar'), $this->dados());

        $this->actingAs($admin)->post(route('configuracoes.email-transacional.salvar'), $this->dados(['senha' => '', 'porta' => 587]))->assertRedirect();

        $this->assertSame('senha-forte-de-teste', ConfiguracaoEmail::atual()->senha);
        $this->assertSame(587, ConfiguracaoEmail::atual()->porta);
    }

    public function test_advogado_nao_acessa_a_configuracao(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.email-transacional.index'))->assertForbidden();
    }

    public function test_resumo_so_sai_quando_o_transacional_esta_ativo(): void
    {
        Mail::fake();
        $ana = User::factory()->semDoisFatores()->create();
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@gmail.test', 'receber_copia' => true]);
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(10, 0)])->responsaveis()->attach($ana->id);

        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();
        Mail::assertNothingSent();

        ConfiguracaoEmail::query()->create([...$this->dados(), 'ativo' => true]);
        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();
        Mail::assertSent(ResumoDiario::class, fn (ResumoDiario $m) => $m->hasTo('ana@gmail.test'));
    }

    public function test_resumo_vai_para_o_acesso_e_as_copias_marcadas_sem_repetir(): void
    {
        Mail::fake();
        ConfiguracaoEmail::query()->create([...$this->dados(), 'ativo' => true]);
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@djuricadvocacia.test']);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@gmail.test', 'receber_copia' => false]);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@copia.test', 'receber_copia' => true]);
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(10, 0)])->responsaveis()->attach($ana->id);

        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();

        Mail::assertSent(ResumoDiario::class, fn (ResumoDiario $m) => $m->hasTo('ana@djuricadvocacia.test') && $m->hasTo('ana@copia.test') && ! $m->hasTo('ana@gmail.test') && count($m->to) === 2);
    }

    public function test_principal_de_comunicacoes_substitui_o_acesso_nos_resumos(): void
    {
        Mail::fake();
        ConfiguracaoEmail::query()->create([...$this->dados(), 'ativo' => true]);
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@acesso.test']);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@comunicacao.test', 'tipo' => UsuarioEmail::TIPO_COMUNICACAO, 'receber_copia' => false]);
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(10, 0)])->responsaveis()->attach($ana->id);

        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();

        Mail::assertSent(ResumoDiario::class, fn (ResumoDiario $m) => $m->hasTo('ana@comunicacao.test') && ! $m->hasTo('ana@acesso.test') && count($m->to) === 1);
    }

    public function test_usuario_define_um_unico_principal_de_comunicacoes(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $primeiro = UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'um@test.test', 'receber_copia' => false]);
        $segundo = UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'dois@test.test', 'receber_copia' => false]);

        $this->actingAs($ana)->post(route('perfil.emails.comunicacao', $primeiro))->assertRedirect();
        $this->actingAs($ana)->post(route('perfil.emails.comunicacao', $segundo))->assertRedirect();

        $this->assertSame(UsuarioEmail::TIPO_PESSOAL, $primeiro->fresh()->tipo);
        $this->assertSame(UsuarioEmail::TIPO_COMUNICACAO, $segundo->fresh()->tipo);
        $this->assertSame('dois@test.test', $ana->fresh()->emailDeComunicacao());
    }

    public function test_usuario_nao_marca_email_de_outro_usuario(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create();
        $email = UsuarioEmail::query()->create(['usuario_id' => $outro->id, 'email' => 'outro@test.test', 'receber_copia' => false]);

        $this->actingAs($ana)->post(route('perfil.emails.comunicacao', $email))->assertNotFound();
    }

    public function test_limpar_principal_volta_ao_email_de_acesso(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['email' => 'ana@acesso.test']);
        UsuarioEmail::query()->create(['usuario_id' => $ana->id, 'email' => 'ana@comunicacao.test', 'tipo' => UsuarioEmail::TIPO_COMUNICACAO, 'receber_copia' => false]);

        $this->actingAs($ana)->post(route('perfil.emails.comunicacao.limpar'))->assertRedirect();

        $this->assertSame('ana@acesso.test', $ana->fresh()->emailDeComunicacao());
    }

    public function test_redefinicao_de_senha_usa_a_configuracao_da_tela(): void
    {
        ConfiguracaoEmail::query()->create([...$this->dados(), 'ativo' => true]);
        $usuario = User::factory()->semDoisFatores()->create();

        $mensagem = (new RedefinicaoSenha('token-de-teste'))->toMail($usuario);

        $this->assertSame(EmailTransacional::MAILER, $mensagem->mailer);
        $this->assertSame('avisos@djuricadvocacia.com.br', $mensagem->from[0]);
    }

    public function test_envio_pelo_transacional_fica_registrado_na_auditoria(): void
    {
        Queue::fake();
        $email = (new Email)->from('contato@djuricadvocacia.com')->to('ana@gmail.test')->subject('Assunto de teste')->text('Corpo');
        $enviado = new SentMessage(new SymfonySentMessage($email, Envelope::create($email)));

        event(new MessageSent($enviado, ['mailer' => EmailTransacional::MAILER]));

        Queue::assertPushed(GravarLogAuditoria::class, fn (GravarLogAuditoria $job): bool => $job->dados['acao'] === AcaoAuditoria::EnviarEmail->value
            && $job->dados['dados_depois']['assunto'] === 'Assunto de teste'
            && $job->dados['dados_depois']['remetente'] === 'contato@djuricadvocacia.com'
            && $job->dados['dados_depois']['destinatarios'] === ['ana@gmail.test']);
    }

    public function test_envio_de_outro_mailer_nao_entra_na_auditoria_do_transacional(): void
    {
        Queue::fake();
        $email = (new Email)->from('caixa@djuricadvocacia.com')->to('ana@gmail.test')->subject('Outro')->text('Corpo');
        $enviado = new SentMessage(new SymfonySentMessage($email, Envelope::create($email)));

        event(new MessageSent($enviado, ['mailer' => 'caixa_1']));

        Queue::assertNothingPushed();
    }

    public function test_avisos_internos_nao_geram_email_para_usuarios(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->assertSame(['database'], (new Aviso('tarefa', 'Título', 'Mensagem'))->via($usuario));
        $this->assertSame(['database'], (new TarefaAguardandoConferencia(Tarefa::factory()->create(), $usuario))->via($usuario));
        $this->assertSame(['database'], (new PublicacaoSemProcesso(Publicacao::factory()->create()))->via($usuario));
    }

    public function test_resumo_nao_vai_para_usuario_inativo(): void
    {
        Mail::fake();
        ConfiguracaoEmail::query()->create([...$this->dados(), 'ativo' => true]);
        $inativo = User::factory()->inativo()->semDoisFatores()->create(['email' => 'inativo@djuricadvocacia.test']);
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(10, 0)])->responsaveis()->attach($inativo->id);

        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();

        Mail::assertNothingSent();
    }
}
