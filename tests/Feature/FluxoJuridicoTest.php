<?php

namespace Tests\Feature;

use App\Enums\EventoCaso;
use App\Enums\LadoAdvogado;
use App\Enums\NivelAcesso;
use App\Enums\PerfilContato;
use App\Enums\SituacaoCaso;
use App\Enums\TipoProcesso;
use App\Exceptions\NumeroCnjInvalidoException;
use App\Models\AdvogadoVinculado;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Services\FluxoJuridico;
use Database\Factories\ProcessoFactory;
use Database\Seeders\AreasSeeder;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class FluxoJuridicoTest extends TestCase
{
    use RefreshDatabase;

    private FluxoJuridico $fluxo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([QualificacoesSeeder::class, AreasSeeder::class]);
        $this->fluxo = app(FluxoJuridico::class);
    }

    private function area(): Area
    {
        return Area::query()->where('nome', 'Trabalhista')->sole();
    }

    public function test_caminho_1_atendimento_vira_caso_e_depois_processo(): void
    {
        $maria = Contato::factory()->create(['nome' => 'Maria Souza']);
        $marido = Contato::factory()->create();
        $advogado = User::factory()->create();

        $atendimento = Atendimento::factory()->create([
            'descricao' => 'Demitida sem receber as verbas rescisórias.',
            'area_id' => $this->area()->id,
        ]);
        $atendimento->contatos()->attach([$maria->id => ['principal' => true], $marido->id => ['principal' => false]]);
        $atendimento->responsaveis()->attach($advogado->id);

        $caso = $this->fluxo->abrirCasoDoAtendimento($atendimento);

        $this->assertTrue($caso->atendimento->is($atendimento));
        $this->assertSame('Demitida sem receber as verbas rescisórias.', $caso->descricao);
        $this->assertTrue($caso->clientes()->get()->contains($maria));
        $this->assertFalse($caso->contatos()->get()->contains($marido));
        $this->assertSame(PerfilContato::Cliente, $maria->fresh()->perfil);
        $this->assertSame(PerfilContato::Contato, $marido->fresh()->perfil);
        $this->assertTrue($caso->responsaveis()->get()->contains($advogado));

        $this->actingAs($advogado);
        $processo = $this->fluxo->converterEmProcesso($caso, ['numero_cnj' => ProcessoFactory::numeroCnjValido(), 'tribunal' => 'TRT1']);

        $caso->refresh();
        $this->assertSame(SituacaoCaso::Aberto, $caso->situacao);
        $this->assertTrue($caso->processo->is($processo));
        $this->assertNotNull($caso->convertido_em);
        $this->assertTrue($caso->convertidoPor->is($advogado));

        $historico = $caso->historico()->get();
        $this->assertSame([EventoCaso::Aberto, EventoCaso::ConvertidoEmProcesso], $historico->pluck('tipo')->all());
        $this->assertTrue($historico->last()->usuario->is($advogado));
        $this->assertNotNull($historico->last()->ocorrido_em);
        $this->assertStringContainsString($processo->numeroCnjFormatado(), $historico->last()->descricao);
        $this->assertSame('Demitida sem receber as verbas rescisórias.', $processo->objeto);
        $this->assertSame($this->area()->id, $processo->area_id);
        $this->assertTrue($processo->clientes()->get()->contains($maria));
        $this->assertTrue($processo->responsaveis()->get()->contains($advogado));
        $this->assertTrue($processo->caso->is($caso));
    }

    public function test_caminho_1_atendimento_vira_caso_que_continua_caso(): void
    {
        $contato = Contato::factory()->create();
        $atendimento = Atendimento::factory()->create();
        $atendimento->contatos()->attach($contato->id, ['principal' => true]);

        $caso = $this->fluxo->abrirCasoDoAtendimento($atendimento, 'Notificação extrajudicial ao locador.');
        $caso->update(['situacao' => SituacaoCaso::Concluido]);

        $this->assertFalse($caso->fresh()->foiConvertido());
        $this->assertSame(SituacaoCaso::Concluido, $caso->fresh()->situacao);
    }

    public function test_caminho_2_caso_direto_de_cliente_ja_cadastrado(): void
    {
        $cliente = Contato::factory()->cliente()->create();

        $caso = $this->fluxo->abrirCaso($cliente, 'Revisão de contrato de aluguel.', ['nivel_acesso' => NivelAcesso::Privado]);

        $this->assertNull($caso->atendimento_id);
        $this->assertTrue($caso->clientes()->get()->contains($cliente));

        $processo = $this->fluxo->converterEmProcesso($caso->fresh(), ['numero_cnj' => ProcessoFactory::numeroCnjValido(), 'area_id' => $this->area()->id]);

        $this->assertSame(NivelAcesso::Privado, $processo->nivel_acesso);
    }

    public function test_caminho_3_processo_direto(): void
    {
        $cliente = Contato::factory()->create();
        $numero = ProcessoFactory::numeroCnjValido();

        $processo = $this->fluxo->abrirProcesso($cliente, [
            'numero_cnj' => substr($numero, 0, 7).'-'.substr($numero, 7, 2).'.'.substr($numero, 9, 4).'.'.substr($numero, 13, 1).'.'.substr($numero, 14, 2).'.'.substr($numero, 16, 4),
            'area_id' => $this->area()->id,
        ]);

        $this->assertSame($numero, $processo->numero_cnj);
        $this->assertSame(TipoProcesso::Judicial, $processo->tipo);
        $this->assertNull($processo->caso);
        $this->assertNull($processo->regra_rateio_id);
        $this->assertSame(PerfilContato::Cliente, $cliente->fresh()->perfil);
    }

    public function test_caso_so_vira_processo_uma_vez(): void
    {
        $caso = $this->fluxo->abrirCaso(Contato::factory()->create(), 'Descrição.', ['area_id' => $this->area()->id]);
        $this->fluxo->converterEmProcesso($caso, ['numero_cnj' => ProcessoFactory::numeroCnjValido()]);

        $this->expectException(LogicException::class);

        $this->fluxo->converterEmProcesso($caso->fresh(), ['numero_cnj' => ProcessoFactory::numeroCnjValido()]);
    }

    public function test_atendimento_sem_contato_nao_abre_caso(): void
    {
        $this->expectException(LogicException::class);

        $this->fluxo->abrirCasoDoAtendimento(Atendimento::factory()->create());
    }

    public function test_processo_judicial_exige_cnj_valido(): void
    {
        $this->expectException(NumeroCnjInvalidoException::class);

        Processo::factory()->create(['numero_cnj' => '0001234-04.2026.8.26.0100']);
    }

    public function test_processo_judicial_sem_cnj_e_recusado(): void
    {
        $this->expectException(NumeroCnjInvalidoException::class);

        Processo::factory()->create(['numero_cnj' => null]);
    }

    public function test_processo_extrajudicial_nao_tem_cnj(): void
    {
        $processo = Processo::factory()->extrajudicial()->create();

        $this->assertNull($processo->numero_cnj);
        $this->assertSame(TipoProcesso::Extrajudicial, $processo->tipo);
    }

    public function test_numero_cnj_e_unico(): void
    {
        $numero = ProcessoFactory::numeroCnjValido();
        Processo::factory()->create(['numero_cnj' => $numero]);

        $this->expectException(QueryException::class);

        Processo::factory()->create(['numero_cnj' => $numero]);
    }

    public function test_contato_pode_ser_cliente_num_processo_e_parte_contraria_em_outro(): void
    {
        $contato = Contato::factory()->create();
        $parteContraria = Qualificacao::query()->where('nome', 'Parte contrária')->sole();

        $primeiro = Processo::factory()->create();
        $primeiro->vincularContato($contato, $parteContraria);

        $this->assertSame(PerfilContato::Contato, $contato->fresh()->perfil);

        $this->fluxo->abrirProcesso($contato, ['numero_cnj' => ProcessoFactory::numeroCnjValido(), 'area_id' => $this->area()->id]);

        $this->assertSame(PerfilContato::Cliente, $contato->fresh()->perfil);
        $this->assertFalse($primeiro->clientes()->get()->contains($contato));
    }

    public function test_advogado_vinculado_e_do_escritorio_ou_externo_nunca_os_dois(): void
    {
        $processo = Processo::factory()->create();

        AdvogadoVinculado::create(['processo_id' => $processo->id, 'usuario_id' => User::factory()->create()->id, 'lado' => LadoAdvogado::Nosso]);
        AdvogadoVinculado::create(['processo_id' => $processo->id, 'nome_externo' => 'Fulano', 'oab_numero' => '12345', 'oab_uf' => 'RJ', 'lado' => LadoAdvogado::Contrario]);

        $this->assertSame(2, $processo->advogados()->count());

        $this->expectException(InvalidArgumentException::class);

        AdvogadoVinculado::create([
            'processo_id' => $processo->id,
            'usuario_id' => User::factory()->create()->id,
            'nome_externo' => 'Fulano',
            'lado' => LadoAdvogado::Nosso,
        ]);
    }

    public function test_caso_e_processo_recebem_codigo_publico_e_exclusao_logica(): void
    {
        $caso = Caso::factory()->create();
        $processo = Processo::factory()->create();

        $this->assertNotNull($caso->codigo_publico);
        $this->assertNotNull($processo->codigo_publico);

        $processo->excluir('Cadastrado por engano');
        $this->assertSoftDeleted($processo);
    }
}
