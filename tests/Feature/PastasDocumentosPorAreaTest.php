<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Models\Contato;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class PastasDocumentosPorAreaTest extends TestCase
{
    use RefreshDatabase;

    /** Mock do OneDrive: a pasta principal fica dentro de uma pasta de área com o nome dado. */
    private function oneDrive(string $nomeDaAreaNoOneDrive, int $criadas): void
    {
        $this->mock(OneDrive::class, function (MockInterface $mock) use ($nomeDaAreaNoOneDrive, $criadas): void {
            $mock->shouldReceive('dados')->with('PRINCIPAL')->andReturn(['id' => 'PRINCIPAL', 'parentReference' => ['id' => 'PAI']]);
            $mock->shouldReceive('dados')->with('PAI')->andReturn(['id' => 'PAI', 'name' => $nomeDaAreaNoOneDrive]);
            $mock->shouldReceive('filhoPorNome')->andReturn(null);
            $mock->shouldReceive('garantirPasta')->times($criadas)->andReturn(['id' => 'SUB', 'name' => 'Sub']);
            $mock->shouldReceive('conexao')->andReturn(new ConexaoOneDrive(['drive_id' => 'D1']));
        });
    }

    public function test_area_marcada_cria_as_quatro_pastas_do_cliente(): void
    {
        Area::query()->create(['nome' => 'Novos', 'pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'ativo' => true, 'cria_pastas_documentos' => true]);
        $this->oneDrive('N - NOVOS', 4);

        app(PastasOneDrive::class)->garantirSubpastasDoCliente(Contato::factory()->create(), ['id' => 'PRINCIPAL']);
    }

    public function test_area_sem_a_opcao_nao_cria_pastas_de_documentos(): void
    {
        Area::query()->create(['nome' => 'Outra', 'pasta_prefixo' => 'XX', 'pasta_nome' => 'XX - OUTRA', 'ativo' => true, 'cria_pastas_documentos' => false]);
        $this->oneDrive('XX - OUTRA', 0);

        app(PastasOneDrive::class)->garantirSubpastasDoCliente(Contato::factory()->create(), ['id' => 'PRINCIPAL']);
    }

    public function test_pasta_que_ja_existe_no_onedrive_e_vinculada_sem_criar_de_novo(): void
    {
        Area::query()->create(['nome' => 'Novos', 'pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'ativo' => true, 'cria_pastas_documentos' => true]);
        $this->mock(OneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('dados')->with('PRINCIPAL')->andReturn(['id' => 'PRINCIPAL', 'parentReference' => ['id' => 'PAI']]);
            $mock->shouldReceive('dados')->with('PAI')->andReturn(['id' => 'PAI', 'name' => 'N - NOVOS']);
            $mock->shouldReceive('filhoPorNome')->andReturn(['id' => 'JA_EXISTE', 'name' => 'Documentos']);
            $mock->shouldReceive('conexao')->andReturn(new ConexaoOneDrive(['drive_id' => 'D1']));
            $mock->shouldReceive('garantirPasta')->never();
        });

        app(PastasOneDrive::class)->garantirSubpastasDoCliente(Contato::factory()->create(), ['id' => 'PRINCIPAL']);
        $this->assertDatabaseHas('pastas_onedrive', ['item_id' => 'JA_EXISTE']);
    }
}
