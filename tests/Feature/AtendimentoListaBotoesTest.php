<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Contato;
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

    public function test_tela_mostra_os_filtros_pedidos_e_nao_mostra_os_botoes_removidos(): void
    {
        $this->atendimentoComContato(['area_id' => Area::factory()->create()->id]);

        $this->actingAs($this->administrador)->get(route('atendimentos.index'))
            ->assertOk()
            ->assertDontSee('A proposta aceita abre o caso')
            ->assertSee('Novo atendimento')
            ->assertDontSee('Gerar contrato')
            ->assertDontSee('Gerar procuração')
            ->assertDontSee('Transformar em processo (Fazer)')
            ->assertSee('Responsável')
            ->assertSee('Resultado')
            ->assertDontSee('Modalidade')
            ->assertDontSee('Gravação');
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
