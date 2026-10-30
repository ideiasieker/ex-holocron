<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Enums\SituacaoPrazo;
use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoSolicitacao;
use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Enums\VinculoPublicacao;
use App\Models\Andamento;
use App\Models\EstadoPrazo;
use App\Models\Feriado;
use App\Models\LogAuditoria;
use App\Models\Prazo;
use App\Models\PrazoHistorico;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use App\Notifications\PublicacaoSemProcesso;
use App\Services\Prazos;
use App\Services\Remarcacoes;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class PublicacoesEPrazosTest extends TestCase
{
    use RefreshDatabase;

    private Prazos $prazos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prazos = app(Prazos::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosPrazo(User $responsavel, ?Processo $processo = null): array
    {
        return [
            'processo_id' => $processo?->id,
            'descricao' => 'Contestação',
            'tipo' => TipoPrazo::Legal,
            'data_inicio' => '2026-11-03',
            'dias' => 15,
            'tipo_contagem' => TipoContagem::DiasUteis,
            'data_fim' => '2026-11-24',
            'responsavel_id' => $responsavel->id,
        ];
    }

    public function test_publicacao_sem_processo_fica_pendente_e_nao_tratada(): void
    {
        $publicacao = Publicacao::factory()->create();

        $this->assertSame(VinculoPublicacao::Pendente, $publicacao->vinculo);
        $this->assertSame(SituacaoPublicacao::NaoTratada, $publicacao->fresh()->situacao);
        $this->assertSame(64, strlen($publicacao->hash_conteudo));
        $this->assertNotNull($publicacao->codigo_publico);

        $publicacao->update(['processo_id' => Processo::factory()->create()->id]);
        $this->assertSame(VinculoPublicacao::Vinculada, $publicacao->fresh()->vinculo);
    }

    public function test_mesma_publicacao_nao_entra_duas_vezes(): void
    {
        $dados = ['conteudo' => 'Intime-se a parte autora.', 'tribunal' => 'TJRJ', 'numero_processo_bruto' => '0001234-03.2026.8.19.0001'];
        Publicacao::factory()->create($dados);

        $this->expectException(QueryException::class);

        Publicacao::factory()->create([...$dados, 'numero_processo_bruto' => '00012340320268190001']);
    }

    public function test_mesmo_texto_em_processos_diferentes_sao_publicacoes_diferentes(): void
    {
        Publicacao::factory()->create(['conteudo' => 'Intime-se.', 'numero_processo_bruto' => '1']);
        Publicacao::factory()->create(['conteudo' => 'Intime-se.', 'numero_processo_bruto' => '2']);

        $this->assertSame(2, Publicacao::query()->count());
    }

    public function test_prazo_nasce_com_versao_1_no_historico(): void
    {
        $responsavel = User::factory()->create();
        $prazo = $this->prazos->criar($this->dadosPrazo($responsavel, Processo::factory()->create()), $responsavel);

        $this->assertSame(1, $prazo->versao);
        $this->assertCount(1, $prazo->historico);
        $this->assertSame('2026-11-24', $prazo->historico->first()->data_fim->toDateString());
        $this->assertTrue($prazo->responsavel->is($responsavel));
    }

    public function test_prazo_exige_responsavel(): void
    {
        $this->expectException(QueryException::class);

        Prazo::factory()->create(['responsavel_id' => null]);
    }

    public function test_prazo_de_publicacao_exige_processo_e_marca_a_publicacao_como_tratada(): void
    {
        $responsavel = User::factory()->create();
        $semProcesso = Publicacao::factory()->create();

        try {
            $this->prazos->criar($this->dadosPrazo($responsavel), $responsavel, $semProcesso);
            $this->fail('Prazo criado de publicação sem processo.');
        } catch (LogicException) {
            $this->assertSame(0, Prazo::query()->count());
        }

        $semProcesso->update(['processo_id' => Processo::factory()->create()->id]);
        $prazo = $this->prazos->criar($this->dadosPrazo($responsavel), $responsavel, $semProcesso->fresh());

        $this->assertSame($semProcesso->processo_id, $prazo->processo_id);
        $publicacao = $semProcesso->fresh();
        $this->assertSame(SituacaoPublicacao::Tratada, $publicacao->situacao);
        $this->assertSame($responsavel->id, $publicacao->tratada_por);
    }

    public function test_uma_publicacao_gera_no_maximo_um_prazo(): void
    {
        $responsavel = User::factory()->create();
        $publicacao = Publicacao::factory()->create(['processo_id' => Processo::factory()->create()->id]);
        $this->prazos->criar($this->dadosPrazo($responsavel), $responsavel, $publicacao);

        $this->expectException(QueryException::class);

        $this->prazos->criar($this->dadosPrazo($responsavel), $responsavel, $publicacao);
    }

    public function test_recalculo_gera_nova_versao_e_preserva_a_anterior(): void
    {
        $responsavel = User::factory()->create();
        $prazo = $this->prazos->criar($this->dadosPrazo($responsavel, Processo::factory()->create()), $responsavel);

        $this->prazos->recalcular($prazo, ['data_fim' => '2026-11-26', 'dias' => 17], 'Feriado municipal não considerado.', $responsavel);

        $prazo->refresh();
        $this->assertSame(2, $prazo->versao);
        $this->assertSame('2026-11-26', $prazo->data_fim->toDateString());
        $this->assertSame(['2026-11-24', '2026-11-26'], $prazo->historico->map(fn (PrazoHistorico $versao): string => $versao->data_fim->toDateString())->all());
        $this->assertSame('Feriado municipal não considerado.', $prazo->historico->last()->motivo);
    }

    public function test_prazo_nao_e_sobrescrito_fora_do_servico(): void
    {
        $prazo = Prazo::factory()->create();

        $this->expectException(LogicException::class);

        $prazo->update(['data_fim' => now()->addMonth()->toDateString()]);
    }

    public function test_recalculo_exige_motivo(): void
    {
        $responsavel = User::factory()->create();
        $prazo = $this->prazos->criar($this->dadosPrazo($responsavel, Processo::factory()->create()), $responsavel);

        $this->expectException(LogicException::class);

        $this->prazos->recalcular($prazo, ['data_fim' => '2026-11-30'], ' ', $responsavel);
    }

    public function test_historico_do_prazo_e_imutavel(): void
    {
        $responsavel = User::factory()->create();
        $prazo = $this->prazos->criar($this->dadosPrazo($responsavel, Processo::factory()->create()), $responsavel);
        $versao = $prazo->historico->first();

        $this->expectException(LogicException::class);

        $versao->update(['motivo' => 'alterado']);
    }

    public function test_qualquer_usuario_pede_remarcacao_e_so_admin_ou_advogado_principal_aprova(): void
    {
        $estagiario = User::factory()->create(['perfil' => Perfil::Estagiario]);
        $advogado = User::factory()->create(['perfil' => Perfil::Advogado]);
        $principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $prazo = $this->prazos->criar($this->dadosPrazo($advogado, Processo::factory()->create()), $advogado);

        $solicitacao = app(Remarcacoes::class)->solicitar($prazo, ['data_fim' => '2026-12-01'], 'Suspensão de expediente no tribunal.', $estagiario);
        $this->assertSame(SituacaoSolicitacao::Pendente, $solicitacao->fresh()->situacao);
        $this->assertSame('prazo', $solicitacao->referencia_type);

        try {
            app(Remarcacoes::class)->decidir($solicitacao, true, $advogado);
            $this->fail('Advogado aprovou remarcação.');
        } catch (AuthorizationException) {
            $this->assertSame(1, $prazo->fresh()->versao);
        }

        app(Remarcacoes::class)->decidir($solicitacao, true, $principal, 'Conferido no site do tribunal.');

        $prazo->refresh();
        $this->assertSame(2, $prazo->versao);
        $this->assertSame('2026-12-01', $prazo->data_fim->toDateString());
        $this->assertSame(SituacaoSolicitacao::Aprovada, $solicitacao->fresh()->situacao);
        $this->assertStringContainsString('Remarcação aprovada', $prazo->historico->last()->motivo);
        $this->assertTrue($prazo->historico->last()->autor->is($principal));
        $this->assertTrue(LogAuditoria::query()->where('acao', AcaoAuditoria::Aprovar)->where('entidade_id', $solicitacao->id)->exists());
    }

    public function test_remarcacao_recusada_nao_muda_o_prazo_e_nao_e_decidida_duas_vezes(): void
    {
        $administrador = User::factory()->administrador()->create();
        $prazo = $this->prazos->criar($this->dadosPrazo($administrador, Processo::factory()->create()), $administrador);
        $solicitacao = app(Remarcacoes::class)->solicitar($prazo, ['data_fim' => '2026-12-01'], 'Pedido.', $administrador);

        app(Remarcacoes::class)->decidir($solicitacao, false, $administrador, 'Sem fundamento.');

        $this->assertSame(1, $prazo->fresh()->versao);
        $this->assertSame(SituacaoSolicitacao::Recusada, $solicitacao->fresh()->situacao);

        $this->expectException(LogicException::class);

        app(Remarcacoes::class)->decidir($solicitacao->fresh(), true, $administrador);
    }

    public function test_publicacao_sem_processo_cadastrado_avisa_administrador_e_advogado_principal(): void
    {
        Notification::fake();
        $administrador = User::factory()->administrador()->create();
        $principal = User::factory()->create(['perfil' => Perfil::AdvogadoPrincipal]);
        $advogado = User::factory()->create(['perfil' => Perfil::Advogado]);
        $inativo = User::factory()->administrador()->inativo()->create();

        $publicacao = Publicacao::factory()->create(['numero_processo_bruto' => '0001234-03.2026.8.19.0001']);

        Notification::assertSentTo([$administrador, $principal], PublicacaoSemProcesso::class, function (PublicacaoSemProcesso $aviso, array $canais) use ($publicacao): bool {
            return $aviso->publicacao->is($publicacao) && $canais === ['database'];
        });
        Notification::assertNotSentTo([$advogado, $inativo], PublicacaoSemProcesso::class);
    }

    public function test_aviso_fica_gravado_para_o_administrador(): void
    {
        $administrador = User::factory()->administrador()->create();

        Publicacao::factory()->create(['tribunal' => 'TRT1', 'numero_processo_bruto' => '0001234-03.2026.5.01.0001']);

        $aviso = $administrador->notifications()->sole();
        $this->assertSame('usuario', $aviso->notifiable_type);
        $this->assertSame('publicacao_sem_processo', $aviso->data['tipo']);
        $this->assertStringContainsString('0001234-03.2026.5.01.0001', $aviso->data['mensagem']);
    }

    public function test_nao_avisa_quando_o_processo_ja_esta_cadastrado_ou_vinculado(): void
    {
        Notification::fake();
        User::factory()->administrador()->create();
        $processo = Processo::factory()->create();

        Publicacao::factory()->create(['numero_processo_bruto' => $processo->numeroCnjFormatado()]);
        Publicacao::factory()->create(['processo_id' => $processo->id]);

        Notification::assertNotSentTo(User::query()->get(), PublicacaoSemProcesso::class);
    }

    public function test_prazo_processual_pode_nascer_de_andamento_e_nasce_aberto(): void
    {
        $responsavel = User::factory()->create();
        $andamento = Andamento::factory()->create(['descricao' => 'Intimação para réplica.']);

        $prazo = $this->prazos->criar([...$this->dadosPrazo($responsavel), 'descricao' => 'Réplica'], $responsavel, $andamento);

        $this->assertTrue($prazo->andamento->is($andamento));
        $this->assertSame($andamento->processo_id, $prazo->processo_id);
        $this->assertNull($prazo->publicacao_id);
        $this->assertTrue($prazo->fresh()->estaEm(SituacaoPrazo::Aberto));
    }

    public function test_mesmo_andamento_nao_entra_duas_vezes(): void
    {
        $andamento = Andamento::factory()->create(['data' => '2026-10-30 10:00:00', 'codigo_movimento' => '85']);

        $this->expectException(QueryException::class);

        Andamento::factory()->create(['processo_id' => $andamento->processo_id, 'data' => '2026-10-30 10:00:00', 'codigo_movimento' => '85', 'descricao' => $andamento->descricao]);
    }

    public function test_estados_do_sistema_ja_existem(): void
    {
        $this->assertSame(
            ['aberto', 'cumprido', 'perdido', 'suspenso', 'cancelado'],
            EstadoPrazo::query()->orderBy('id')->pluck('codigo')->map(fn (SituacaoPrazo $codigo): string => $codigo->value)->all(),
        );
    }

    public function test_feriado_guarda_tipo_e_abrangencia(): void
    {
        $feriado = Feriado::factory()->create(['data' => '2026-11-20', 'descricao' => 'Dia da Consciência Negra']);

        $this->assertSame('2026-11-20', $feriado->data->toDateString());
        $this->assertSame('Feriado', $feriado->tipo->rotulo());
    }
}
