<?php

namespace Tests\Feature;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Models\PermissaoPerfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeusPagamentosPermissaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_qualquer_usuario_ve_meus_pagamentos_sem_acesso_ao_financeiro(): void
    {
        $estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);

        $this->actingAs($estagiario)->get(route('financeiro.meus-pagamentos'))->assertOk();
        $this->actingAs($estagiario)->get(route('financeiro.honorarios'))->assertForbidden();
    }

    public function test_a_linha_de_permissao_pode_desligar_meus_pagamentos(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        PermissaoPerfil::query()->create([
            'perfil' => Perfil::Advogado->value,
            'modulo' => Modulo::MeusPagamentos->value,
            'acao' => AcaoPermissao::Acessar->value,
            'permitido' => false,
        ]);

        $this->actingAs($advogado)->get(route('financeiro.meus-pagamentos'))->assertForbidden();
    }
}
