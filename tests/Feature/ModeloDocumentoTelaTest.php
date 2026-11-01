<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\ModeloDocumento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeloDocumentoTelaTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_ve_campos_disponiveis_e_alterna_modelo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $modelo = ModeloDocumento::query()->create([
            'nome' => 'Contrato padrão', 'tipo' => 'contrato', 'item_onedrive_id' => 'abc', 'nome_arquivo' => 'Contrato padrão.docx', 'ativo' => true,
        ]);

        $this->actingAs($admin)->get(route('configuracoes.modelos-documento.index'))
            ->assertOk()->assertSee('cliente.nome')->assertSee('Contrato padrão');

        $this->actingAs($admin)->post(route('configuracoes.modelos-documento.alternar', $modelo))->assertRedirect();
        $this->assertFalse($modelo->fresh()->ativo);
    }

    public function test_advogado_nao_acessa_modelos(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.modelos-documento.index'))->assertForbidden();
    }
}
