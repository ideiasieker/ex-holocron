<?php

namespace Tests\Feature;

use App\Models\EscritorioDados;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TestemunhasTest extends TestCase
{
    use RefreshDatabase;

    public function test_assinatura_png_vai_para_o_disco_privado_e_marca_a_testemunha(): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.testemunhas.usuario', $ana), [
            'testemunha' => '1',
            'assinatura' => UploadedFile::fake()->image('assinatura.png', 300, 100),
        ])->assertRedirect();

        $ana->refresh();
        $this->assertTrue($ana->testemunha);
        $this->assertSame('assinaturas/'.$ana->codigo_publico.'.png', $ana->assinatura_caminho);
        Storage::disk('local')->assertExists($ana->assinatura_caminho);
    }

    public function test_recusa_assinatura_que_nao_e_png(): void
    {
        Storage::fake('local');
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.testemunhas.usuario', $ana), [
            'assinatura' => UploadedFile::fake()->image('assinatura.jpg'),
        ])->assertSessionHasErrors('assinatura');

        $this->assertNull($ana->fresh()->assinatura_caminho);
    }

    public function test_padrao_so_aceita_duas_testemunhas_marcadas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $t1 = User::factory()->semDoisFatores()->create(['testemunha' => true]);
        $t2 = User::factory()->semDoisFatores()->create(['testemunha' => true]);
        $naoTestemunha = User::factory()->semDoisFatores()->create(['testemunha' => false]);

        $this->actingAs($admin)->post(route('configuracoes.testemunhas.padrao'), ['testemunhas' => [$t1->id, $naoTestemunha->id]])
            ->assertSessionHasErrors('testemunhas.1');

        $this->actingAs($admin)->post(route('configuracoes.testemunhas.padrao'), ['testemunhas' => [$t1->id, $t2->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$t1->id, $t2->id], EscritorioDados::atual()->testemunhas_padrao);
    }
}
