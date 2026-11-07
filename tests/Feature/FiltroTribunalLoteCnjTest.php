<?php

namespace Tests\Feature;

use App\Jobs\ConsultarLoteCnj;
use App\Models\ConsultaProcessualRegistro;
use App\Models\User;
use App\Services\ConsultaProcessual;
use App\Support\AliasDataJud;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
        $usuario = User::factory()->create();
        $registro = ConsultaProcessualRegistro::query()->create([
            'user_id' => $usuario->id,
            'tipos' => ['cnj'],
            'parametros' => ['tribunal' => 'TJGO'],
            'status' => 'pendente',
            'itens' => ['08055148020238190068' => ['numero_cnj' => '08055148020238190068', 'status' => 'na_fila']],
        ]);

        (new ConsultarLoteCnj($registro->id))->handle(app(ConsultaProcessual::class));

        $this->assertSame('fora_do_filtro', $registro->refresh()->itens['08055148020238190068']['status']);
        Http::assertNothingSent();
    }
}
