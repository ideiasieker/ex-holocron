<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\PastaOneDrive;
use App\Models\User;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery\MockInterface;
use Tests\TestCase;

class ContratoAssinadoUploadTest extends TestCase
{
    use RefreshDatabase;

    private function contrato(string $tipo = 'contrato'): Contrato
    {
        $cliente = Contato::factory()->create(['codigo_pasta' => 'N181']);

        return Contrato::query()->create([
            'contato_id' => $cliente->id, 'tipo' => $tipo, 'situacao' => 'gerado',
            'valor_inicial' => 1000, 'valor_parcela' => 500, 'quantidade_parcelas' => 2,
        ]);
    }

    private function mockarOneDrive(string $nomeEsperado): void
    {
        $this->mock(PastasOneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('pastaDe')->andReturn(new PastaOneDrive(['item_id' => 'PASTA_CONTRATOS']));
        });
        $this->mock(OneDrive::class, function (MockInterface $mock) use ($nomeEsperado): void {
            $mock->shouldReceive('enviarArquivo')->once()
                ->withArgs(fn (string $pasta, string $nome): bool => $pasta === 'PASTA_CONTRATOS' && $nome === $nomeEsperado)
                ->andReturn(['id' => 'ITEM_ASSINADO', 'name' => $nomeEsperado]);
        });
    }

    public function test_via_assinada_em_pdf_e_guardada_com_nome_assinado_e_registra_a_assinatura(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contrato = $this->contrato();
        $this->mockarOneDrive('Contrato de Prestação de Serviços Advocatícios - N181 - '.now()->format('d.m.Y').' - Assinado.pdf');

        $this->actingAs($admin)->post(route('contratos.assinado.enviar', $contrato), [
            'arquivo' => UploadedFile::fake()->create('assinado.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('contratos.index'));

        $contrato->refresh();
        $this->assertSame('ITEM_ASSINADO', $contrato->documento_assinado_item_id);
        $this->assertSame('assinado', $contrato->situacao);
    }

    public function test_procuracao_assinada_usa_o_sufixo_assinada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contrato = $this->contrato('procuracao');
        $this->mockarOneDrive('Procuração - N181 - '.now()->format('d.m.Y').' - Assinada.pdf');

        $this->actingAs($admin)->post(route('contratos.assinado.enviar', $contrato), [
            'arquivo' => UploadedFile::fake()->create('assinada.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $this->assertSame('ITEM_ASSINADO', $contrato->fresh()->documento_assinado_item_id);
    }

    public function test_recusa_arquivo_que_nao_e_pdf(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $contrato = $this->contrato();

        $this->actingAs($admin)->post(route('contratos.assinado.enviar', $contrato), [
            'arquivo' => UploadedFile::fake()->image('foto.png'),
        ])->assertSessionHasErrors('arquivo');

        $this->assertNull($contrato->fresh()->documento_assinado_item_id);
    }
}
