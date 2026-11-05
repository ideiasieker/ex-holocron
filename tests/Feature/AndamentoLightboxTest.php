<?php

namespace Tests\Feature;

use App\Models\Andamento;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AndamentoLightboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_andamento_abre_o_texto_completo_no_lightbox_e_mostra_o_autor(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create(['name' => 'Ana Autora']);
        $processo = Processo::factory()->create();
        $andamento = Andamento::factory()->create(['processo_id' => $processo->id, 'descricao' => 'Texto completo do andamento manual', 'fonte' => 'manual', 'criado_por' => $admin->id]);

        $this->actingAs($admin)->get(route('processos.show', $processo))
            ->assertOk()
            ->assertSee('data-lightbox href="'.route('processos.andamentos.show', [$processo, $andamento]).'"', false);

        $this->actingAs($admin)->get(route('processos.andamentos.show', [$processo, $andamento]))
            ->assertOk()
            ->assertSee('Texto completo do andamento manual')
            ->assertSee('Ana Autora');
    }
}
