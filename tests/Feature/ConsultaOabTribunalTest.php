<?php

namespace Tests\Feature;

use App\Support\TribunaisLoteOab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultaOabTribunalTest extends TestCase
{
    use RefreshDatabase;

    public function test_oab_com_tribunal_envia_o_filtro_sigla_tribunal(): void
    {
        Http::fake(['*' => Http::response(['count' => 0, 'items' => []])]);
        $this->entrarComDoisFatores();

        $this->get(route('processos.consulta', ['oab' => '32936', 'uf' => 'GO', 'tribunal' => 'tjgo']))->assertOk();

        Http::assertSent(fn (Request $requisicao): bool => str_contains($requisicao->url(), 'siglaTribunal=TJGO')
            && str_contains($requisicao->url(), 'numeroOab=32936'));
    }

    public function test_oab_sem_tribunal_nao_envia_o_filtro(): void
    {
        Http::fake(['*' => Http::response(['count' => 0, 'items' => []])]);
        $this->entrarComDoisFatores();

        $this->get(route('processos.consulta', ['oab' => '32936', 'uf' => 'GO']))->assertOk();

        Http::assertSent(fn (Request $requisicao): bool => ! str_contains($requisicao->url(), 'siglaTribunal'));
    }

    public function test_tribunal_fora_da_lista_de_lote_e_recusado(): void
    {
        Http::fake();
        $this->entrarComDoisFatores();

        $this->get(route('processos.consulta', ['oab' => '32936', 'uf' => 'GO', 'tribunal' => 'TRT11']))
            ->assertSessionHasErrors('tribunal');

        Http::assertNothingSent();
    }

    public function test_lista_de_lote_nao_tem_trt11_19_22_24(): void
    {
        foreach (['TRT11', 'TRT19', 'TRT22', 'TRT24'] as $sigla) {
            $this->assertFalse(TribunaisLoteOab::contem($sigla), $sigla);
        }

        $this->assertTrue(TribunaisLoteOab::contem('TJGO'));
        $this->assertSame(count(array_unique(TribunaisLoteOab::SIGLAS)), count(TribunaisLoteOab::SIGLAS));
    }
}
