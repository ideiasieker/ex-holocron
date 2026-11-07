<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Models\ConsultaProcessualRegistro;
use App\Services\ConsultaProcessual;
use App\Support\TribunaisLoteOab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConsultaOabTribunalTest extends TestCase
{
    use RefreshDatabase;

    private function oab(array $extra = []): array
    {
        return array_merge([
            'tipos' => ['oab'],
            'oab' => '32936',
            'uf' => 'GO',
            'inicio' => '2026-05-01',
            'fim' => '2026-11-07',
        ], $extra);
    }

    private function executarLote(ConsultaProcessualRegistro $registro): void
    {
        (new ConsultarLoteCnj($registro->id))->handle(app(ConsultaProcessual::class));
    }

    public function test_oab_com_tribunal_envia_o_filtro_sigla_tribunal(): void
    {
        Bus::fake();
        $this->entrarComDoisFatores();
        $this->post(route('processos.consulta.lote.store'), $this->oab(['tribunal' => 'tjgo']))->assertRedirect();

        Http::fake(['*' => Http::response(['count' => 0, 'items' => []])]);
        $this->executarLote(ConsultaProcessualRegistro::query()->sole());

        Http::assertSent(fn (Request $requisicao): bool => str_contains($requisicao->url(), 'siglaTribunal=TJGO')
            && str_contains($requisicao->url(), 'numeroOab=32936'));
    }

    public function test_oab_sem_tribunal_nao_envia_o_filtro(): void
    {
        Bus::fake();
        $this->entrarComDoisFatores();
        $this->post(route('processos.consulta.lote.store'), $this->oab())->assertRedirect();

        Http::fake(['*' => Http::response(['count' => 0, 'items' => []])]);
        $this->executarLote(ConsultaProcessualRegistro::query()->sole());

        Http::assertSent(fn (Request $requisicao): bool => ! str_contains($requisicao->url(), 'siglaTribunal'));
    }

    public function test_oab_grava_os_processos_encontrados_no_registro(): void
    {
        Bus::fake();
        $this->entrarComDoisFatores();
        $this->post(route('processos.consulta.lote.store'), $this->oab())->assertRedirect();

        Http::fake(['*' => Http::response(['count' => 1, 'items' => [[
            'numero_processo' => '08055148020238190068',
            'siglaTribunal' => 'TJRJ',
            'nomeOrgao' => 'Juizado',
            'nomeClasse' => 'Classe',
            'data_disponibilizacao' => '2026-09-18',
            'tipoComunicacao' => 'Intimação',
        ]]])]);
        $registro = ConsultaProcessualRegistro::query()->sole();
        $this->executarLote($registro);

        $registro->refresh();
        $this->assertSame('pronto', $registro->itens['__oab']['status']);
        $this->assertCount(1, $registro->itens['__oab']['processos']);
        $this->assertSame('08055148020238190068', $registro->itens['__oab']['processos'][0]['numero_cnj']);
    }

    public function test_tribunal_fora_da_lista_de_lote_e_recusado(): void
    {
        Bus::fake();
        $this->entrarComDoisFatores();

        $this->post(route('processos.consulta.lote.store'), $this->oab(['tribunal' => 'TRT11']))
            ->assertSessionHasErrors('tribunal');

        Bus::assertNotDispatched(ConsultarLoteCnj::class);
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
