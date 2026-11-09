<?php

namespace Tests\Feature;

use App\Mail\ResumoDiario;
use App\Models\Audiencia;
use App\Models\ConfiguracaoEmail;
use App\Models\DisparoConfiguracao;
use App\Models\User;
use App\Services\Disparos;
use App\Support\ResumoEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResumoPersonalizadoTest extends TestCase
{
    use RefreshDatabase;

    private function configurarEnvio(): void
    {
        ConfiguracaoEmail::query()->create([
            'servidor' => 'smtp.hostinger.com', 'porta' => 465, 'criptografia' => 'ssl', 'usuario' => 'avisos@djuricadvocacia.com.br',
            'senha' => 'senha-forte-de-teste', 'remetente_endereco' => 'avisos@djuricadvocacia.com.br', 'remetente_nome' => 'Holocron Djuric', 'ativo' => true,
        ]);
    }

    public function test_administrador_escolhe_as_secoes_e_o_texto_do_resumo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.disparos.salvar', Disparos::RESUMO_MANHA), [
            'assunto' => 'Resumo da manhã',
            'secoes' => ['tarefas'],
            'corpo' => '<p>Bom dia, {nome}.</p>{resumo}',
        ])->assertRedirect();

        $salvo = DisparoConfiguracao::query()->where('tipo', Disparos::RESUMO_MANHA)->first();
        $this->assertSame(['tarefas'], $salvo->secoes);
        $this->assertSame(['tarefas'], Disparos::configuracao(Disparos::RESUMO_MANHA)['secoes']);
    }

    public function test_resumo_sem_marcador_resumo_nao_e_salvo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.disparos.salvar', Disparos::RESUMO_FIM_DO_DIA), [
            'assunto' => 'Resumo de amanhã',
            'secoes' => ['agenda'],
            'corpo' => '<p>Sem as seções.</p>',
        ])->assertSessionHasErrors('corpo');

        $this->assertNull(DisparoConfiguracao::query()->where('tipo', Disparos::RESUMO_FIM_DO_DIA)->first());
    }

    public function test_seção_desmarcada_nao_entra_no_resumo_enviado(): void
    {
        Mail::fake();
        $this->configurarEnvio();
        DisparoConfiguracao::query()->create([
            'tipo' => Disparos::RESUMO_FIM_DO_DIA, 'ativo' => true, 'destinatarios' => ['usuario'], 'assunto' => 'Resumo de amanhã',
            'corpo' => '<p>Olá, {nome}.</p>{resumo}', 'secoes' => ['audiencias'],
        ]);
        $ana = User::factory()->semDoisFatores()->create(['name' => 'Ana <b>Lima</b>', 'email' => 'ana@acesso.test']);
        $ana->emailsAdicionais()->create(['email' => 'ana@copia.test', 'receber_copia' => true]);
        Audiencia::factory()->create(['data_hora' => now()->addDay()->setTime(10, 0)])->responsaveis()->attach($ana->id);

        $this->artisan('emails:resumo fim-do-dia')->assertSuccessful();

        Mail::assertSent(ResumoDiario::class, function (ResumoDiario $mensagem): bool {
            return $mensagem->secoes !== []
                && array_column($mensagem->secoes, 'titulo') === ['Audiências de amanhã']
                && str_contains((string) $mensagem->corpoHtml, 'Olá, Ana &lt;b&gt;Lima&lt;/b&gt;.')
                && ! str_contains((string) $mensagem->corpoHtml, 'Agenda de amanhã');
        });
    }

    public function test_titulo_personalizado_fica_salvo_e_vale_na_configuracao(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.disparos.salvar', Disparos::RESUMO_MANHA), [
            'assunto' => 'Resumo da manhã',
            'secoes' => ['tarefas'],
            'rotulos' => ['tarefas' => 'Para hoje', 'publicacoes' => ''],
            'corpo' => '{resumo}',
        ])->assertRedirect();

        $config = Disparos::configuracao(Disparos::RESUMO_MANHA);
        $this->assertSame('Para hoje', $config['rotulos']['tarefas']);
        $this->assertSame('Publicações do dia', $config['rotulos']['publicacoes']);
    }

    public function test_formato_do_item_troca_as_etiquetas_e_apaga_as_vazias(): void
    {
        $this->assertSame('10:00 · Reunião', ResumoEmail::formatar('{agenda.hora} · {agenda.titulo}', ['hora' => '10:00', 'titulo' => 'Reunião'], 'agenda'));
        // Etiqueta antiga (sem seção) é convertida para a seção do item.
        $this->assertSame('10:00 · Reunião', ResumoEmail::formatar('{hora} · {titulo}', ['hora' => '10:00', 'titulo' => 'Reunião'], 'agenda'));
        // Etiqueta de outra seção some, e a que não tem valor também.
        $this->assertSame('Reunião', ResumoEmail::formatar('{agenda.titulo} {audiencias.local}', ['titulo' => 'Reunião'], 'agenda'));
    }

    public function test_administrador_salva_o_formato_dos_itens(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.disparos.salvar', Disparos::RESUMO_FIM_DO_DIA), [
            'assunto' => 'Resumo de amanhã',
            'secoes' => ['agenda'],
            'formatos' => ['agenda' => '{titulo} às {hora}'],
            'corpo' => '{resumo}',
        ])->assertRedirect();

        $this->assertSame('{titulo} às {hora}', Disparos::configuracao(Disparos::RESUMO_FIM_DO_DIA)['formatos']['agenda']);
        $this->assertSame(ResumoEmail::FORMATOS_PADRAO['audiencias'], Disparos::configuracao(Disparos::RESUMO_FIM_DO_DIA)['formatos']['audiencias']);
    }

    public function test_linha_separadora_entre_os_itens_fica_salva_e_aparece_no_html(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.disparos.salvar', Disparos::RESUMO_FIM_DO_DIA), [
            'assunto' => 'Resumo de amanhã',
            'secoes' => ['agenda'],
            'separadores' => ['agenda' => '1'],
            'corpo' => '{resumo}',
        ])->assertRedirect();

        $this->assertTrue(Disparos::configuracao(Disparos::RESUMO_FIM_DO_DIA)['separadores']['agenda']);

        $html = ResumoEmail::htmlDasSecoes([['titulo' => 'Agenda', 'itens' => ['10:00 · Evento 1', '14:00 · Evento 2'], 'separador' => true]]);
        $this->assertSame(1, substr_count($html, '<hr'));
        $this->assertStringContainsString('Evento 1</p><hr', $html);
    }

    public function test_html_das_secoes_escapa_os_itens(): void
    {
        $html = ResumoEmail::htmlDasSecoes([['titulo' => 'Tarefas', 'itens' => ['<b>x</b> & y']]]);

        $this->assertStringContainsString('<li>&lt;b&gt;x&lt;/b&gt; &amp; y</li>', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }
}
