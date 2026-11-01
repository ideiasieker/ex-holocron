<?php

namespace Tests\Feature;

use App\Models\ImportacaoExterna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AstreaExportarLigacoesTest extends TestCase
{
    use RefreshDatabase;

    public function test_exporta_as_ligacoes_sem_alterar_o_banco(): void
    {
        ImportacaoExterna::query()->create([
            'origem' => 'astrea', 'entidade' => 'processo', 'codigo_externo' => '4505068537151488',
            'referencia_type' => 'App\\Models\\Processo', 'referencia_id' => 7, 'dados' => ['Pasta' => 'CR002'],
        ]);
        $arquivo = sys_get_temp_dir().'/teste-ligacoes-'.uniqid().'.json';

        $this->artisan('astrea:exportar-ligacoes', ['arquivo' => $arquivo])->assertSuccessful();

        $conteudo = json_decode(File::get($arquivo), true);
        $this->assertCount(1, $conteudo['importacoes']);
        $this->assertSame('4505068537151488', $conteudo['importacoes'][0]['codigo']);
        $this->assertSame(1, ImportacaoExterna::query()->count());

        File::delete($arquivo);
    }
}
