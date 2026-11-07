<?php

namespace Tests\Feature;

use App\Models\ConsultaProcessualRegistro;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultaResultadoNaTelaTest extends TestCase
{
    use RefreshDatabase;

    public function test_resultado_do_lote_aparece_abaixo_do_formulario_na_propria_tela(): void
    {
        $ana = User::factory()->semDoisFatores()->create();
        $registro = ConsultaProcessualRegistro::query()->create([
            'user_id' => $ana->id,
            'tipos' => ['cnj'],
            'parametros' => [],
            'status' => 'concluida',
            'itens' => ['0000001-02.2026.8.19.0001' => [
                'numero_cnj' => '0000001-02.2026.8.19.0001',
                'numero_formatado' => '0000001-02.2026.8.19.0001',
                'status' => 'pronto',
                'resumo' => ['tribunal' => 'TJRJ', 'orgao_julgador' => 'Vara Cível', 'classe' => 'Ação', 'ultima_comunicacao' => null],
                'erro_capa' => null,
            ]],
            'concluida_em' => now(),
        ]);

        $this->actingAs($ana)->get(route('processos.consulta', ['lote' => $registro->codigo_publico]))
            ->assertOk()
            ->assertSee('Consulta concluída')
            ->assertSee('0000001-02.2026.8.19.0001')
            ->assertSee('Vara Cível');
    }
}
