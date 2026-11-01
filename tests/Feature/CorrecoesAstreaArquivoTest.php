<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CorrecoesAstreaArquivoTest extends TestCase
{
    use RefreshDatabase;

    public function test_aceita_plano_com_marca_bom_do_powershell(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $arquivo = UploadedFile::fake()->createWithContent('plano.json', "\xEF\xBB\xBF".json_encode([['entidade' => 'processo', 'id' => 1, 'codigo_astrea' => '1', 'manual' => false, 'mudancas' => ['codigo_pasta' => 'N001']]]));

        $this->actingAs($admin)->post(route('configuracoes.correcoes-astrea.analisar'), ['arquivo' => $arquivo])
            ->assertRedirect(route('configuracoes.correcoes-astrea.index'))
            ->assertSessionDoesntHaveErrors();
    }

    public function test_recusa_arquivo_que_nao_e_lista(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $arquivo = UploadedFile::fake()->createWithContent('plano.json', '{"outro": 1}');

        $this->actingAs($admin)->post(route('configuracoes.correcoes-astrea.analisar'), ['arquivo' => $arquivo])
            ->assertSessionHasErrors('arquivo');
    }
}
