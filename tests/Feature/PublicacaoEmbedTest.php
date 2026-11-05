<?php

namespace Tests\Feature;

use App\Models\Processo;
use App\Models\Publicacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicacaoEmbedTest extends TestCase
{
    use RefreshDatabase;

    public function test_voltar_a_lista_some_dentro_da_janela_e_fica_na_tela_cheia(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $publicacao = Publicacao::factory()->create(['processo_id' => Processo::factory()->create()->id]);

        $this->actingAs($admin)->get(route('publicacoes.show', [$publicacao, 'embed' => 1]))
            ->assertOk()
            ->assertDontSee('Voltar à lista');

        $this->actingAs($admin)->get(route('publicacoes.show', $publicacao))
            ->assertOk()
            ->assertSee('Voltar à lista');
    }
}
