<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Services\ConsultaProcessual;
use App\Support\AliasDataJud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class FiltroTribunalLoteCnjTest extends TestCase
{
    use RefreshDatabase;

    public function test_alias_reconhece_o_tribunal_do_cnj(): void
    {
        $this->assertTrue(AliasDataJud::pertenceAoTribunal('0805514-80.2023.8.19.0068', 'TJRJ'));
        $this->assertFalse(AliasDataJud::pertenceAoTribunal('0805514-80.2023.8.19.0068', 'TJGO'));
        $this->assertTrue(AliasDataJud::pertenceAoTribunal('0001234-56.2023.5.10.0001', 'TRT10'));
        $this->assertFalse(AliasDataJud::pertenceAoTribunal('0001234-56.2023.5.10.0001', 'TRT01'));
        $this->assertTrue(AliasDataJud::pertenceAoTribunal('0001234-56.2023.4.01.0001', 'TRF01'));
    }

    public function test_lote_com_filtro_nao_consulta_cnj_de_outro_tribunal(): void
    {
        Http::fake();
        $loteId = (string) Str::uuid();
        Cache::put(ConsultarLoteCnj::chave($loteId), ['concluido' => false, 'itens' => []]);

        (new ConsultarLoteCnj($loteId, ['08055148020238190068'], 'TJGO'))->handle(app(ConsultaProcessual::class));

        $estado = Cache::get(ConsultarLoteCnj::chave($loteId));
        $this->assertSame('fora_do_filtro', $estado['itens']['08055148020238190068']['status']);
        Http::assertNothingSent();
    }
}
