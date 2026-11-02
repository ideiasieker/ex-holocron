<?php

namespace Tests\Feature;

use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Services\ImportadorAstrea;
use App\Services\PastasOneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class VincularPastasAstreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_codigo_da_pasta_do_processo_e_a_raiz(): void
    {
        $importador = app(ImportadorAstrea::class);
        $metodo = new ReflectionMethod($importador, 'codigoDaPastaRaiz');

        $this->assertSame('N090', $metodo->invoke($importador, 'N090.1'));
        $this->assertSame('N101', $metodo->invoke($importador, 'N101'));
        $this->assertNull($metodo->invoke($importador, ''));
    }

    public function test_liga_so_quando_ha_uma_pasta_com_o_codigo(): void
    {
        $unico = Processo::factory()->create(['codigo_pasta' => 'N100']);
        Processo::factory()->create(['codigo_pasta' => 'N200']);
        Processo::factory()->create(['codigo_pasta' => 'N300']);

        $this->mock(PastasOneDrive::class, function ($mock) use ($unico): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn([
                'N100' => [['id' => 'item-n100', 'nome' => 'N100 - LUCAS DIAS RODRIGUES', 'onde' => '']],
                'N200' => [['id' => 'a', 'nome' => 'N200 - A', 'onde' => ''], ['id' => 'b', 'nome' => 'N200 - B', 'onde' => '']],
            ]);
            $mock->shouldReceive('associar')->once()->withArgs(fn ($processo, $itemId, $atual): bool => $processo->is($unico) && $itemId === 'item-n100' && $atual === true);
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_processo_com_sufixo_liga_na_pasta_raiz(): void
    {
        $processo = Processo::factory()->create(['codigo_pasta' => 'N700.3']);

        $this->mock(PastasOneDrive::class, function ($mock) use ($processo): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N700' => [['id' => 'raiz-n700', 'nome' => 'N700 - CLIENTE', 'onde' => '']]]);
            $mock->shouldReceive('associar')->once()->withArgs(fn ($alvo, $itemId, $atual): bool => $alvo->is($processo) && $itemId === 'raiz-n700' && $atual === true);
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }

    public function test_processo_que_ja_tem_pasta_principal_nao_muda(): void
    {
        $processo = Processo::factory()->create(['codigo_pasta' => 'N100']);
        PastaOneDrive::query()->create([
            'referencia_type' => $processo->getMorphClass(), 'referencia_id' => $processo->id,
            'tipo' => PastaOneDrive::PRINCIPAL, 'drive_id' => 'd', 'item_id' => 'x', 'nome' => 'N100 - X',
        ]);

        $this->mock(PastasOneDrive::class, function ($mock): void {
            $mock->shouldReceive('pronto')->andReturnTrue();
            $mock->shouldReceive('pastasComCodigo')->andReturn(['N100' => [['id' => 'outra', 'nome' => 'N100 - Y', 'onde' => '']]]);
            $mock->shouldNotReceive('associar');
        });

        $this->artisan('astrea:vincular-pastas')->assertSuccessful();
    }
}
