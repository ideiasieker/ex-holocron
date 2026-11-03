<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\ConexaoOneDrive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocumentoModelosItensTest extends TestCase
{
    use RefreshDatabase;

    private function conectado(): void
    {
        ConexaoOneDrive::create([
            'conta_email' => 'escritorio@exemplo.test', 'drive_id' => 'DRIVE', 'raiz_item_id' => 'RAIZ', 'raiz_caminho' => 'DJURIC ADVOCACIA',
            'access_token' => 'token', 'refresh_token' => 'renovar', 'expira_em' => now()->addHour(), 'modelos_item_id' => 'MOD',
        ]);

        Http::fake(function (Request $requisicao) {
            $url = $requisicao->url();

            if (str_contains($url, '/items/MOD/children')) {
                return Http::response(['value' => [
                    ['id' => 'AR1', 'name' => 'Contrato.docx', 'file' => [], 'size' => 2048, 'lastModifiedDateTime' => '2026-10-02T10:00:00Z'],
                    ['id' => 'PA1', 'name' => 'Procuracoes', 'folder' => ['childCount' => 2], 'lastModifiedDateTime' => '2026-10-01T10:00:00Z'],
                ]]);
            }

            if (str_contains($url, '/items/FORA')) {
                return Http::response(['id' => 'FORA', 'parentReference' => ['id' => 'OUTRA']]);
            }

            if (str_contains($url, '/items/OUTRA')) {
                return Http::response(['id' => 'OUTRA', 'parentReference' => ['id' => null]]);
            }

            return Http::response(['id' => 'MOD', 'parentReference' => ['id' => 'RAIZ']]);
        });
    }

    public function test_lista_a_pasta_de_modelos_com_pastas_primeiro(): void
    {
        $this->conectado();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $resposta = $this->actingAs($admin)->getJson(route('documentos.modelos.itens'))->assertOk();

        $this->assertSame(['Procuracoes', 'Contrato.docx'], array_column($resposta->json(), 'nome'));
        $this->assertNull($resposta->json()[0]['abrir']);
        $this->assertStringContainsString('/arquivos/abrir', $resposta->json()[1]['abrir']);
    }

    public function test_nao_administrador_nao_ve_os_modelos(): void
    {
        $this->conectado();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->getJson(route('documentos.modelos.itens'))->assertForbidden();
    }

    public function test_pasta_fora_dos_modelos_nao_abre(): void
    {
        $this->conectado();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->getJson(route('documentos.modelos.itens', ['pasta' => 'FORA']))->assertNotFound();
    }

    public function test_tela_de_modelos_carrega_o_explorador(): void
    {
        $this->conectado();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('documentos.modelos'))
            ->assertOk()
            ->assertSee('exploradorModelos(', false)
            ->assertDontSee('Abrir a pasta de modelos');
    }
}
