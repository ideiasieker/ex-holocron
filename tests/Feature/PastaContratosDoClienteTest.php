<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Models\User;
use App\Services\GeracaoDocumento;
use App\Services\PastasOneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class PastaContratosDoClienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_as_subpastas_que_faltam_quando_a_pasta_de_contratos_nao_existe(): void
    {
        $cliente = Contato::factory()->create();
        $autor = User::factory()->administrador()->semDoisFatores()->create();
        $principal = new PastaOneDrive(['item_id' => 'PRINCIPAL1']);
        $contratos = new PastaOneDrive(['item_id' => 'CONTRATOS1']);

        $this->mock(PastasOneDrive::class, function (MockInterface $mock) use ($cliente, $principal, $contratos, $autor): void {
            $mock->shouldReceive('pastaDe')->with($cliente, PastaOneDrive::CONTRATOS)->twice()->andReturn(null, $contratos);
            $mock->shouldReceive('pastaDe')->with($cliente)->once()->andReturn($principal);
            $mock->shouldReceive('garantirSubpastasDoCliente')->with($cliente, ['id' => 'PRINCIPAL1'], $autor->id)->once();
        });

        $this->assertSame('CONTRATOS1', app(GeracaoDocumento::class)->pastaDeContratos($cliente, $autor));
    }
}
