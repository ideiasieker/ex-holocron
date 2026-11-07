<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\CofreTotpConta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CofreTotpTest extends TestCase
{
    use RefreshDatabase;

    private const URI = 'otpauth://totp/Tribunal%20X:ana%40escritorio.com?secret=GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ&issuer=Tribunal%20X';

    public function test_administrador_cadastra_conta_por_uri_com_segredo_criptografado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.authenticator.contas.store'), ['titulo' => 'Tribunal X', 'uri' => self::URI])
            ->assertSessionHasNoErrors();

        $conta = CofreTotpConta::query()->sole();
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $conta->segredo);
        $this->assertSame('Tribunal X', $conta->emissor);
        $this->assertStringNotContainsString('GEZDGNBVGY3TQOJQ', (string) DB::table('cofre_totp_contas')->value('segredo'));
    }

    public function test_administrador_edita_conta_e_mantem_o_segredo_quando_o_campo_fica_em_branco(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $conta = CofreTotpConta::factory()->create(['criado_por' => $admin->id, 'segredo' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 'titulo' => 'Antigo']);

        $this->actingAs($admin)->post(route('configuracoes.authenticator.contas.atualizar', $conta), ['titulo' => 'Novo título', 'emissor' => 'Tribunal Y', 'segredo' => ''])
            ->assertSessionHasNoErrors();

        $conta->refresh();
        $this->assertSame('Novo título', $conta->titulo);
        $this->assertSame('Tribunal Y', $conta->emissor);
        $this->assertSame('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', $conta->segredo);
    }

    public function test_administrador_troca_o_segredo_por_um_novo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $conta = CofreTotpConta::factory()->create(['criado_por' => $admin->id, 'segredo' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ']);

        $this->actingAs($admin)->post(route('configuracoes.authenticator.contas.atualizar', $conta), ['titulo' => $conta->titulo, 'segredo' => 'JBSWY3DPEHPK3PXP'])
            ->assertSessionHasNoErrors();

        $this->assertSame('JBSWY3DPEHPK3PXP', $conta->refresh()->segredo);
    }

    public function test_segredo_invalido_e_recusado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.authenticator.contas.store'), ['titulo' => 'Teste', 'segredo' => 'ABC1'])
            ->assertSessionHasErrors('segredo');

        $this->assertDatabaseCount('cofre_totp_contas', 0);
    }

    public function test_advogado_nao_cadastra_nem_compartilha(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $conta = CofreTotpConta::factory()->create(['criado_por' => $admin->id]);

        $this->actingAs($advogado)->post(route('configuracoes.authenticator.contas.store'), ['titulo' => 'X', 'uri' => self::URI])->assertForbidden();
        $this->actingAs($advogado)->post(route('configuracoes.authenticator.contas.compartilhar', $conta), ['usuario_id' => $advogado->id])->assertForbidden();

        $this->assertDatabaseCount('cofre_totp_contas', 1);
        $this->assertDatabaseCount('cofre_totp_conta_usuario', 0);
    }

    public function test_compartilhado_gera_codigo_sem_expor_o_segredo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $conta = CofreTotpConta::factory()->create(['criado_por' => $admin->id, 'segredo' => 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ']);
        $conta->usuarios()->attach($ana->id, ['concedido_por' => $admin->id]);

        $resposta = $this->actingAs($ana)->postJson(route('cofre-totp.codigo', $conta))->assertOk();

        $this->assertMatchesRegularExpression('/^\d{3} \d{3}$/', $resposta->json('codigo'));
        $this->assertStringNotContainsString('GEZDGNBVGY3TQOJQ', $resposta->getContent());
        $this->assertLessThanOrEqual(30, $resposta->json('segundos_restantes'));
    }

    public function test_nao_compartilhado_nao_gera_codigo(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $conta = CofreTotpConta::factory()->create(['criado_por' => $admin->id]);

        $this->actingAs($outro)->postJson(route('cofre-totp.codigo', $conta))->assertForbidden();
    }

    public function test_administrador_compartilha_e_remove_acesso(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $conta = CofreTotpConta::factory()->create(['criado_por' => $admin->id]);

        $this->actingAs($admin)->post(route('configuracoes.authenticator.contas.compartilhar', $conta), ['usuario_id' => $ana->id])->assertSessionHasNoErrors();
        $this->assertTrue($conta->visivelPara($ana));

        $this->actingAs($admin)->post(route('configuracoes.authenticator.contas.descompartilhar', [$conta, $ana]))->assertSessionHasNoErrors();
        $this->assertFalse($conta->fresh()->visivelPara($ana));
    }

    public function test_administrador_ve_todas_as_contas_e_os_demais_so_as_suas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $contaDaAna = CofreTotpConta::factory()->create(['criado_por' => $admin->id]);
        $contaDaAna->usuarios()->attach($ana->id, ['concedido_por' => $admin->id]);
        $contaSemAcesso = CofreTotpConta::factory()->create(['criado_por' => $admin->id]);

        $this->assertSame(2, CofreTotpConta::query()->visivelPara($admin)->count());
        $this->assertSame([$contaDaAna->id], CofreTotpConta::query()->visivelPara($ana)->pluck('id')->all());
        $this->assertFalse($contaSemAcesso->visivelPara($ana));
    }

    public function test_tela_do_authenticator_abre_para_administrador(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->get(route('configuracoes.authenticator.index'))->assertOk()->assertSee('Authenticator');
    }
}
