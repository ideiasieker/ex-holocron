<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\ModeloDocumento;
use App\Models\PastaOneDrive;
use App\Models\User;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use App\Services\PreenchimentoDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class GeradorFluxoUnicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastro_com_modelo_gera_a_previa_no_proprio_contrato_e_guarda_o_dia_de_vencimento(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create(['codigo_pasta' => 'N181']);
        $modelo = ModeloDocumento::query()->create([
            'nome' => 'Contrato padrão', 'tipo' => 'contrato', 'item_onedrive_id' => 'MODELO1', 'nome_arquivo' => 'Contrato.docx',
            'ativo' => true, 'criado_por' => $admin->id,
        ]);

        $this->mock(PastasOneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('pastaDe')->andReturn(new PastaOneDrive(['item_id' => 'PASTA']));
        });
        $this->mock(PreenchimentoDocumento::class, function (MockInterface $mock): void {
            $mock->shouldReceive('preencher')->andReturn('DOCX');
        });
        $this->mock(OneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('baixar')->andReturn('MODELO');
            $mock->shouldReceive('filhoPorNome')->andReturn(null);
            $mock->shouldReceive('enviarArquivo')->twice()->andReturn(['id' => 'X1', 'webUrl' => 'https://web.test/previa']);
            $mock->shouldReceive('pdfDe')->andReturn('PDF');
        });

        $this->actingAs($admin)->post(route('contratos.store'), [
            'contato_id' => $cliente->id, 'tipo' => 'contrato', 'valor_inicial' => 1000, 'valor_parcela' => 500,
            'quantidade_parcelas' => 2, 'dia_vencimento' => 10, 'modelo_id' => $modelo->id,
        ])->assertRedirect();

        $contrato = Contrato::query()->sole();
        $this->assertSame(10, (int) $contrato->dia_vencimento);
        $this->assertSame('X1', $contrato->previa_docx_item_id);
        $this->assertStringStartsWith('PRÉVIA - Contrato de Prestação de Serviços Advocatícios - N181', (string) $contrato->previa_nome);
    }
}
