<?php

namespace Tests\Feature;

use App\Models\ModeloDocumento;
use App\Models\User;
use App\Services\OneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery\MockInterface;
use Tests\TestCase;

class ModeloDocumentoEdicaoTest extends TestCase
{
    use RefreshDatabase;

    private function modelo(): ModeloDocumento
    {
        return ModeloDocumento::query()->create([
            'nome' => 'Contrato padrão', 'tipo' => 'contrato', 'item_onedrive_id' => 'MODELO1', 'nome_arquivo' => 'Contrato padrão.docx',
            'ativo' => true, 'criado_por' => User::factory()->administrador()->create()->id,
        ]);
    }

    public function test_tela_do_modelo_mostra_as_tags_agrupadas_por_modulo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('configuracoes.modelos-documento.mostrar', $this->modelo()))
            ->assertOk()
            ->assertSee('Cliente')
            ->assertSee('contrato.palavra_seguranca')
            ->assertSee('advogado.oab');
    }

    public function test_baixa_o_docx_original_do_modelo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $modelo = $this->modelo();
        $this->mock(OneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('baixar')->with('MODELO1')->andReturn('CONTEUDO_ORIGINAL');
        });

        $this->actingAs($admin)->get(route('configuracoes.modelos-documento.baixar', $modelo))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="Contrato padrão.docx"');
    }

    public function test_sem_pasta_de_modelos_a_versao_nova_e_recusada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $modelo = $this->modelo();

        $this->actingAs($admin)->post(route('configuracoes.modelos-documento.substituir', $modelo), [
            'arquivo' => UploadedFile::fake()->create('nova.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasErrors('arquivo');

        $this->assertSame('MODELO1', $modelo->fresh()->item_onedrive_id);
    }
}
