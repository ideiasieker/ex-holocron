<?php

namespace Tests\Feature;

use App\Enums\TipoEtiqueta;
use App\Models\Etiqueta;
use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessoListaAjustesTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_nao_exibe_a_coluna_de_consulta_automatica(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        Processo::factory()->create();

        $this->actingAs($administrador)->get(route('processos.index'))
            ->assertOk()
            ->assertDontSee('Consulta automática')
            ->assertSee('Últ. mov.');
    }

    public function test_etiquetas_da_lista_sao_salvas_pela_rota_de_processo(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();
        $processo = Processo::factory()->create();
        $etiqueta = Etiqueta::query()->create(['nome' => 'Urgente', 'cor' => '#8A8444', 'tipo' => TipoEtiqueta::Geral, 'mostrar_em' => null, 'ativo' => true]);

        $this->actingAs($administrador)
            ->post(route('processos.etiquetas', $processo), ['etiquetas' => [$etiqueta->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$etiqueta->id], $processo->fresh()->etiquetas->pluck('id')->all());
    }
}
