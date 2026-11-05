<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\SituacaoPublicacao;
use App\Enums\TipoOabMonitorada;
use App\Enums\TipoProcesso;
use App\Models\Andamento;
use App\Models\Area;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\ListaTarefa;
use App\Models\OabMonitorada;
use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\FluxoJuridico;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 3, bloco B4: lista, indicadores, filtros, vínculo, tratamento e
 * descarte de publicações (núcleo D-102 a D-111; D42).
 */
class PublicacaoTelasTest extends TestCase
{
    use RefreshDatabase;

    private const CNJ = '0001234-04.2026.8.19.0001';

    private User $administrador;

    private User $advogado;

    private Processo $processo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->processo = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Judicial, 'numero_cnj' => self::CNJ, 'tribunal' => 'TJRJ', 'area_id' => Area::factory()->create()->id],
            [$this->advogado->id => ['papel' => null]],
        );
    }

    private function publicacao(array $dados = []): Publicacao
    {
        return Publicacao::factory()->create([
            'numero_processo_bruto' => '00099990020268190001',
            'conteudo' => 'Intime-se a parte autora para se manifestar em 15 dias.',
            ...$dados,
        ]);
    }

    public function test_com_processo_cadastrado_vincula_sozinha_e_entra_na_linha_do_tempo(): void
    {
        $publicacao = $this->publicacao(['numero_processo_bruto' => self::CNJ, 'conteudo' => 'Designada audiência de conciliação.']);

        $this->assertSame($this->processo->id, $publicacao->processo_id);
        $this->assertSame(0, $this->administrador->notifications()->where('data->tipo', 'publicacao_sem_processo')->count());

        $this->actingAs($this->advogado)->get(route('processos.show', $this->processo))
            ->assertOk()->assertSee('Designada audiência de conciliação.')->assertSee(route('publicacoes.show', $publicacao));
    }

    public function test_processo_cadastrado_depois_recolhe_as_publicacoes(): void
    {
        $publicacao = $this->publicacao(['numero_processo_bruto' => '0005678-83.2026.8.19.0000']);
        $this->assertNull($publicacao->processo_id);
        $this->assertSame(1, $this->administrador->notifications()->whereNull('read_at')->where('data->tipo', 'publicacao_sem_processo')->count());

        $novo = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Judicial, 'numero_cnj' => '0005678-83.2026.8.19.0000', 'area_id' => $this->processo->area_id],
        );

        $this->assertSame($novo->id, $publicacao->fresh()->processo_id);
        $this->assertSame(0, $this->administrador->notifications()->whereNull('read_at')->where('data->tipo', 'publicacao_sem_processo')->count());
    }

    public function test_vinculo_manual_quando_o_numero_nao_bate(): void
    {
        $publicacao = $this->publicacao(['numero_processo_bruto' => 'Proc. 1234/2026']);
        $this->assertNull($publicacao->processo_id);

        $this->actingAs($this->advogado)->post(route('publicacoes.vincular', $publicacao), ['processo_id' => $this->processo->id])->assertRedirect();
        $this->assertSame($this->processo->id, $publicacao->fresh()->processo_id);
    }

    public function test_tratar_exige_processo_e_ao_menos_uma_acao(): void
    {
        $semProcesso = $this->publicacao();
        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $semProcesso), ['sem_acao' => 1])
            ->assertSessionHasErrors('tratamento', null, 'tratamento');

        $publicacao = $this->publicacao(['processo_id' => $this->processo->id]);
        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $publicacao), [])
            ->assertSessionHasErrors('tratamento', null, 'tratamento');
        $this->assertSame(SituacaoPublicacao::NaoTratada, $publicacao->fresh()->situacao);

        // Depois de tratar, abre a próxima não tratada (a publicação sem processo, criada antes).
        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $publicacao), ['sem_acao' => 1])->assertRedirect(route('publicacoes.show', $semProcesso));
        $this->assertSame(SituacaoPublicacao::Tratada, $publicacao->fresh()->situacao);
    }

    public function test_sem_acao_registra_no_historico_quem_marcou_com_data_e_hora(): void
    {
        $publicacao = $this->publicacao(['processo_id' => $this->processo->id, 'data_disponibilizacao' => '2026-11-04']);

        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $publicacao), ['sem_acao' => 1])
            ->assertSessionHasNoErrors()->assertRedirect(route('publicacoes.index'));

        // O texto da publicação entra sempre; a marcação "sem ação" entra como segundo andamento.
        $descricoes = Andamento::query()->pluck('descricao')->all();
        $this->assertCount(2, $descricoes);
        $this->assertStringContainsString('Marcado por '.$this->advogado->name.' em ', implode(' ', $descricoes));
        $this->assertSame($this->advogado->id, $publicacao->fresh()->tratada_por);
        $this->assertNotNull($publicacao->fresh()->tratada_em);
    }

    public function test_tratar_com_prazo_tarefa_e_audiencia(): void
    {
        $publicacao = $this->publicacao(['processo_id' => $this->processo->id, 'data_disponibilizacao' => '2026-11-04']);

        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $publicacao), [
            'com_prazo' => 1,
            'prazo' => ['descricao' => 'Manifestação', 'tipo' => 'legal', 'data_inicio' => '2026-11-05', 'dias' => 5, 'tipo_contagem' => 'dias_uteis', 'responsavel_id' => $this->advogado->id],
            'com_tarefa' => 1,
            'tarefa' => ['descricao' => 'Redigir manifestação', 'data' => '2026-11-09', 'responsaveis' => [$this->advogado->id]],
            'com_audiencia' => 1,
            'audiencia' => ['tipo' => 'conciliacao', 'data_hora' => '2026-12-01T14:00', 'modalidade' => 'presencial', 'responsaveis' => [$this->advogado->id]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('publicacoes.index'));

        // 5 dias úteis a partir de quinta, 05/11: sexta, segunda, terça, quarta, quinta (12/11).
        $prazo = Prazo::query()->sole();
        $this->assertSame('2026-11-12', $prazo->data_fim->toDateString());
        $this->assertTrue($prazo->publicacao->is($publicacao));

        $tarefa = Tarefa::query()->sole();
        $this->assertSame($this->processo->id, $tarefa->processo_id);
        $this->assertSame(ListaTarefa::NOME_UNICA, $tarefa->lista->nome);

        $this->assertSame($this->processo->id, Audiencia::query()->sole()->processo_id);
        $this->assertStringContainsString('Intime-se', Andamento::query()->sole()->descricao);
        $this->assertSame(SituacaoPublicacao::Tratada, $publicacao->fresh()->situacao);
        $this->assertSame($this->advogado->id, $publicacao->fresh()->tratada_por);

        // Uma publicação gera um prazo só, e tratada não se trata de novo.
        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $publicacao), ['sem_acao' => 1])
            ->assertSessionHasErrors('tratamento', null, 'tratamento');
    }

    public function test_descarte_sem_motivo_e_sem_volta(): void
    {
        $publicacao = $this->publicacao();

        $this->actingAs($this->advogado)->post(route('publicacoes.descartar', $publicacao))->assertRedirect(route('publicacoes.index'));
        $this->assertSame(SituacaoPublicacao::Descartada, $publicacao->fresh()->situacao);

        $this->actingAs($this->advogado)->post(route('publicacoes.descartar', $publicacao))->assertSessionHasErrors('tratamento', null, 'tratamento');
        $this->actingAs($this->advogado)->post(route('publicacoes.tratar', $publicacao), ['sem_acao' => 1])->assertSessionHasErrors('tratamento', null, 'tratamento');
    }

    public function test_indicadores_filtros_e_exportacao(): void
    {
        $naoTratada = $this->publicacao(['tipo_ato' => 'Intimação']);
        $tratada = $this->publicacao(['processo_id' => $this->processo->id, 'tipo_ato' => 'Despacho', 'conteudo' => 'Vista ao perito.']);
        $tratada->update(['situacao' => SituacaoPublicacao::Tratada, 'tratada_em' => now(), 'tratada_por' => $this->advogado->id]);

        $resposta = $this->actingAs($this->advogado)->get(route('publicacoes.index'))->assertOk();
        $this->assertSame(['Não tratadas de hoje' => 1, 'Tratadas hoje' => 1, 'Descartadas hoje' => 0, 'Total não tratadas' => 1], $resposta->viewData('indicadores'));
        $resposta->assertSee(route('publicacoes.show', $naoTratada))->assertDontSee(route('publicacoes.show', $tratada));

        $this->actingAs($this->advogado)->get(route('publicacoes.index', ['situacao' => 'todas', 'tipo' => 'Despacho']))
            ->assertSee(route('publicacoes.show', $tratada))->assertDontSee(route('publicacoes.show', $naoTratada))
            ->assertSee('Tipo: Despacho');

        $this->actingAs($this->advogado)->get(route('publicacoes.index', ['situacao' => 'todas', 'q' => 'perito']))
            ->assertSee(route('publicacoes.show', $tratada))->assertDontSee(route('publicacoes.show', $naoTratada));

        $csv = $this->actingAs($this->advogado)->get(route('publicacoes.index', ['situacao' => 'todas', 'formato' => 'csv']));
        $csv->assertOk()->assertDownload();
        $this->assertStringContainsString('Vista ao perito.', $csv->streamedContent());
    }

    public function test_publicacao_de_processo_restrito_aparece_e_trata_quem_recebe_a_oab(): void
    {
        $privado = app(FluxoJuridico::class)->abrirProcesso(
            Contato::factory()->create(),
            ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => Area::factory()->create()->id, 'nivel_acesso' => NivelAcesso::Privado],
            [$this->administrador->id => ['papel' => null]],
        );
        $publicacao = $this->publicacao(['processo_id' => $privado->id, 'conteudo' => 'Conteúdo do processo restrito.']);
        $estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);

        // Aparece na lista e na ficha para todos (D54); o processo continua fechado.
        $this->actingAs($estagiario)->get(route('publicacoes.index'))->assertSee(route('publicacoes.show', $publicacao));
        $this->actingAs($estagiario)->get(route('publicacoes.show', $publicacao))
            ->assertOk()->assertSee('Processo de acesso restrito')->assertDontSee(route('processos.show', $privado))->assertDontSee('Marcar como tratada');
        $this->actingAs($estagiario)->post(route('publicacoes.tratar', $publicacao), ['sem_acao' => 1])->assertForbidden();

        // Quem recebe a OAB da publicação trata.
        $oab = OabMonitorada::create(['tipo' => TipoOabMonitorada::Advogado, 'nome' => 'Dra. Ana Lima', 'oab_numero' => '123456', 'oab_uf' => 'RJ']);
        $oab->destinatarios()->attach($estagiario->id);
        $publicacao->oabs()->attach($oab->id);

        $this->actingAs($estagiario)->get(route('publicacoes.index', ['oab' => 'minhas']))->assertSee(route('publicacoes.show', $publicacao));
        $this->actingAs($estagiario)->post(route('publicacoes.tratar', $publicacao), ['sem_acao' => 1])->assertRedirect(route('publicacoes.index'));
        $this->assertSame(SituacaoPublicacao::Tratada, $publicacao->fresh()->situacao);
    }
}
