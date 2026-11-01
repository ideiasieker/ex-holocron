<?php

namespace Tests\Feature;

use App\Enums\MostrarEtiquetaEm;
use App\Models\Atendimento;
use App\Models\Caso;
use App\Models\Etiqueta;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtiquetasModulosTest extends TestCase
{
    use RefreshDatabase;

    public function test_caso_usa_a_lista_de_processos_e_atendimento_tem_lista_propria(): void
    {
        $this->assertSame(MostrarEtiquetaEm::Processo, MostrarEtiquetaEm::deRegistro(new Caso));
        $this->assertSame(MostrarEtiquetaEm::Atendimento, MostrarEtiquetaEm::deRegistro(new Atendimento));
    }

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
