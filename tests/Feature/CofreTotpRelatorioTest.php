<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\CofreTotpConta;
use App\Models\LogAuditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CofreTotpRelatorioTest extends TestCase
{
    use RefreshDatabase;

    public function test_copia_do_codigo_fica_registrada_sem_o_codigo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $conta = CofreTotpConta::factory()->create();

        $this->actingAs($admin)->postJson(route('cofre-totp.copia', $conta))->assertOk();

        $registro = LogAuditoria::query()->where('acao', 'copiar_codigo_totp')->sole();
        $this->assertSame($conta->id, $registro->entidade_id);
        $this->assertStringNotContainsString($conta->segredo, json_encode($registro->getAttributes()));
    }

    public function test_relatorio_mostra_gerados_e_copiados_para_o_administrador(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $conta = CofreTotpConta::factory()->create(['titulo' => 'Conta Teste']);
        $this->actingAs($admin);
        $this->postJson(route('cofre-totp.copia', $conta))->assertOk();
        $this->postJson(route('cofre-totp.copia', $conta))->assertOk();

        $this->get(route('configuracoes.authenticator.relatorio'))
            ->assertOk()
            ->assertSee('Conta Teste')
            ->assertSee('Copiados');
    }

    public function test_relatorio_e_so_para_o_administrador(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.authenticator.relatorio'))->assertForbidden();
    }
}
