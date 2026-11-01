<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\MensagemAnexo;
use App\Models\User;
use App\Services\OneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnexoMensagemInternaTest extends TestCase
{
    use RefreshDatabase;

    public function test_anexo_do_onedrive_vai_na_mensagem_e_o_destinatario_baixa(): void
    {
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $bruno = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $intruso = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);

        $this->mock(OneDrive::class, function ($mock) {
            $mock->shouldReceive('dados')->andReturn(['id' => 'ARQ1', 'name' => 'parecer.pdf', 'size' => 1200, 'parentReference' => ['id' => 'PASTA']]);
            $mock->shouldReceive('baixar')->andReturn('conteudo do parecer');
        });

        $this->actingAs($ana)->post(route('mensagens.store'), [
            'destinatarios' => [$bruno->id], 'assunto' => 'Parecer', 'corpo' => 'Segue o parecer.', 'anexos_onedrive' => ['ARQ1'],
        ])->assertRedirect();

        $anexo = MensagemAnexo::query()->sole();
        $this->assertSame('parecer.pdf', $anexo->nome);

        // Administrador vê a pasta e baixa.
        $this->actingAs($ana)->get(route('mensagens.anexo', $anexo))
            ->assertOk()
            ->assertHeader('content-disposition');

        // Destinatário sem acesso à pasta do arquivo não baixa.
        $this->actingAs($bruno)->get(route('mensagens.anexo', $anexo))->assertForbidden();

        $this->actingAs($intruso)->get(route('mensagens.anexo', $anexo))->assertNotFound();
    }
}
