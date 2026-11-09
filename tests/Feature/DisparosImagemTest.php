<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisparosImagemTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_envia_logomarca_para_o_disco_publico(): void
    {
        Storage::fake('public');
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $resposta = $this->actingAs($admin)->post(route('configuracoes.disparos.imagens.enviar'), [
            'imagem' => UploadedFile::fake()->image('logo.png', 200, 80),
        ])->assertOk()->assertJsonStructure(['url']);

        $arquivos = Storage::disk('public')->allFiles('disparos/imagens');
        $this->assertCount(1, $arquivos);
        $this->assertStringEndsWith('.png', $arquivos[0]);
        $this->assertStringNotContainsString('logo', $arquivos[0]);
        $this->assertStringContainsString('disparos/imagens/', $resposta->json('url'));
    }

    public function test_rejeita_arquivo_que_nao_e_imagem(): void
    {
        Storage::fake('public');
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->withHeaders(['Accept' => 'application/json'])->post(route('configuracoes.disparos.imagens.enviar'), [
            'imagem' => UploadedFile::fake()->create('script.php', 10, 'application/x-php'),
        ])->assertUnprocessable();

        $this->assertSame([], Storage::disk('public')->allFiles('disparos/imagens'));
    }

    public function test_nao_administrador_nao_envia_imagem(): void
    {
        Storage::fake('public');
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->post(route('configuracoes.disparos.imagens.enviar'), [
            'imagem' => UploadedFile::fake()->image('logo.png'),
        ])->assertForbidden();
    }
}
