<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtendimentoListaBotoesTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
    }

    private function atendimentoComContato(array $extra = []): Atendimento
    {
        $atendimento = Atendimento::factory()->create($extra);
        $contato = Contato::factory()->create(['nome' => 'Maria Conceição']);
        $atendimento->contatos()->attach($contato->id, ['principal' => true]);
        $atendimento->responsaveis()->attach($this->administrador->id);

        return $atendimento;
    }

    public function test_tela_mostra_os_filtros_pedidos_e_os_botoes_e_nao_mostra_o_texto_removido(): void
    {
        $this->atendimentoComContato(['area_id' => Area::factory()->create()->id]);

        $this->actingAs($this->administrador)->get(route('atendimentos.index'))
            ->assertOk()
            ->assertDontSee('A proposta aceita abre o caso')
            ->assertSee('Novo atendimento')
            ->assertSee('Gerar contrato')
            ->assertSee('Gerar procuração')
            ->assertSee('Transformar em processo (Fazer)')
            ->assertSee('Responsável')
            ->assertSee('Resultado')
            ->assertDontSee('Modalidade')
            ->assertDontSee('Gravação');
    }

    public function test_transforma_atendimento_em_processo_na_etapa_fazer(): void
    {
        $area = Area::factory()->create();
        $atendimento = $this->atendimentoComContato(['area_id' => $area->id]);

        $this->actingAs($this->administrador)
            ->post(route('atendimentos.processo.store', $atendimento))
            ->assertSessionDoesntHaveErrors();

        $processo = Processo::query()->sole();

        $this->assertSame(EtapaProcesso::Fazer, $processo->etapa);
        $this->assertSame(TipoProcesso::Extrajudicial, $processo->tipo);
        $this->assertNull($processo->numero_cnj);
        $this->assertSame($area->id, $processo->area_id);
        $this->assertSame($atendimento->descricao, $processo->objeto);
        $this->assertDatabaseHas('processo_contato', ['processo_id' => $processo->id, 'principal' => true]);
        $this->assertDatabaseHas('processo_usuario', ['processo_id' => $processo->id, 'usuario_id' => $this->administrador->id]);
    }

    public function test_sem_area_nao_transforma_e_mostra_erro(): void
    {
        $atendimento = $this->atendimentoComContato(['area_id' => null]);

        $this->actingAs($this->administrador)
            ->post(route('atendimentos.processo.store', $atendimento))
            ->assertSessionHasErrors('atendimento');

        $this->assertDatabaseCount('processos', 0);
    }

    public function test_ordena_pela_coluna_escolhida_em_ordem_crescente_e_decrescente(): void
    {
        $this->atendimentoComContato(['descricao' => 'Bravo assunto']);
        $this->atendimentoComContato(['descricao' => 'Alfa assunto']);

        $this->actingAs($this->administrador)
            ->get(route('atendimentos.index', ['ordem' => 'assunto', 'direcao' => 'asc']))
            ->assertSeeInOrder(['Alfa assunto', 'Bravo assunto']);

        $this->actingAs($this->administrador)
            ->get(route('atendimentos.index', ['ordem' => 'assunto', 'direcao' => 'desc']))
            ->assertSeeInOrder(['Bravo assunto', 'Alfa assunto']);
    }
}
