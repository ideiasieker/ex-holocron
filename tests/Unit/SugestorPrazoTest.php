<?php

namespace Tests\Unit;

use App\Models\Prazo;
use App\Models\Publicacao;
use App\Services\SugestorPrazo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SugestorPrazoTest extends TestCase
{
    use RefreshDatabase;

    private SugestorPrazo $sugestor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sugestor = app(SugestorPrazo::class);
    }

    public function test_extrai_prazo_de_json(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => ['prazo' => 15],
            'conteudo' => 'Algum conteúdo sem prazo',
            'data_publicacao' => now()->toDateString(),
        ]);

        $sugestao = $this->sugestor->analisarRapido($publicacao);

        $this->assertEquals(15, $sugestao->dias);
        $this->assertEquals(1.0, $sugestao->confianca);
    }

    public function test_extrai_prazo_de_regex(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => null,
            'conteudo' => 'O prazo é de 20 dias úteis para contestar',
            'data_publicacao' => now()->toDateString(),
        ]);

        $sugestao = $this->sugestor->analisarRapido($publicacao);

        $this->assertEquals(20, $sugestao->dias);
        $this->assertEquals(0.8, $sugestao->confianca);
    }

    public function test_retorna_erro_sem_prazo(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => null,
            'conteudo' => 'Conteúdo sem informação de prazo',
            'data_publicacao' => now()->toDateString(),
        ]);

        $this->expectException(\Exception::class);
        $this->sugestor->analisarRapido($publicacao);
    }

    public function test_confere_confianca_de_json(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => ['prazo' => 10],
            'data_publicacao' => now()->toDateString(),
        ]);

        $sugestao = $this->sugestor->analisarRapido($publicacao);

        $this->assertEquals(1.0, $sugestao->confianca);
    }

    public function test_confere_confianca_de_regex(): void
    {
        $publicacao = Publicacao::factory()->create([
            'dados_estruturados' => null,
            'conteudo' => 'Prazo de 5 dias corridos',
            'data_publicacao' => now()->toDateString(),
        ]);

        $sugestao = $this->sugestor->analisarRapido($publicacao);

        $this->assertEquals(0.8, $sugestao->confianca);
    }
}
