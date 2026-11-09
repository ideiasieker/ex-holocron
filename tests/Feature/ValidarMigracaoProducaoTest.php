<?php

namespace Tests\Feature;

use App\Models\Area;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidarMigracaoProducaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_validacao_roda_sem_alterar_e_acusa_area_sem_a_opcao(): void
    {
        Area::query()->create(['nome' => 'Novos', 'pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'ativo' => true, 'cria_pastas_documentos' => false]);
        $antes = Area::query()->pluck('cria_pastas_documentos', 'id')->all();

        $this->artisan('holocron:validar-producao')->expectsOutputToContain('FALTA pasta "n - novos" marcada')->assertFailed();

        $this->assertSame($antes, Area::query()->pluck('cria_pastas_documentos', 'id')->all(), 'A validação não altera dados.');
    }
}
