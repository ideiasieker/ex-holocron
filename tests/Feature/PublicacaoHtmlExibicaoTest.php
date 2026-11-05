<?php

namespace Tests\Feature;

use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicacaoHtmlExibicaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_exibe_formatacao_e_nao_mostra_tags_nem_scripts(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $publicacao = Publicacao::factory()->create(['conteudo' => '<p><strong>Intimação</strong> do processo.</p><script>alert(1)</script>']);

        $this->actingAs($admin)->get(route('publicacoes.show', $publicacao))
            ->assertOk()
            ->assertSee('<strong>Intimação</strong>', false)
            ->assertDontSee('alert(1)', false);

        $this->actingAs($admin)->get(route('publicacoes.index'))
            ->assertOk()
            ->assertSee(route('publicacoes.show', $publicacao))
            ->assertDontSee('<strong>Intimação</strong>', false);
    }
}
