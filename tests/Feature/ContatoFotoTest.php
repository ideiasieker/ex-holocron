<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContatoFotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_envia_foto_e_grava_so_o_caminho_no_banco(): void
    {
        Storage::fake('local');
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $contato = Contato::factory()->create();

        $this->actingAs($advogado)->post(route('contatos.foto.store', $contato), [
            'foto' => UploadedFile::fake()->image('retrato.jpg', 300, 300),
        ])->assertRedirect();

        $contato->refresh();
        $this->assertNotNull($contato->foto_caminho);
        Storage::disk('local')->assertExists($contato->foto_caminho);
        $this->assertStringStartsWith('fotos-contatos/', $contato->foto_caminho);
    }

    public function test_recusa_foto_acima_de_2_mb(): void
    {
        Storage::fake('local');
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $contato = Contato::factory()->create();

        $this->actingAs($advogado)->post(route('contatos.foto.store', $contato), [
            'foto' => UploadedFile::fake()->image('grande.jpg')->size(2049),
        ])->assertSessionHasErrors('foto');

        $this->assertNull($contato->fresh()->foto_caminho);
    }

    public function test_recusa_arquivo_que_nao_e_imagem(): void
    {
        Storage::fake('local');
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $contato = Contato::factory()->create();

        $this->actingAs($advogado)->post(route('contatos.foto.store', $contato), [
            'foto' => UploadedFile::fake()->create('planilha.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('foto');
    }

    public function test_remove_a_foto_e_o_arquivo(): void
    {
        Storage::fake('local');
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $contato = Contato::factory()->create();
        $caminho = 'fotos-contatos/teste.jpg';
        Storage::disk('local')->put($caminho, 'conteudo');
        $contato->forceFill(['foto_caminho' => $caminho])->save();

        $this->actingAs($advogado)->delete(route('contatos.foto.destroy', $contato))->assertRedirect();

        Storage::disk('local')->assertMissing($caminho);
        $this->assertNull($contato->fresh()->foto_caminho);
    }
}
