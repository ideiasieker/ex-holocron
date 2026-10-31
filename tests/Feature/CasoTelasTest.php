<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\EventoCaso;
use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PerfilContato;
use App\Enums\SituacaoCaso;
use App\Enums\TipoBeneficiario;
use App\Models\Area;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Services\FluxoJuridico;
use App\Services\RegrasRateio;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

/**
 * Fase 3, bloco B2: lista, abertura direta, ficha e conversão do caso
 * (núcleo D-68 a D-76, D-23b; D39, D40).
 */
class CasoTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    private Contato $cliente;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->cliente = Contato::factory()->create(['nome' => 'Joana Antônia']);
        $this->area = Area::factory()->create();
    }

    private function caso(array $dados = []): Caso
    {
        $caso = app(FluxoJuridico::class)->abrirCaso($this->cliente, 'Ação revisional de contrato bancário.', $dados);
        $caso->responsaveis()->attach($this->advogado->id);

        return $caso;
    }

    private function qualificacao(string $nome): Qualificacao
    {
        return Qualificacao::query()->where('nome', $nome)->sole();
    }

    public function test_abre_caso_direto_com_o_cliente(): void
    {
        $this->actingAs($this->advogado)->post(route('casos.store'), [
            'cliente_id' => $this->cliente->id,
            'descricao' => 'Inventário extrajudicial.',
            'area_id' => $this->area->id,
            'nivel_acesso' => 'publico',
            'responsaveis' => [$this->advogado->id],
        ])->assertRedirect();

        $caso = Caso::query()->sole();
        $this->assertNull($caso->atendimento_id);
        $this->assertSame(SituacaoCaso::Aberto, $caso->situacao);
        $this->assertTrue($caso->contatos->first()->is($this->cliente));
        $this->assertTrue((bool) $caso->contatos->first()->pivot->principal);
        $this->assertSame(PerfilContato::Cliente, $this->cliente->fresh()->perfil);
        $this->assertSame('inventario extrajudicial.', $caso->descricao_busca);
        $this->assertSame(EventoCaso::Aberto, $caso->historico->first()->tipo);
    }

    public function test_quem_nao_gere_regras_nao_escolhe_a_regra(): void
    {
        $this->actingAs($this->advogado)->post(route('casos.store'), [
            'cliente_id' => $this->cliente->id,
            'descricao' => 'Caso.',
            'nivel_acesso' => 'publico',
            'responsaveis' => [$this->advogado->id],
            'regra_rateio_id' => 1,
        ])->assertSessionHasErrors('regra_rateio_id');
    }

    public function test_mudanca_de_situacao_e_regra_vao_para_o_historico_e_avisos(): void
    {
        $caso = $this->caso();
        $regra = app(RegrasRateio::class)->criar(
            ['nome' => 'Padrão', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [['beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $this->advogado->id, 'percentual' => 100]],
            $this->administrador,
        );
        $this->assertSame(1, DatabaseNotification::query()->whereNull('read_at')->where('data->tipo', 'regra_rateio_pendente')->count());

        $this->actingAs($this->administrador)->put(route('casos.update', $caso), [
            'descricao' => $caso->descricao,
            'situacao' => 'em_andamento',
            'nivel_acesso' => 'publico',
            'responsaveis' => [$this->advogado->id],
            'regra_rateio_id' => $regra->id,
        ])->assertRedirect(route('casos.show', $caso));

        $caso->refresh();
        $this->assertSame(SituacaoCaso::EmAndamento, $caso->situacao);
        $this->assertSame($regra->id, $caso->regra_rateio_id);
        $this->assertSame(EventoCaso::SituacaoAlterada, $caso->historico->last()->tipo);
        $this->assertSame(0, DatabaseNotification::query()->whereNull('read_at')->where('data->tipo', 'regra_rateio_pendente')->count());
    }

    public function test_envolvidos_entram_e_saem_mas_o_cliente_fica(): void
    {
        $caso = $this->caso();
        $reu = Contato::factory()->create(['nome' => 'Banco Exemplo S.A.']);

        $this->actingAs($this->advogado)->post(route('casos.envolvidos.store', $caso), [
            'contato_id' => $reu->id,
            'qualificacao_id' => $this->qualificacao('Parte contrária')->id,
            'polo' => 'passivo',
        ])->assertRedirect();

        $this->assertCount(2, $caso->contatos()->get());
        $this->assertSame(PerfilContato::Contato, $reu->fresh()->perfil);

        // Repetido não entra.
        $this->actingAs($this->advogado)->post(route('casos.envolvidos.store', $caso), [
            'contato_id' => $reu->id,
            'qualificacao_id' => $this->qualificacao('Parte contrária')->id,
        ])->assertSessionHasErrors('contato_id', null, 'envolvido');

        // O único cliente não sai (D-68).
        $vinculoCliente = $caso->contatos()->get()->firstWhere('id', $this->cliente->id)->pivot->id;
        $this->actingAs($this->advogado)->delete(route('casos.envolvidos.destroy', [$caso, $vinculoCliente]))->assertSessionHasErrors('envolvido');

        $vinculoReu = $caso->contatos()->get()->firstWhere('id', $reu->id)->pivot->id;
        $this->actingAs($this->advogado)->delete(route('casos.envolvidos.destroy', [$caso, $vinculoReu]))->assertRedirect();

        $this->assertCount(1, $caso->contatos()->get());
        $this->assertSame(
            [EventoCaso::Aberto, EventoCaso::ContatoVinculado, EventoCaso::ContatoDesvinculado],
            $caso->historico()->get()->pluck('tipo')->all(),
        );
    }

    public function test_conversao_em_processo_judicial(): void
    {
        $caso = $this->caso(['area_id' => $this->area->id]);

        $this->actingAs($this->advogado)->post(route('casos.converter', $caso), [
            'tipo' => 'judicial', 'numero_cnj' => '123', 'area_id' => $this->area->id,
        ])->assertSessionHasErrors('numero_cnj', null, 'conversao');

        $this->actingAs($this->advogado)->post(route('casos.converter', $caso), [
            'tipo' => 'judicial',
            'numero_cnj' => '0001234-04.2026.8.19.0001',
            'area_id' => $this->area->id,
            'tribunal' => 'tjrj',
            'valor_causa' => '10.000,00',
        ])->assertRedirect();

        $processo = Processo::query()->sole();
        $this->assertSame('00012340420268190001', $processo->numero_cnj);
        $this->assertSame('TJRJ', $processo->tribunal);
        $this->assertSame('10000.00', $processo->valor_causa);
        $this->assertSame($caso->descricao, $processo->objeto);
        $this->assertTrue($processo->contatos->first()->is($this->cliente));
        $this->assertTrue($caso->fresh()->foiConvertido());

        // Um caso gera um processo só (núcleo D-06).
        $this->actingAs($this->advogado)->post(route('casos.converter', $caso), [
            'tipo' => 'extrajudicial', 'area_id' => $this->area->id,
        ])->assertSessionHasErrors('tipo', null, 'conversao');
        $this->assertSame(1, Processo::query()->count());
    }

    public function test_lista_filtra_convertidos_e_esconde_casos_restritos(): void
    {
        $publico = $this->caso();
        $convertido = $this->caso(['area_id' => $this->area->id]);
        app(FluxoJuridico::class)->converterEmProcesso($convertido, ['tipo' => 'extrajudicial']);
        $privado = app(FluxoJuridico::class)->abrirCaso($this->cliente, 'Caso sigiloso.', ['nivel_acesso' => NivelAcesso::Privado]);

        $this->actingAs($this->advogado)->get(route('casos.index'))
            ->assertOk()
            ->assertSee(route('casos.show', $publico))
            ->assertSee(route('casos.show', $convertido))
            ->assertDontSee(route('casos.show', $privado));

        $this->actingAs($this->advogado)->get(route('casos.index', ['convertidos' => 'sim']))
            ->assertSee(route('casos.show', $convertido))
            ->assertDontSee(route('casos.show', $publico));

        $this->actingAs($this->advogado)->get(route('casos.show', $privado))->assertForbidden();
        $this->actingAs($this->administrador)->get(route('casos.index'))->assertSee(route('casos.show', $privado));
    }

    public function test_busca_por_envolvido_ou_descricao_sem_acento(): void
    {
        $caso = $this->caso();

        $this->actingAs($this->advogado)->get(route('casos.index', ['q' => 'antonia']))->assertSee(route('casos.show', $caso));
        $this->actingAs($this->advogado)->get(route('casos.index', ['q' => 'bancario']))->assertSee(route('casos.show', $caso));
        $this->actingAs($this->advogado)->get(route('casos.index', ['q' => 'trabalhista']))->assertDontSee(route('casos.show', $caso));
    }

    public function test_exclusao_so_com_permissao_e_motivo(): void
    {
        $caso = $this->caso();

        $this->actingAs($this->advogado)->delete(route('casos.destroy', $caso), ['motivo' => 'Duplicado'])->assertForbidden();
        $this->actingAs($this->administrador)->delete(route('casos.destroy', $caso), ['motivo' => 'Duplicado'])->assertRedirect(route('casos.index'));

        $this->assertSoftDeleted($caso);
    }

    public function test_telas_abrem(): void
    {
        $caso = $this->caso();

        $this->actingAs($this->advogado)->get(route('casos.index'))->assertOk();
        $this->actingAs($this->advogado)->get(route('casos.create', ['contato' => $this->cliente->codigo_publico]))->assertOk()->assertSee('Joana Antônia');
        $this->actingAs($this->advogado)->get(route('casos.edit', $caso))->assertOk();
        $this->actingAs($this->advogado)->get(route('casos.show', $caso))->assertOk()->assertSee('Converter em processo');
        $this->actingAs($this->administrador)->get(route('casos.edit', $caso))->assertOk()->assertSee('Regra de rateio');
        $this->actingAs($this->advogado)->get(route('contatos.show', $this->cliente))->assertOk()->assertSee(route('casos.show', $caso));
    }
}
