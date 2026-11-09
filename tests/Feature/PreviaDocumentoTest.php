<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\DocumentoGerado;
use App\Models\ModeloDocumento;
use App\Models\PastaOneDrive;
use App\Models\User;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use App\Services\PreenchimentoDocumento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class PreviaDocumentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_previa_grava_com_prefixo_e_confirmacao_renomeia_e_registra(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create(['codigo_pasta' => 'N181']);
        $contrato = Contrato::query()->create([
            'contato_id' => $cliente->id, 'tipo' => 'contrato', 'situacao' => 'gerado',
            'valor_inicial' => 1000, 'valor_parcela' => 500, 'quantidade_parcelas' => 2,
        ]);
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
            $mock->shouldReceive('enviarArquivo')->twice()->withArgs(fn (string $pasta, string $nome): bool => str_starts_with($nome, 'PRÉVIA - '))
                ->andReturnUsing(fn (string $pasta, string $nome): array => ['id' => str_ends_with($nome, '.pdf') ? 'PDF1' : 'DOCX1', 'webUrl' => 'https://web.test/'.$nome]);
            $mock->shouldReceive('pdfDe')->andReturn('PDF');
            $mock->shouldReceive('renomear')->twice()->withArgs(fn (string $id, string $nome): bool => ! str_starts_with($nome, 'PRÉVIA'))
                ->andReturnUsing(fn (string $id): array => ['id' => $id, 'webUrl' => 'https://web.test/final']);
        });

        $this->actingAs($admin)->post(route('contratos.previa', $contrato), ['modelo_id' => $modelo->id])->assertRedirect();
        $this->assertSame(0, DocumentoGerado::query()->count(), 'A prévia não registra documento gerado.');

        $this->actingAs($admin)->post(route('contratos.previa.confirmar', $contrato))->assertSessionHasNoErrors();

        $documento = DocumentoGerado::query()->firstOrFail();
        $this->assertSame('DOCX1', $documento->docx_item_id);
        $this->assertStringStartsWith('Contrato de Prestação de Serviços Advocatícios - N181 - ', $documento->nome);
    }

    public function test_confirmar_sem_previa_e_recusado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create();
        $contrato = Contrato::query()->create([
            'contato_id' => $cliente->id, 'tipo' => 'contrato', 'situacao' => 'gerado',
            'valor_inicial' => 1000, 'valor_parcela' => 500, 'quantidade_parcelas' => 2,
        ]);

        $this->actingAs($admin)->post(route('contratos.previa.confirmar', $contrato))->assertSessionHasErrors('modelo_id');
    }
}
