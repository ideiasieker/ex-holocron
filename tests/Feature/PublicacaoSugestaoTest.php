<?php

namespace Tests\Feature;

use App\Models\Prazo;
use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicacaoSugestaoTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = User::factory()->semDoisFatores()->create();
    }

    public function test_exibe_sugestao_ao_abrir_publicacao(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => ['prazo' => 15],
            'data_publicacao' => now()->startOfDay(),
        ]);

        $this->actingAs($this->usuario)
            ->get(route('publicacoes.show', $publicacao))
            ->assertSuccessful()
            ->assertSee('Sugestão de Prazo');
    }

    public function test_api_retorna_json_sugestao_rapida(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => ['prazo' => 20],
            'data_publicacao' => now()->startOfDay(),
        ]);

        $this->actingAs($this->usuario)
            ->postJson(route('publicacoes.sugestao.rapido', $publicacao))
            ->assertSuccessful()
            ->assertJsonStructure(['data_inicio', 'dias', 'tipo_contagem', 'data_fim', 'motivo_calculo', 'confianca']);
    }

    public function test_api_retorna_json_sugestao_completa(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => ['prazo' => 10],
            'data_publicacao' => now()->startOfDay(),
        ]);

        $this->actingAs($this->usuario)
            ->postJson(route('publicacoes.sugestao.completo', $publicacao))
            ->assertSuccessful()
            ->assertJsonStructure([
                'data_inicio',
                'dias',
                'tipo_contagem',
                'data_fim',
                'motivo_calculo',
                'confianca',
                'detalhes_feriados',
            ]);
    }

    public function test_cria_prazo_a_partir_de_sugestao(): void
    {
        $processo = Processo::factory()->create();
        $publicacao = Publicacao::factory()->create([
            'processo_id' => $processo->id,
            'dados_estruturados' => ['prazo' => 15],
            'data_publicacao' => now()->startOfDay(),
        ]);

        $this->actingAs($this->usuario)
            ->post(route('publicacoes.sugestao.criar', $publicacao))
            ->assertRedirect();

        $this->assertDatabaseHas('prazos', [
            'publicacao_id' => $publicacao->id,
            'processo_id' => $processo->id,
            'dias' => 15,
        ]);
    }

    public function test_nao_mostra_sugestao_se_prazo_ja_existe(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => ['prazo' => 15],
        ]);
        Prazo::factory()->create(['publicacao_id' => $publicacao->id]);

        $this->actingAs($this->usuario)
            ->get(route('publicacoes.show', $publicacao))
            ->assertSuccessful()
            ->assertDontSee('Sugestão de Prazo');
    }

    public function test_retorna_erro_ao_sugerir_sem_prazo(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => null,
            'conteudo' => 'Sem informação de prazo',
        ]);

        $this->actingAs($this->usuario)
            ->postJson(route('publicacoes.sugestao.rapido', $publicacao))
            ->assertStatus(400)
            ->assertJson(['error' => 'Não foi possível sugerir o prazo']);
    }
}
