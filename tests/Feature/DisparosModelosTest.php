<?php

namespace Tests\Feature;

use App\Enums\SituacaoLancamento;
use App\Mail\CopiaNotificacao;
use App\Models\Audiencia;
use App\Models\ConfiguracaoEmail;
use App\Models\Contato;
use App\Models\ContatoEmail;
use App\Models\DisparoModelo;
use App\Models\Lancamento;
use App\Models\LembreteEnviado;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Services\Disparos;
use App\Services\LembretesClientes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DisparosModelosTest extends TestCase
{
    use RefreshDatabase;

    private function configurarTransacional(): void
    {
        ConfiguracaoEmail::query()->create([
            'servidor' => 'smtp.hostinger.com', 'porta' => 465, 'criptografia' => 'ssl', 'usuario' => 'contato@djuricadvocacia.com',
            'senha' => 'senha-de-teste', 'remetente_endereco' => 'contato@djuricadvocacia.com', 'remetente_nome' => 'Djuric Advocacia', 'ativo' => true,
        ]);
    }

    private function clienteComProcesso(): array
    {
        $cliente = Contato::factory()->cliente()->create(['nome' => 'Maria Souza']);
        ContatoEmail::query()->create(['contato_id' => $cliente->id, 'email' => 'maria@exemplo.test', 'principal' => true]);
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['principal' => true, 'qualificacao_id' => Qualificacao::factory()->create()->id]);

        return [$cliente, $processo];
    }

    private function modeloCobranca(array $extra = []): DisparoModelo
    {
        return DisparoModelo::query()->create(array_merge([
            'nome' => 'Cobrança de honorários',
            'gatilho' => DisparoModelo::GATILHO_COBRANCA,
            'ativo' => true,
            'antecedencia_horas' => 72,
            'destinatarios' => ['cliente'],
            'assunto' => 'Pagamento de {descricao}',
            'corpo' => 'Olá, {nome}. Há {valor} em aberto, com vencimento em {vencimento}.',
        ], $extra));
    }

    public function test_cobranca_atrasada_vai_ao_cliente_com_valor_e_vencimento(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        [, $processo] = $this->clienteComProcesso();
        $modelo = $this->modeloCobranca();
        Lancamento::factory()->create([
            'processo_id' => $processo->id, 'descricao' => 'Honorários iniciais', 'valor' => 2500,
            'situacao' => SituacaoLancamento::Atrasado, 'data_vencimento' => now()->subDays(5),
        ]);

        $this->assertSame(1, app(LembretesClientes::class)->enviar());

        Mail::assertSent(CopiaNotificacao::class, fn (CopiaNotificacao $mensagem): bool => $mensagem->hasTo('maria@exemplo.test')
            && $mensagem->titulo === 'Pagamento de Honorários iniciais'
            && str_contains($mensagem->mensagem, 'R$ 2.500,00 em aberto'));
        $this->assertDatabaseHas('lembretes_enviados', ['tipo' => 'modelo:'.$modelo->id, 'situacao' => LembreteEnviado::ENVIADO]);
    }

    public function test_cobranca_com_vencimento_futuro_so_sai_dentro_da_antecedencia(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        [, $processo] = $this->clienteComProcesso();
        $this->modeloCobranca(['antecedencia_horas' => 48]);
        Lancamento::factory()->create(['processo_id' => $processo->id, 'valor' => 300, 'data_vencimento' => now()->addDays(5)]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());
        Mail::assertNothingSent();
    }

    public function test_lancamento_pago_nao_gera_cobranca(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        [, $processo] = $this->clienteComProcesso();
        $this->modeloCobranca();
        Lancamento::factory()->create([
            'processo_id' => $processo->id, 'situacao' => SituacaoLancamento::Pago, 'data_vencimento' => now()->subDays(2),
        ]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());
        Mail::assertNothingSent();
    }

    public function test_cobranca_nao_e_reenviada_no_mesmo_vencimento(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        [, $processo] = $this->clienteComProcesso();
        $this->modeloCobranca();
        Lancamento::factory()->create(['processo_id' => $processo->id, 'situacao' => SituacaoLancamento::Atrasado, 'data_vencimento' => now()->subDay()]);

        app(LembretesClientes::class)->enviar();
        $this->assertSame(0, app(LembretesClientes::class)->enviar());

        Mail::assertSentCount(1);
    }

    public function test_modelo_de_audiencia_usa_o_texto_do_modelo(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        [, $processo] = $this->clienteComProcesso();
        DisparoModelo::query()->create([
            'nome' => 'Aviso de audiência', 'gatilho' => DisparoModelo::GATILHO_AUDIENCIA, 'ativo' => true, 'antecedencia_horas' => 24,
            'destinatarios' => ['cliente'], 'assunto' => 'Audiência em {data}', 'corpo' => 'Olá, {nome}. Compareça às {hora}.',
        ]);
        Audiencia::factory()->create(['processo_id' => $processo->id, 'data_hora' => now()->addHours(10)]);

        $this->assertSame(1, app(LembretesClientes::class)->enviar());

        Mail::assertSent(CopiaNotificacao::class, fn (CopiaNotificacao $mensagem): bool => str_starts_with($mensagem->titulo, 'Audiência em ')
            && str_contains($mensagem->mensagem, 'Compareça às'));
    }

    public function test_modelo_desligado_nao_envia(): void
    {
        Mail::fake();
        $this->configurarTransacional();
        [, $processo] = $this->clienteComProcesso();
        $this->modeloCobranca(['ativo' => false]);
        Lancamento::factory()->create(['processo_id' => $processo->id, 'situacao' => SituacaoLancamento::Atrasado, 'data_vencimento' => now()->subDay()]);

        $this->assertSame(0, app(LembretesClientes::class)->enviar());
        Mail::assertNothingSent();
    }

    public function test_administrador_cria_e_exclui_modelo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.disparos.modelos.criar'), [
            'nome' => 'Cobrança', 'gatilho' => DisparoModelo::GATILHO_COBRANCA, 'antecedencia_horas' => 24, 'ativo' => '1',
            'assunto' => 'Pagamento', 'corpo' => 'Olá, {nome}. {valor}.',
        ])->assertRedirect();

        $modelo = DisparoModelo::query()->where('nome', 'Cobrança')->firstOrFail();
        $this->assertTrue($modelo->ativo);
        $this->assertNotNull($modelo->codigo_publico);

        $this->actingAs($administrador)->post(route('configuracoes.disparos.modelos.excluir', $modelo->id), ['motivo' => 'Modelo de teste'])->assertRedirect();
        $this->assertSoftDeleted('disparos_modelos', ['id' => $modelo->id]);
    }

    public function test_usuario_comum_nao_cria_modelo(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->post(route('configuracoes.disparos.modelos.criar'), [
            'nome' => 'X', 'gatilho' => DisparoModelo::GATILHO_COBRANCA, 'antecedencia_horas' => 24,
            'assunto' => 'x', 'corpo' => 'x',
        ])->assertForbidden();

        $this->assertSame(0, DisparoModelo::query()->count());
    }

    public function test_variaveis_de_cobranca_entram_na_lista(): void
    {
        $this->assertArrayHasKey('{valor}', Disparos::VARIAVEIS);
        $this->assertArrayHasKey('{vencimento}', Disparos::VARIAVEIS);
        $this->assertArrayHasKey('{descricao}', Disparos::VARIAVEIS);
    }
}
