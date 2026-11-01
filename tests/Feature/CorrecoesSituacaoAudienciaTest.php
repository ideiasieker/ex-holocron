<?php

namespace Tests\Feature;

use App\Enums\SituacaoAudiencia;
use App\Models\Audiencia;
use App\Services\CorrecoesAstrea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrecoesSituacaoAudienciaTest extends TestCase
{
    use RefreshDatabase;

    public function test_aplica_situacao_valida_e_recusa_valor_inexistente(): void
    {
        $audiencia = Audiencia::factory()->create(['situacao' => SituacaoAudiencia::Designada]);
        $servico = app(CorrecoesAstrea::class);

        $plano = [
            ['entidade' => 'audiencia', 'id' => $audiencia->id, 'codigo_astrea' => '1', 'manual' => false, 'mudancas' => ['situacao' => 'realizada']],
            ['entidade' => 'audiencia', 'id' => $audiencia->id, 'codigo_astrea' => '1', 'manual' => false, 'mudancas' => ['situacao' => 'inexistente']],
        ];

        $analise = $servico->analisar($plano);
        $this->assertSame('aplicavel', $analise[0]['status']);
        $this->assertSame('situação inválida', $analise[1]['status']);

        $resultado = $servico->aplicar($plano, []);
        $this->assertSame(1, $resultado['aplicados']);
        $this->assertSame(SituacaoAudiencia::Realizada, $audiencia->fresh()->situacao);
    }
}
