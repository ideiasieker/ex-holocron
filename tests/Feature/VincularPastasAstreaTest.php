<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Services\PastasOneDrive;
use App\Services\VinculoPastasAstrea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VincularPastasAstreaTest extends TestCase
{
    use RefreshDatabase;

    private function processoComCliente(string $codigo, Contato $cliente): Processo
    {
        $processo = Processo::factory()->create(['codigo_pasta' => $codigo]);
        $qualificacao = Qualificacao::factory()->create(['representa_cliente' => true]);
        $processo->contatos()->attach($cliente->id, ['qualificacao_id' => $qualificacao->id, 'principal' => true]);

        return $processo;
    }

    public function test_codigo_da_pasta_do_processo_e_a_raiz(): void
    {
        $this->assertSame('N090', VinculoPastasAstrea::raizDoCodigo('N090.1'));
        $this->assertSame('N101', VinculoPastasAstrea::raizDoCodigo('N101'));
    }

    public function test_liga_a_pasta_ao_cliente_de_mesmo_nome_e_mantem_a_pasta_do_processo(): void
    {
        $cliente = Contato::factory()->create(['nome' => 'Lucas Dias Rodrigues']);
        $processo = $this->processoComCliente('N100.2', $cliente);

        $this->mock(PastasOneDrive::class, function ($mock) use ($cliente): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('vincularTodosPorCodigo')->andReturn(['contagem' => ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0], 'linhas' => []]);
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'raiz-n100', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldReceive('associar')->once()->withArgs(fn ($alvo, $itemId, $atual): bool => $alvo->is($cliente) && $itemId === 'raiz-n100' && $atual === true);
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();

        $this->assertSame('N100.2', $processo->fresh()->codigo_pasta);
        $this->assertSame('N100', $cliente->fresh()->codigo_pasta);
    }

    public function test_cliente_de_outro_nome_no_mesmo_processo_recebe_a_pasta_com_o_nome_certo(): void
    {
        $outro = Contato::factory()->create(['nome' => 'Contato de Teste']);
        $cliente = Contato::factory()->create(['nome' => 'Lucas Dias Rodrigues']);
        $processo = $this->processoComCliente('N100', $outro);
        $qualificacao = Qualificacao::factory()->create(['representa_cliente' => true]);
        $processo->contatos()->attach($cliente->id, ['qualificacao_id' => $qualificacao->id, 'principal' => true]);

        $this->mock(PastasOneDrive::class, function ($mock) use ($cliente): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('vincularTodosPorCodigo')->andReturn(['contagem' => ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0], 'linhas' => []]);
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'raiz-n100', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldReceive('associar')->once()->withArgs(fn ($alvo, $itemId): bool => $alvo->is($cliente) && $itemId === 'raiz-n100');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_empresa_com_o_mesmo_codigo_nao_recebe_a_pasta_do_cliente(): void
    {
        $empresa = Contato::factory()->pessoaJuridica()->create(['nome' => 'Intermedical Servicos Ltda']);
        $this->processoComCliente('N100', $empresa);

        $this->mock(PastasOneDrive::class, function ($mock): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('vincularTodosPorCodigo')->andReturn(['contagem' => ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0], 'linhas' => []]);
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'raiz-n100', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_pasta_duplicada_nao_liga(): void
    {
        $cliente = Contato::factory()->create(['nome' => 'Cliente Duplicado']);
        $this->processoComCliente('N200', $cliente);

        $this->mock(PastasOneDrive::class, function ($mock): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('vincularTodosPorCodigo')->andReturn(['contagem' => ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0], 'linhas' => []]);
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N200' => [['id' => 'a', 'nome' => 'N200 - CLIENTE DUPLICADO', 'onde' => ''], ['id' => 'b', 'nome' => 'N200 - OUTRO', 'onde' => '']]]);
            $mock->shouldReceive('pastaDe')->andReturnNull();
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_cliente_que_ja_tem_pasta_nao_muda(): void
    {
        $cliente = Contato::factory()->create(['nome' => 'Lucas Dias Rodrigues']);
        $this->processoComCliente('N100', $cliente);
        PastaOneDrive::query()->create([
            'referencia_type' => $cliente->getMorphClass(), 'referencia_id' => $cliente->id,
            'tipo' => PastaOneDrive::PRINCIPAL, 'drive_id' => 'd', 'item_id' => 'x', 'nome' => 'N100 - X',
        ]);

        $this->mock(PastasOneDrive::class, function ($mock): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('vincularTodosPorCodigo')->andReturn(['contagem' => ['ok' => 0, 'associar' => 0, 'sem_pasta' => 0, 'erro' => 0], 'linhas' => []]);
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'outra', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']]]);
            $mock->shouldReceive('pastaDe')->andReturn(new PastaOneDrive);
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }
}
