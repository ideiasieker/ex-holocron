<?php

namespace Tests\Feature;

use App\Enums\EscopoRegraRateio;
use App\Enums\FontePublicacao;
use App\Enums\MotivoAcesso;
use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\Polo;
use App\Enums\TipoBeneficiario;
use App\Enums\TipoProcesso;
use App\Enums\TipoVinculoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\RegistroAcesso;
use App\Models\User;
use App\Services\ConflitosDeInteresse;
use App\Services\FluxoJuridico;
use App\Services\Processos;
use App\Services\RegrasRateio;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

/**
 * Fase 3, bloco B3: lista, cadastro direto, ficha, partes, andamentos,
 * importante e alerta de conflito (núcleo D-55 a D-67, D-17a).
 */
class ProcessoTelasTest extends TestCase
{
    use RefreshDatabase;

    private const CNJ = '0001234-04.2026.8.19.0001';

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
        $this->cliente = Contato::factory()->create(['nome' => 'Mercado São Jorge Ltda']);
        $this->area = Area::factory()->create();
    }

    private function processo(array $dados = []): Processo
    {
        return app(FluxoJuridico::class)->abrirProcesso($this->cliente, [
            'tipo' => TipoProcesso::Extrajudicial,
            'area_id' => $this->area->id,
            'objeto' => 'Notificação extrajudicial de cobrança.',
            ...$dados,
        ], [$this->advogado->id => ['papel' => 'Responsável']]);
    }

    private function qualificacao(string $nome): Qualificacao
    {
        return Qualificacao::query()->where('nome', $nome)->sole();
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosValidos(array $extra = []): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'tipo' => 'judicial',
            'numero_cnj' => self::CNJ,
            'area_id' => $this->area->id,
            'tribunal' => 'tjrj',
            'tipo_acao' => 'Ação de cobrança',
            'valor_causa' => '25.000,00',
            'nivel_acesso' => 'publico',
            'responsaveis' => [$this->advogado->id],
            'papeis' => [$this->advogado->id => 'Advogado'],
            ...$extra,
        ];
    }

    public function test_cadastra_processo_direto_com_cliente_e_papel(): void
    {
        $this->actingAs($this->advogado)->post(route('processos.store'), $this->dadosValidos())->assertRedirect();

        $processo = Processo::query()->sole();
        $this->assertSame('00012340420268190001', $processo->numero_cnj);
        $this->assertSame('TJRJ', $processo->tribunal);
        $this->assertSame('25000.00', $processo->valor_causa);
        $this->assertTrue($processo->contatos->first()->is($this->cliente));
        $this->assertSame('Advogado', $processo->responsaveis->first()->pivot->papel);

        // Sem regra de rateio, o administrador é avisado (D18).
        $this->assertSame('regra_rateio_pendente', $this->administrador->notifications()->sole()->data['tipo']);
    }

    public function test_cnj_invalido_ou_repetido_e_recusado(): void
    {
        $this->actingAs($this->advogado)->post(route('processos.store'), $this->dadosValidos(['numero_cnj' => '0001234-99.2026.8.19.0001']))
            ->assertSessionHasErrors('numero_cnj');

        $this->processo(['tipo' => TipoProcesso::Judicial, 'numero_cnj' => self::CNJ]);

        $this->actingAs($this->advogado)->post(route('processos.store'), $this->dadosValidos())
            ->assertSessionHasErrors('numero_cnj');

        $this->actingAs($this->advogado)->post(route('processos.store'), $this->dadosValidos(['tipo' => 'extrajudicial', 'numero_cnj' => self::CNJ]))
            ->assertSessionHasErrors('numero_cnj');

        $this->assertSame(1, Processo::query()->count());
    }

    public function test_conflito_de_interesse_alerta_sem_bloquear(): void
    {
        $outroProcesso = $this->processo();
        $contrario = Contato::factory()->create(['nome' => 'Distribuidora Rival']);
        $contrario->update(['perfil' => 'cliente']);
        app(FluxoJuridico::class)->abrirProcesso($contrario, ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->area->id]);

        // O cliente de um processo entra como parte contrária no outro.
        $this->actingAs($this->advogado)->post(route('processos.partes.store', $outroProcesso), [
            'contato_id' => $contrario->id,
            'qualificacao_id' => $this->qualificacao('Parte contrária')->id,
        ])->assertRedirect();

        $this->assertCount(2, $outroProcesso->contatos()->get());
        $this->assertTrue(app(ConflitosDeInteresse::class)->temConflito($contrario));

        $aviso = $this->advogado->notifications()->where('data->tipo', ConflitosDeInteresse::AVISO)->sole();
        $this->assertSame($contrario->id, $aviso->data['contato_id']);

        $this->actingAs($this->advogado)->get(route('processos.show', $outroProcesso))
            ->assertOk()->assertSee('Possível conflito de interesse: Distribuidora Rival');
        $this->actingAs($this->advogado)->get(route('contatos.show', $contrario))
            ->assertOk()->assertSee('Possível conflito de interesse');
    }

    /**
     * Maria é nossa cliente no processo A. No processo B, o cliente é João.
     */
    private function mariaEJoao(?Polo $poloJoao): array
    {
        $maria = Contato::factory()->create(['nome' => 'Maria Teixeira']);
        $joao = Contato::factory()->create(['nome' => 'João Batista']);
        $fluxo = app(FluxoJuridico::class);
        $responsavel = [$this->advogado->id => ['papel' => null]];

        $processoA = $fluxo->abrirProcesso($maria, ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->area->id, 'objeto' => 'Processo A'], $responsavel, Polo::Ativo);
        $processoB = $fluxo->abrirProcesso($joao, ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->area->id, 'objeto' => 'Processo B'], $responsavel, $poloJoao);

        return [$maria, $processoA, $processoB];
    }

    public function test_conflito_pelo_polo_oposto_ao_do_cliente(): void
    {
        [$maria, , $processoB] = $this->mariaEJoao(Polo::Ativo);

        // Maria entra como Ré (polo passivo) contra João (polo ativo).
        $this->actingAs($this->advogado)->post(route('processos.partes.store', $processoB), [
            'contato_id' => $maria->id,
            'qualificacao_id' => $this->qualificacao('Réu')->id,
            'polo' => 'passivo',
        ])->assertRedirect();

        $this->assertTrue(app(ConflitosDeInteresse::class)->temConflito($maria));
        $this->assertSame(1, $this->advogado->notifications()->where('data->tipo', ConflitosDeInteresse::AVISO)->count());
    }

    public function test_mesmo_polo_do_cliente_nao_e_conflito(): void
    {
        [$maria, , $processoB] = $this->mariaEJoao(Polo::Ativo);

        // Maria é coautora, ao lado de João.
        $this->actingAs($this->advogado)->post(route('processos.partes.store', $processoB), [
            'contato_id' => $maria->id,
            'qualificacao_id' => $this->qualificacao('Autor')->id,
        ])->assertRedirect();

        $this->assertFalse(app(ConflitosDeInteresse::class)->temConflito($maria));
        $this->assertSame(0, $this->advogado->notifications()->where('data->tipo', ConflitosDeInteresse::AVISO)->count());
    }

    public function test_cliente_com_termo_proprio_e_polo_desconhecido(): void
    {
        // João sem polo no vínculo de cliente, mas também cadastrado como Requerido: o polo dele é passivo.
        [$maria, , $processoB] = $this->mariaEJoao(null);
        $joao = $processoB->contatos()->first();
        app(Processos::class)->vincular($processoB, $joao, $this->qualificacao('Requerido'), Polo::Passivo);

        // Maria como Ré fica do mesmo lado de João: sem conflito.
        app(Processos::class)->vincular($processoB, $maria, $this->qualificacao('Réu'), Polo::Passivo);
        $this->assertFalse(app(ConflitosDeInteresse::class)->temConflito($maria));

        // Mudando o polo de Maria para ativo, ela fica contra João: conflito e aviso.
        $vinculo = $processoB->contatos()->get()->first(fn ($contato) => $contato->id === $maria->id)->pivot->id;
        $this->actingAs($this->advogado)->patch(route('processos.partes.update', [$processoB, $vinculo]), ['polo' => 'ativo'])->assertRedirect();

        $this->assertTrue(app(ConflitosDeInteresse::class)->temConflito($maria));
        $this->assertSame(1, $this->advogado->notifications()->where('data->tipo', ConflitosDeInteresse::AVISO)->count());
    }

    public function test_sem_polo_do_cliente_quem_esta_num_polo_conta_como_contrario(): void
    {
        [$maria, , $processoB] = $this->mariaEJoao(null);

        app(Processos::class)->vincular($processoB, $maria, $this->qualificacao('Executado'), Polo::Passivo);

        $this->assertTrue(app(ConflitosDeInteresse::class)->temConflito($maria));
    }

    public function test_conflito_nao_revela_processo_privado(): void
    {
        $privado = $this->processo(['nivel_acesso' => NivelAcesso::Privado, 'objeto' => 'Assunto sigiloso']);
        $privado->responsaveis()->sync([$this->administrador->id]);
        $publico = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $this->area->id],
            [$this->advogado->id => ['papel' => null]],
        );

        $this->actingAs($this->advogado)->post(route('processos.partes.store', $publico), [
            'contato_id' => $this->cliente->id,
            'qualificacao_id' => $this->qualificacao('Parte contrária')->id,
        ]);

        // O cliente só é cliente no processo privado: para quem não o vê, não há alerta nem aviso.
        $this->assertSame(0, $this->advogado->notifications()->where('data->tipo', ConflitosDeInteresse::AVISO)->count());
        $this->actingAs($this->advogado)->get(route('processos.show', $publico))
            ->assertOk()->assertDontSee('Possível conflito de interesse')->assertDontSee('sigiloso');

        // Quem vê os dois lados recebe o alerta completo.
        $this->actingAs($this->administrador)->get(route('processos.show', $publico))
            ->assertOk()->assertSee('Possível conflito de interesse')->assertDontSee('Assunto sigiloso');
    }

    public function test_partes_entram_e_saem_mas_o_cliente_fica(): void
    {
        $processo = $this->processo();
        $testemunha = Contato::factory()->create();

        $this->actingAs($this->advogado)->post(route('processos.partes.store', $processo), [
            'contato_id' => $testemunha->id,
            'qualificacao_id' => $this->qualificacao('Testemunha')->id,
        ])->assertRedirect();

        $vinculos = $processo->contatos()->get();
        $vinculoCliente = $vinculos->firstWhere('id', $this->cliente->id)->pivot->id;
        $vinculoTestemunha = $vinculos->firstWhere('id', $testemunha->id)->pivot->id;

        $this->actingAs($this->advogado)->delete(route('processos.partes.destroy', [$processo, $vinculoCliente]))->assertSessionHasErrors('parte');
        $this->actingAs($this->advogado)->delete(route('processos.partes.destroy', [$processo, $vinculoTestemunha]))->assertRedirect();

        $this->assertCount(1, $processo->contatos()->get());
    }

    public function test_andamento_manual_advogado_e_importante(): void
    {
        $processo = $this->processo();

        $this->actingAs($this->advogado)->post(route('processos.andamentos.store', $processo), [
            'data' => now()->subDay()->format('Y-m-d\TH:i'),
            'descricao' => 'Juntada de petição.',
        ])->assertRedirect();
        $this->assertSame(FontePublicacao::Manual, $processo->andamentos()->sole()->fonte);

        $this->actingAs($this->advogado)->post(route('processos.advogados.store', $processo), [
            'lado' => 'contrario', 'nome_externo' => 'Dr. Fulano', 'oab_numero' => '12345', 'oab_uf' => 'rj',
        ])->assertRedirect();
        $this->assertSame('RJ', $processo->advogados()->sole()->oab_uf);

        $this->actingAs($this->advogado)->post(route('processos.importante', $processo));
        $this->assertTrue($processo->marcadoComoImportantePor()->whereKey($this->advogado->id)->exists());
        $this->actingAs($this->advogado)->get(route('processos.index', ['importantes' => 1]))->assertSee(route('processos.show', $processo));

        $this->actingAs($this->advogado)->post(route('processos.importante', $processo));
        $this->assertFalse($processo->marcadoComoImportantePor()->whereKey($this->advogado->id)->exists());
    }

    public function test_processo_privado_some_da_lista_e_o_acesso_fica_registrado(): void
    {
        $privado = $this->processo(['nivel_acesso' => NivelAcesso::Privado]);
        $privado->responsaveis()->sync([$this->administrador->id]);
        $publico = $this->processo();

        $this->actingAs($this->advogado)->get(route('processos.index'))
            ->assertSee(route('processos.show', $publico))
            ->assertDontSee(route('processos.show', $privado));
        $this->actingAs($this->advogado)->get(route('processos.show', $privado))->assertForbidden();

        $this->actingAs($this->administrador)->get(route('processos.show', $privado))->assertOk();
        $acesso = RegistroAcesso::query()->sole();
        $this->assertSame(MotivoAcesso::ProcessoPrivado, $acesso->motivo);
        $this->assertSame($this->administrador->id, $acesso->usuario_id);
    }

    public function test_busca_por_numero_parte_ou_tipo_de_acao(): void
    {
        $processo = $this->processo(['tipo' => TipoProcesso::Judicial, 'numero_cnj' => self::CNJ, 'tipo_acao' => 'Execução de título']);

        $this->actingAs($this->advogado)->get(route('processos.index', ['q' => '0001234']))->assertSee(route('processos.show', $processo));
        $this->actingAs($this->advogado)->get(route('processos.index', ['q' => 'sao jorge']))->assertSee(route('processos.show', $processo));
        $this->actingAs($this->advogado)->get(route('processos.index', ['q' => 'execucao']))->assertSee(route('processos.show', $processo));
        $this->actingAs($this->advogado)->get(route('processos.index', ['q' => 'divorcio']))->assertDontSee(route('processos.show', $processo));
    }

    public function test_regra_escolhida_na_edicao_encerra_o_aviso(): void
    {
        $processo = $this->processo();
        $regra = app(RegrasRateio::class)->criar(
            ['nome' => 'Padrão', 'escopo' => EscopoRegraRateio::Global, 'vigencia_inicio' => '2026-01-01'],
            [['beneficiario_tipo' => TipoBeneficiario::Usuario, 'beneficiario_id' => $this->advogado->id, 'percentual' => 100]],
            $this->administrador,
        );

        $this->actingAs($this->administrador)->put(route('processos.update', $processo), [
            'tipo' => 'extrajudicial',
            'area_id' => $this->area->id,
            'situacao' => 'suspenso',
            'nivel_acesso' => 'publico',
            'responsaveis' => [$this->advogado->id],
            'regra_rateio_id' => $regra->id,
        ])->assertRedirect(route('processos.show', $processo));

        $this->assertSame($regra->id, $processo->fresh()->regra_rateio_id);
        $this->assertSame(0, DatabaseNotification::query()->whereNull('read_at')->where('data->tipo', 'regra_rateio_pendente')->count());
    }

    public function test_recurso_novo_nasce_vinculado_a_origem(): void
    {
        $origem = $this->processo(['tipo' => TipoProcesso::Judicial, 'numero_cnj' => self::CNJ, 'tribunal' => 'TJRJ']);

        $this->actingAs($this->advogado)
            ->get(route('processos.create', ['origem' => $origem->codigo_publico, 'vinculo' => 'recurso']))
            ->assertOk()->assertSee('Novo recurso do processo')->assertSee('Mercado São Jorge Ltda');

        $this->actingAs($this->advogado)->post(route('processos.store'), $this->dadosValidos([
            'numero_cnj' => '0005678-83.2026.8.19.0000',
            'vinculo_origem_id' => $origem->id,
            'vinculo_tipo' => 'recurso',
        ]))->assertSessionHasNoErrors();

        $recurso = Processo::query()->whereKeyNot($origem->id)->sole();
        $this->assertSame(TipoVinculoProcesso::Recurso, $recurso->vinculoDeOrigem->tipo);
        $this->assertTrue($recurso->vinculoDeOrigem->principal->is($origem));

        $this->actingAs($this->advogado)->get(route('processos.show', $origem))
            ->assertOk()->assertSee(route('processos.show', $recurso));
    }

    public function test_vinculo_de_processo_existente_sem_ciclo_e_apenso_fora_da_lista(): void
    {
        $principal = $this->processo(['objeto' => 'Ação principal']);
        $apenso = $this->processo(['objeto' => 'Embargos apensados']);

        $this->actingAs($this->advogado)->post(route('processos.vinculos.store', $principal), [
            'processo_vinculado_id' => $apenso->id, 'tipo' => 'apenso',
        ])->assertSessionHasNoErrors();

        // Ciclo: o principal não pode virar apenso do próprio apenso.
        $this->actingAs($this->advogado)->post(route('processos.vinculos.store', $apenso), [
            'processo_vinculado_id' => $principal->id, 'tipo' => 'desdobramento',
        ])->assertSessionHasErrors('processo_vinculado_id', null, 'vinculo');

        // Uma origem só.
        $outro = $this->processo();
        $this->actingAs($this->advogado)->post(route('processos.vinculos.store', $outro), [
            'processo_vinculado_id' => $apenso->id, 'tipo' => 'recurso',
        ])->assertSessionHasErrors('processo_vinculado_id', null, 'vinculo');

        // Apensos aparecem sempre na lista (o filtro "Mostrar apensos" foi retirado).
        $this->actingAs($this->advogado)->get(route('processos.index'))->assertSee(route('processos.show', $apenso));

        $vinculo = $apenso->vinculoDeOrigem;
        $this->actingAs($this->advogado)->delete(route('processos.vinculos.destroy', [$principal, $vinculo->id]))->assertRedirect();
        $this->assertSoftDeleted($vinculo);
        $this->assertNull($apenso->fresh()->vinculoDeOrigem);
    }

    public function test_vinculo_com_processo_privado_nao_aparece_para_quem_nao_ve(): void
    {
        $principal = $this->processo();
        $privado = $this->processo(['nivel_acesso' => NivelAcesso::Privado, 'objeto' => 'Desdobramento sigiloso']);
        $privado->responsaveis()->sync([$this->administrador->id]);
        app(Processos::class)->vincularProcessos($principal, $privado, TipoVinculoProcesso::Desdobramento, null, $this->administrador);

        $this->actingAs($this->advogado)->get(route('processos.show', $principal))
            ->assertOk()->assertDontSee('Desdobramento sigiloso')->assertDontSee(route('processos.show', $privado));
        $this->actingAs($this->advogado)->getJson(route('processos.buscar', ['q' => 'sigiloso']))->assertJsonCount(0, 'resultados');
    }

    public function test_exclusao_e_telas(): void
    {
        $processo = $this->processo();

        $this->actingAs($this->advogado)->get(route('processos.index'))->assertOk();
        $this->actingAs($this->advogado)->get(route('processos.create', ['contato' => $this->cliente->codigo_publico]))->assertOk()->assertSee('Mercado São Jorge Ltda');
        $this->actingAs($this->advogado)->get(route('processos.edit', $processo))->assertOk();
        $this->actingAs($this->advogado)->get(route('processos.show', $processo))->assertOk();
        $this->actingAs($this->advogado)->get(route('contatos.show', $this->cliente))->assertOk()->assertSee(route('processos.show', $processo));

        $this->actingAs($this->advogado)->delete(route('processos.destroy', $processo), ['motivo' => 'Duplicado'])->assertForbidden();
        $this->actingAs($this->administrador)->delete(route('processos.destroy', $processo), ['motivo' => 'Duplicado'])->assertRedirect(route('processos.index'));
        $this->assertSoftDeleted($processo);
    }
}
