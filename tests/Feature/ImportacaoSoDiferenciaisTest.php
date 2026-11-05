<?php

namespace Tests\Feature;

use App\Jobs\ImportarAstreaJob;
use App\Models\ImportacaoExterna;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportacaoSoDiferenciaisTest extends TestCase
{
    use RefreshDatabase;

    public function test_sem_base_o_backup_total_continua_obrigatorio(): void
    {
        Queue::fake();
        Storage::fake('local');
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.astrea.importar'), [
            'diferenciais' => [UploadedFile::fake()->create('BACKUP_DIFF_1.zip', 10, 'application/zip')],
        ])->assertSessionHasErrors('total');

        Queue::assertNotPushed(ImportarAstreaJob::class);
    }

    public function test_com_base_importada_envia_so_os_diferenciais(): void
    {
        Queue::fake();
        Storage::fake('local');
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        ImportacaoExterna::query()->create([
            'origem' => 'astrea', 'entidade' => 'contato', 'codigo_externo' => 'C1', 'referencia_type' => 'App\Models\Contato', 'referencia_id' => 1, 'dados' => [],
        ]);

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.astrea.importar'), [
            'diferenciais' => [UploadedFile::fake()->create('BACKUP_DIFF_1.zip', 10, 'application/zip')],
        ])->assertRedirect(route('configuracoes.importacao-astrea.index'))->assertSessionHasNoErrors();

        Queue::assertPushed(ImportarAstreaJob::class);
    }
}
