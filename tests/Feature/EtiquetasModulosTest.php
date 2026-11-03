<?php

namespace Tests\Feature;

use App\Models\Etiqueta;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtiquetasModulosTest extends TestCase
{
    use RefreshDatabase;

    public function test_publicacao_recebe_etiquetas_pela_ficha(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $publicacao = Publicacao::factory()->create();
        $etiqueta = Etiqueta::query()->create(['nome' => 'Urgente', 'cor' => '#A8A254', 'tipo' => 'geral', 'ativo' => true]);

        $this->actingAs($admin)
            ->post(route('publicacoes.etiquetas', $publicacao), ['etiquetas' => [$etiqueta->id]])
            ->assertRedirect();

        $this->assertTrue($publicacao->fresh()->etiquetas->contains($etiqueta));
    }
}
