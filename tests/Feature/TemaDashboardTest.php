<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\PreferenciaVisual;
use App\Models\User;
use App\Support\TemaVisual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_tema_dashboard_aparece_na_aparencia_e_marca_a_pagina(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('configuracoes.aparencia'))->assertOk()->assertSee('Dashboard');

        $this->actingAs($usuario)->post(route('configuracoes.aparencia.tema', 'dashboard'))->assertRedirect();

        $this->assertSame('dashboard', TemaVisual::temaDoUsuario($usuario->fresh()));
        $this->actingAs($usuario)->get(route('inicio'))->assertOk()->assertSee('data-tema="dashboard"', false);
    }

    public function test_icone_tem_emoji_e_svg_para_o_tema_dashboard(): void
    {
        $html = view('components.icone', ['nome' => 'agenda'])->render();

        $this->assertStringContainsString('icone-emoji', $html);
        $this->assertStringContainsString('<svg', $html);
    }
}

class TemaPadraoEscritorioTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_define_o_padrao_e_quem_nao_tem_cores_proprias_herda(): void
    {
        $admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
        $semCores = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $comCores = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        PreferenciaVisual::query()->create(['user_id' => $comCores->id, 'cores' => TemaVisual::coresDoTema('verde-agua')]);

        $this->actingAs($admin)->post(route('configuracoes.aparencia.padrao', 'dashboard'))->assertRedirect();

        $this->assertSame('dashboard', TemaVisual::temaDoUsuario($semCores->fresh()));
        $this->assertSame('verde-agua', TemaVisual::temaDoUsuario($comCores->fresh()));
        $this->actingAs($semCores)->get(route('inicio'))->assertSee('data-tema="dashboard"', false);
    }

    public function test_quem_nao_e_administrador_nao_define_o_padrao(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->post(route('configuracoes.aparencia.padrao', 'dashboard'))->assertForbidden();
    }
}
