<?php

namespace Tests\Feature;

use App\Models\Contato;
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

class DeclaracaoAvulsaTest extends TestCase
{
    use RefreshDatabase;

    private function modelo(string $tipo): ModeloDocumento
    {
        return ModeloDocumento::query()->create([
            'nome' => 'Modelo '.$tipo, 'tipo' => $tipo, 'item_onedrive_id' => 'MODELO1', 'nome_arquivo' => 'modelo.docx',
            'ativo' => true, 'criado_por' => User::factory()->administrador()->create()->id,
        ]);
    }

    public function test_declaracao_de_residencia_vai_para_documentos_do_cliente_sem_contrato(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create(['codigo_pasta' => 'N181', 'nome' => 'Maria Teste']);
        $modelo = $this->modelo('residencia');

        $this->mock(PastasOneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('pastaDe')->andReturn(new PastaOneDrive(['item_id' => 'PASTA_DOCUMENTOS']));
        });
        $this->mock(PreenchimentoDocumento::class, function (MockInterface $mock): void {
            $mock->shouldReceive('preencher')->once()->andReturn('DOCX');
        });
        $this->mock(OneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('baixar')->andReturn('MODELO');
            $mock->shouldReceive('filhoPorNome')->andReturn(null);
            $mock->shouldReceive('enviarArquivo')->twice()->withArgs(fn (string $pasta): bool => $pasta === 'PASTA_DOCUMENTOS')
                ->andReturn(['id' => 'ITEM', 'webUrl' => 'https://x.test']);
            $mock->shouldReceive('pdfDe')->andReturn('PDF');
        });

        $this->actingAs($usuario)->post(route('contatos.declaracoes.gerar', [$cliente, $modelo]))->assertRedirect();

        $documento = DocumentoGerado::query()->firstOrFail();
        $this->assertNull($documento->contrato_id);
        $this->assertSame($cliente->id, $documento->contato_id);
        $this->assertStringStartsWith('Declaração de Residência - N181 - ', $documento->nome);
    }

    public function test_modelo_que_nao_e_declaracao_e_recusado(): void
    {
        $usuario = User::factory()->administrador()->semDoisFatores()->create();
        $cliente = Contato::factory()->create();

        $this->actingAs($usuario)->post(route('contatos.declaracoes.gerar', [$cliente, $this->modelo('contrato')]))
            ->assertSessionHasErrors('modelo');
    }
}
