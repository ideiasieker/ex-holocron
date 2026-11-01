<?php

namespace Tests\Feature;

use App\Enums\TipoProcesso;
use App\Models\Processo;
use App\Services\CorrecoesAstrea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrecoesAstreaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Número CNJ com dígitos verificadores válidos (NNNNNNN-DD.AAAA.J.TR.OOOO).
     */
    private function cnj(string $sequencia): string
    {
        $base = $sequencia.'2026'.'8'.'19'.'0000';
        $resto = 0;

        foreach (str_split($base.'00') as $digito) {
            $resto = ($resto * 10 + (int) $digito) % 97;
        }

        return $sequencia.str_pad((string) (98 - $resto), 2, '0', STR_PAD_LEFT).'2026'.'8'.'19'.'0000';
    }

    public function test_aplica_cnj_judicial_e_numero_extrajudicial_no_campo_proprio(): void
    {
        $judicial = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);
        $extra = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);
        $numero = $this->cnj('0030206');

        $plano = [
            ['entidade' => 'processo', 'id' => $judicial->id, 'codigo_astrea' => '1', 'manual' => false, 'mudancas' => ['numero_cnj' => $numero]],
            ['entidade' => 'processo', 'id' => $extra->id, 'codigo_astrea' => '2', 'manual' => false, 'mudancas' => ['numero_externo' => '24.399/2017']],
        ];

        $resultado = app(CorrecoesAstrea::class)->aplicar($plano, []);

        $this->assertSame(2, $resultado['aplicados']);
        $this->assertSame($numero, $judicial->fresh()->numero_cnj);
        $this->assertSame('24.399/2017', $extra->fresh()->numero_externo);
        $this->assertNull($extra->fresh()->numero_cnj);
    }

    public function test_item_manual_so_aplica_quando_aprovado(): void
    {
        $processo = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);
        $numero = $this->cnj('0030207');
        $plano = [['entidade' => 'processo', 'id' => $processo->id, 'codigo_astrea' => '1', 'manual' => true, 'mudancas' => ['numero_cnj' => $numero]]];

        $semAprovacao = app(CorrecoesAstrea::class)->aplicar($plano, []);
        $this->assertSame(0, $semAprovacao['aplicados']);
        $this->assertNull($processo->fresh()->numero_cnj);

        $chave = 'processo:'.$processo->id.':numero_cnj';
        $comAprovacao = app(CorrecoesAstrea::class)->aplicar($plano, [$chave]);
        $this->assertSame(1, $comAprovacao['aplicados']);
        $this->assertSame($numero, $processo->fresh()->numero_cnj);
    }

    public function test_nao_grava_cnj_ja_usado_por_outro_processo_nem_cnj_invalido(): void
    {
        $numero = $this->cnj('0030208');
        Processo::factory()->create(['numero_cnj' => $numero]);
        $outro = Processo::factory()->create(['tipo' => TipoProcesso::Extrajudicial, 'numero_cnj' => null]);

        $plano = [
            ['entidade' => 'processo', 'id' => $outro->id, 'codigo_astrea' => '1', 'manual' => false, 'mudancas' => ['numero_cnj' => $numero]],
            ['entidade' => 'processo', 'id' => $outro->id, 'codigo_astrea' => '1', 'manual' => false, 'mudancas' => ['numero_cnj' => '12345678901234567890']],
        ];

        $servico = app(CorrecoesAstrea::class);
        $analise = $servico->analisar($plano);

        $this->assertSame('número CNJ já usado por outro processo', $analise[0]['status']);
        $this->assertSame('CNJ inválido (dígitos verificadores)', $analise[1]['status']);
        $this->assertSame(0, $servico->aplicar($plano, [])['aplicados']);
        $this->assertNull($outro->fresh()->numero_cnj);
    }
}
