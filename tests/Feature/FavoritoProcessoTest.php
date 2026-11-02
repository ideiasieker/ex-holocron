<?php

namespace Tests\Feature;

use App\Models\Processo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoritoProcessoTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorita_e_desfavorita_so_para_o_proprio_usuario(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $outro = User::factory()->administrador()->semDoisFatores()->create();
        $processo = Processo::factory()->create();

        $this->actingAs($admin)->post(route('processos.favorito', $processo))->assertRedirect();
        $this->assertTrue($processo->favoritadoPor()->whereKey($admin->id)->exists());
        $this->assertFalse($processo->favoritadoPor()->whereKey($outro->id)->exists());

        $this->actingAs($admin)->post(route('processos.favorito', $processo))->assertRedirect();
        $this->assertFalse($processo->favoritadoPor()->whereKey($admin->id)->exists());
    }

    public function test_filtro_so_favoritos_mostra_apenas_os_meus(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $favorito = Processo::factory()->create();
        $naoFavorito = Processo::factory()->create();
        $favorito->favoritadoPor()->attach($admin->id);

        $this->actingAs($admin)->get(route('processos.index', ['favoritos' => 1]))
            ->assertOk()
            ->assertSee($favorito->codigo_pasta)
            ->assertDontSee($naoFavorito->codigo_pasta);
    }
}
