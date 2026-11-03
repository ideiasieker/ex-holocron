<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoProcesso;
use App\Models\Area;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use App\Services\FluxoJuridico;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoListaTest extends TestCase
{
    use RefreshDatabase;

    private User $advogado;

    private Contato $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(QualificacoesSeeder::class);
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->cliente = Contato::factory()->create(['nome' => 'Cliente de Teste']);
    }

    private function processo(string $acao): Processo
    {
        return app(FluxoJuridico::class)->abrirProcesso($this->cliente, [
            'tipo' => TipoProcesso::Extrajudicial,
            'area_id' => Area::factory()->create(['nome' => $acao])->id,
            'tipo_acao' => $acao,
            'objeto' => 'Objeto de teste.',

        ], [$this->advogado->id => ['papel' => 'Responsável']]);
    }

    public function test_ordena_pelas_colunas_nas_duas_direcoes(): void
    {
        $this->processo('Cobrança');
        $this->processo('Alimentos');
        $this->processo('Indenização');

        $this->actingAs($this->advogado)->get(route('processos.index', ['ordem' => 'titulo', 'direcao' => 'asc']))
            ->assertSeeInOrder(['Alimentos', 'Cobrança', 'Indenização']);

        $this->actingAs($this->advogado)->get(route('processos.index', ['ordem' => 'titulo', 'direcao' => 'desc']))
            ->assertSeeInOrder(['Indenização', 'Cobrança', 'Alimentos']);
    }

    public function test_coluna_invalida_nao_quebra_a_lista(): void
    {
        $this->processo('Cobrança');

        $this->actingAs($this->advogado)->get(route('processos.index', ['ordem' => 'inexistente']))->assertSessionHasErrors('ordem');
    }

    public function test_exporta_csv_com_a_ordem_e_sem_paginacao(): void
    {
        foreach (range(1, 27) as $indice) {
            $this->processo("Ação {$indice}");
        }

        $resposta = $this->actingAs($this->advogado)->get(route('processos.index', ['formato' => 'csv', 'ordem' => 'acao', 'direcao' => 'asc']));

        $resposta->assertOk();
        $resposta->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $conteudo = $resposta->streamedContent();
        $this->assertStringContainsString('Cliente;', $conteudo);
        $this->assertStringContainsString('"Ação 1"', $conteudo);
        $this->assertSame(28, substr_count($conteudo, "\n"));
    }
}
