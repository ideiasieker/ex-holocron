<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoSolicitacao;
use App\Enums\TipoContagem;
use App\Enums\TipoPrazo;
use App\Enums\VinculoPublicacao;
use App\Models\Feriado;
use App\Models\LogAuditoria;
use App\Models\Prazo;
use App\Models\PrazoHistorico;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use App\Services\Prazos;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $solicitacao = $this->prazos->solicitarRemarcacao($prazo, ['data_fim' => '2026-12-01'], 'Suspensão de expediente no tribunal.', $estagiario);
        $this->assertSame(SituacaoSolicitacao::Pendente, $solicitacao->fresh()->situacao);
        $this->assertSame('prazo', $solicitacao->referencia_type);

        try {
            $this->prazos->decidir($solicitacao, true, $advogado);
            $this->fail('Advogado aprovou remarcação.');
        } catch (AuthorizationException) {
            $this->assertSame(1, $prazo->fresh()->versao);
        }

        $this->prazos->decidir($solicitacao, true, $principal, 'Conferido no site do tribunal.');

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
        $solicitacao = $this->prazos->solicitarRemarcacao($prazo, ['data_fim' => '2026-12-01'], 'Pedido.', $administrador);

        $this->prazos->decidir($solicitacao, false, $administrador, 'Sem fundamento.');

        $this->assertSame(1, $prazo->fresh()->versao);
        $this->assertSame(SituacaoSolicitacao::Recusada, $solicitacao->fresh()->situacao);

        $this->expectException(LogicException::class);

        $this->prazos->decidir($solicitacao->fresh(), true, $administrador);
    }

    public function test_feriado_guarda_tipo_e_abrangencia(): void
    {
        $feriado = Feriado::factory()->create(['data' => '2026-11-20', 'descricao' => 'Dia da Consciência Negra']);

        $this->assertSame('2026-11-20', $feriado->data->toDateString());
        $this->assertSame('Feriado', $feriado->tipo->rotulo());
    }
}
