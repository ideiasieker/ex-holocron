<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AstreaLigacoesDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_baixa_o_json(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $resposta = $this->actingAs($admin)->get(route('configuracoes.astrea-ligacoes.download'));

        $resposta->assertOk();
        $this->assertStringContainsString('astrea-ligacoes.json', (string) $resposta->headers->get('content-disposition'));
    }

    public function test_advogado_nao_baixa(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.astrea-ligacoes.download'))->assertForbidden();
    }
}
