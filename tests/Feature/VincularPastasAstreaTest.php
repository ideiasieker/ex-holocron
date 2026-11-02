<?php

namespace Tests\Feature;

use App\Console\Commands\VincularPastasAstrea;
use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Services\PastasOneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VincularPastasAstreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_codigo_da_pasta_do_processo_e_a_raiz(): void
    {
        $this->assertSame('N090', VincularPastasAstrea::raizDoCodigo('N090.1'));
        $this->assertSame('N101', VincularPastasAstrea::raizDoCodigo('N101'));
    }

    public function test_liga_a_pasta_ao_cliente_de_mesmo_nome_e_mantem_a_pasta_do_processo(): void
    {
        $cliente = Contato::factory()->create(['nome' => 'Lucas Dias Rodrigues']);
        $processo = Processo::factory()->create(['codigo_pasta' => 'N100.2']);

        $this->mock(PastasOneDrive::class, function ($mock) use ($cliente): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'raiz-n100', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('clienteDoProcesso')->andReturn($cliente);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldReceive('associar')->once()->withArgs(fn ($alvo, $itemId, $atual): bool => $alvo->is($cliente) && $itemId === 'raiz-n100' && $atual === true);
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();

        $this->assertSame('N100.2', $processo->fresh()->codigo_pasta);
        $this->assertSame('N100', $cliente->fresh()->codigo_pasta);
    }

    public function test_empresa_com_o_mesmo_codigo_nao_recebe_a_pasta_do_cliente(): void
    {
        $empresa = Contato::factory()->pessoaJuridica()->create(['nome' => 'Intermedical Servicos Ltda']);
        Processo::factory()->create(['codigo_pasta' => 'N100']);

        $this->mock(PastasOneDrive::class, function ($mock) use ($empresa): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'raiz-n100', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('clienteDoProcesso')->andReturn($empresa);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_pasta_duplicada_nao_liga(): void
    {
        $cliente = Contato::factory()->create(['nome' => 'Cliente Duplicado']);
        Processo::factory()->create(['codigo_pasta' => 'N200']);

        $this->mock(PastasOneDrive::class, function ($mock) use ($cliente): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N200' => [['id' => 'a', 'nome' => 'N200 - CLIENTE DUPLICADO', 'onde' => ''], ['id' => 'b', 'nome' => 'N200 - OUTRO', 'onde' => '']]]);
            $mock->shouldReceive('clienteDoProcesso')->andReturn($cliente);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_cliente_que_ja_tem_pasta_nao_muda(): void
    {
        $cliente = Contato::factory()->create(['nome' => 'Lucas Dias Rodrigues']);
        Processo::factory()->create(['codigo_pasta' => 'N100']);
        PastaOneDrive::query()->create([
            'referencia_type' => $cliente->getMorphClass(), 'referencia_id' => $cliente->id,
            'tipo' => PastaOneDrive::PRINCIPAL, 'drive_id' => 'd', 'item_id' => 'x', 'nome' => 'N100 - X',
        ]);

        $this->mock(PastasOneDrive::class, function ($mock) use ($cliente): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'outra', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('clienteDoProcesso')->andReturn($cliente);
            $mock->shouldReceive('pastaDe')->andReturn(new PastaOneDrive);
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }
}
