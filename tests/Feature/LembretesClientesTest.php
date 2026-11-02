<?php

namespace Tests\Feature;

use App\Mail\CopiaNotificacao;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\ConfiguracaoEmail;
use App\Models\Contato;
use App\Models\ContatoEmail;
use App\Models\DisparoConfiguracao;
use App\Models\Evento;
use App\Models\LembreteEnviado;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Notifications\Aviso;
use App\Services\Disparos;
use App\Services\LembretesClientes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LembretesClientesTest extends TestCase
{
    use RefreshDatabase;

    private function configurarTransacional(): void
    {
        foreach ([Disparos::LEMBRETE_AUDIENCIA, Disparos::LEMBRETE_EVENTO, Disparos::LEMBRETE_ATENDIMENTO] as $tipo) {
            DisparoConfiguracao::query()->create(['tipo' => $tipo, 'ativo' => true]);
        }
        ConfiguracaoEmail::query()->create([
            'servidor' => 'smtp.hostinger.com', 'porta' => 465, 'criptografia' => 'ssl', 'usuario' => 'contato@djuricadvocacia.com',
            'senha' => 'senha-de-teste', 'remetente_endereco' => 'contato@djuricadvocacia.com', 'remetente_nome' => 'Djuric Advocacia', 'ativo' => true,
        ]);
    }

    private function clienteComEmail(string $nome, string $email): Contato
    {
        $contato = Contato::factory()->cliente()->create(['nome' => $nome]);
        ContatoEmail::query()->create(['contato_id' => $contato->id, 'email' => $email, 'principal' => true]);

        return $contato;
    }

    public function test_envia_lembrete_de_audiencia_ao_cliente_com_email_dentro_de_24_horas(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);

        $this->assertSame(1, app(LembretesClientes::class)->enviar());

        Mail::assertSent(CopiaNotificacao::class, fn (CopiaNotificacao $mensagem): bool => $mensagem->hasTo('maria@exemplo.test')
            && str_contains($mensagem->titulo, 'Lembrete: audiência'));
        $this->assertSame(1, LembreteEnviado::query()->count());
    }

    public function test_nao_reenvia_o_mesmo_lembrete(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);

        app(LembretesClientes::class)->enviar();
        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertSentCount(1);
    }

    public function test_nao_envia_para_contato_que_nao_e_cliente(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $contato = Contato::factory()->create(['perfil' => 'contato']);
        ContatoEmail::query()->create(['contato_id' => $contato->id, 'email' => 'outro@exemplo.test', 'principal' => true]);
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($contato->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertNothingSent();
    }

    public function test_desligado_no_ambiente_nada_e_enviado_nem_registrado(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        DisparoConfiguracao::query()->where('tipo', Disparos::LEMBRETE_AUDIENCIA)->update(['ativo' => false]);
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertNothingSent();
        $this->assertSame(0, LembreteEnviado::query()->count());
    }

    public function test_nao_envia_fora_da_janela_de_24_horas(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addDays(3)]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertNothingSent();
    }

    public function test_remarcacao_para_outro_horario_gera_novo_lembrete(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        $audiencia = Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);
        app(LembretesClientes::class)->enviar();

        $audiencia->update(['data_hora' => now()->addHours(15)]);

        $this->assertSame(1, app(LembretesClientes::class)->enviar());
        Mail::assertSentCount(2);
    }

    public function test_sem_transacional_configurado_nada_e_enviado(): void
    {
        Mail::fake();
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertNothingSent();
    }

    public function test_atendimento_envia_ao_contato_principal(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $cliente = $this->clienteComEmail('José Lima', 'jose@exemplo.test');
        $atendimento = Atendimento::factory()->create();
        $atendimento->contatos()->attach($cliente->id, ['principal' => true]);
        Evento::query()->create([
            'titulo' => 'Atendimento inicial', 'inicio' => now()->addHours(8), 'fim' => now()->addHours(9),
            'situacao' => 'agendado', 'atendimento_id' => $atendimento->id,
        ]);

        $this->assertSame(1, app(LembretesClientes::class)->enviar());

        Mail::assertSent(CopiaNotificacao::class, fn (CopiaNotificacao $mensagem): bool => $mensagem->hasTo('jose@exemplo.test')
            && str_contains($mensagem->titulo, 'atendimento'));
    }

    public function test_prospect_de_atendimento_nao_recebe_lembrete(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        $prospect = Contato::factory()->create();
        ContatoEmail::query()->create(['contato_id' => $prospect->id, 'email' => 'prospect@exemplo.test', 'principal' => true]);
        $atendimento = Atendimento::factory()->create();
        $atendimento->contatos()->attach($prospect->id, ['principal' => true]);
        Evento::query()->create([
            'titulo' => 'Triagem', 'inicio' => now()->addHours(8), 'fim' => now()->addHours(9),
            'situacao' => 'agendado', 'atendimento_id' => $atendimento->id,
        ]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertNothingSent();
        $this->assertSame(0, LembreteEnviado::query()->count());
    }

    public function test_cliente_sem_email_gera_registro_e_avisa_responsavel_e_administrador(): void
    {
        Notification::fake();
        $this->configurarTransacional();
        $responsavel = User::factory()->semDoisFatores()->create();
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->cliente()->create(['nome' => 'Ana Lima']);
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        $audiencia = Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);
        $audiencia->responsaveis()->attach($responsavel->id);

        app(LembretesClientes::class)->enviar();

        $this->assertDatabaseHas('lembretes_enviados', ['contato_id' => $cliente->id, 'situacao' => LembreteEnviado::SEM_CANAL]);
        Notification::assertSentTo($responsavel, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === LembretesClientes::AVISO_FALHA);
        Notification::assertSentTo($administrador, Aviso::class, fn (Aviso $aviso): bool => $aviso->tipo === LembretesClientes::AVISO_FALHA);
    }

    public function test_erro_no_envio_gera_registro_falhou_e_avisa(): void
    {
        Notification::fake();
        $this->configurarTransacional();
        $responsavel = User::factory()->semDoisFatores()->create();
        $cliente = $this->clienteComEmail('Maria Souza', 'maria@exemplo.test');
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        $audiencia = Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);
        $audiencia->responsaveis()->attach($responsavel->id);
        Mail::shouldReceive('mailer')->andThrow(new \RuntimeException('SMTP recusou a conexão'));

        app(LembretesClientes::class)->enviar();

        $this->assertDatabaseHas('lembretes_enviados', ['contato_id' => $cliente->id, 'situacao' => LembreteEnviado::FALHOU]);
        Notification::assertSentTo($responsavel, Aviso::class, fn (Aviso $aviso): bool => str_contains($aviso->mensagem, 'SMTP recusou'));
    }

    public function test_administrador_reenvia_lembrete_sem_email_depois_do_cadastro(): void
    {
        Mail::fake();
        Notification::fake();
        $this->configurarTransacional();
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->cliente()->create(['nome' => 'Ana Lima']);
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);
        app(LembretesClientes::class)->enviar();
        $lembrete = LembreteEnviado::query()->where('contato_id', $cliente->id)->firstOrFail();
        ContatoEmail::query()->create(['contato_id' => $cliente->id, 'email' => 'ana@exemplo.test', 'principal' => true]);

        $this->actingAs($administrador)->post(route('notificacoes.lembretes.reenviar', $lembrete))->assertRedirect();

        $this->assertSame(LembreteEnviado::ENVIADO, $lembrete->fresh()->situacao);
        $this->assertNull($lembrete->fresh()->motivo);
        Mail::assertSent(CopiaNotificacao::class, fn (CopiaNotificacao $mensagem): bool => $mensagem->hasTo('ana@exemplo.test'));
    }

    public function test_reenvio_e_restrito_ao_administrador(): void
    {
        $cliente = Contato::factory()->cliente()->create();
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);
        $lembrete = LembreteEnviado::query()->create([
            'tipo' => 'audiencia', 'registro_id' => 1, 'contato_id' => $cliente->id, 'inicio_registro' => now()->addHours(5),
            'situacao' => LembreteEnviado::SEM_CANAL, 'motivo' => 'Cliente sem e-mail cadastrado.',
        ]);
        $advogado = User::factory()->semDoisFatores()->create();

        $this->actingAs($advogado)->post(route('notificacoes.lembretes.reenviar', $lembrete))->assertForbidden();
    }

    public function test_tela_de_notificacoes_mostra_o_motivo_da_falha_ao_administrador(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->cliente()->create(['nome' => 'Ana Lima']);
        LembreteEnviado::query()->create([
            'tipo' => 'audiencia', 'registro_id' => 1, 'contato_id' => $cliente->id, 'inicio_registro' => now()->addHours(5),
            'situacao' => LembreteEnviado::SEM_CANAL, 'motivo' => 'Cliente sem e-mail cadastrado.',
        ]);

        $this->actingAs($administrador)->get(route('notificacoes.index'))
            ->assertOk()
            ->assertSee('Lembretes a clientes não enviados')
            ->assertSee('Cliente sem e-mail cadastrado.')
            ->assertSee('Reenviar');
    }
}
