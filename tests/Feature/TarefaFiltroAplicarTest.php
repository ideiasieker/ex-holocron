<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaFiltroAplicarTest extends TestCase
{
    use RefreshDatabase;

    public function test_filtros_tem_botao_aplicar_e_nao_enviam_sozinhos(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $html = $this->actingAs($usuario)->get(route('inicio'))->assertOk()->getContent();

        $this->assertStringContainsString('>Aplicar</button>', $html);
        $this->assertStringNotContainsString('form.submit()', $html);
    }
}
