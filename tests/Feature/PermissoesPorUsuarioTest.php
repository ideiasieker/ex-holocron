<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\PermissaoUsuario;
use App\Models\User;
use App\Services\Permissoes;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PermissoesPorUsuarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_item_do_menu_tem_chave_unica(): void
    {
        $chaves = [];

        foreach (Menu::blocosDePermissao() as $grupo) {
            foreach ($grupo['itens'] as $item) {
                $chaves[] = $item['chave'];
            }
        }

        $this->assertSame(count($chaves), count(array_unique($chaves)), 'Chaves de itens do menu repetidas.');
    }

    public function test_exceto_por_usuario_remove_item_do_menu_e_bloqueia_a_rota(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        PermissaoUsuario::query()->create(['usuario_id' => $advogado->id, 'chave' => 'menu.area-de-trabalho-agenda', 'acao' => 'acessar', 'permitido' => false]);
        app()->forgetInstance(Permissoes::class);

        $rotulos = collect(Menu::paraUsuario($advogado->fresh()))->pluck('itens')->flatten(1)->pluck('rotulo');
        $this->assertFalse($rotulos->contains('Agenda'));

        $this->actingAs($advogado->fresh())->get(route('agenda.index'))->assertForbidden();
    }

    public function test_liberar_por_usuario_da_acesso_a_modulo_fechado_para_o_perfil(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->assertTrue(Gate::forUser($advogado)->denies('financeiro.acessar'));

        PermissaoUsuario::query()->create(['usuario_id' => $advogado->id, 'chave' => 'financeiro', 'acao' => 'acessar', 'permitido' => true]);
        app()->forgetInstance(Permissoes::class);

        $this->assertTrue(Gate::forUser($advogado->fresh())->allows('financeiro.acessar'));
    }

    public function test_remover_por_usuario_tira_acao_que_o_perfil_tem(): void
    {
        $estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $this->assertTrue(Gate::forUser($estagiario)->allows('documentos.acessar'));

        PermissaoUsuario::query()->create(['usuario_id' => $estagiario->id, 'chave' => 'documentos', 'acao' => 'acessar', 'permitido' => false]);
        app()->forgetInstance(Permissoes::class);

        $this->assertTrue(Gate::forUser($estagiario->fresh())->denies('documentos.acessar'));
    }

    public function test_administrador_salva_excecao_do_usuario_e_volta_ao_padrao(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($admin)->post(route('configuracoes.permissoes.usuario.salvar', $ana), [
            'permitido' => [
                'financeiro' => ['acessar' => 'liberar'],
                'menu.area-de-trabalho-agenda' => ['acessar' => 'remover'],
            ],
        ])->assertRedirect();

        app()->forgetInstance(Permissoes::class);
        $this->assertTrue(PermissaoUsuario::query()->where(['usuario_id' => $ana->id, 'chave' => 'financeiro', 'acao' => 'acessar'])->value('permitido'));
        $this->assertFalse(PermissaoUsuario::query()->where(['usuario_id' => $ana->id, 'chave' => 'menu.area-de-trabalho-agenda', 'acao' => 'acessar'])->value('permitido'));

        $this->actingAs($admin)->post(route('configuracoes.permissoes.usuario.salvar', $ana), [
            'permitido' => ['financeiro' => ['acessar' => 'padrao']],
        ])->assertRedirect();

        $this->assertNull(PermissaoUsuario::query()->where(['usuario_id' => $ana->id, 'chave' => 'financeiro', 'acao' => 'acessar'])->value('permitido'));
    }

    public function test_excecoes_do_administrador_nao_sao_gravadas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $outroAdmin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.permissoes.usuario.salvar', $outroAdmin), [
            'permitido' => ['financeiro' => ['acessar' => 'remover']],
        ])->assertSessionHasErrors('usuario');

        $this->assertSame(0, PermissaoUsuario::query()->where('usuario_id', $outroAdmin->id)->count());
    }

    public function test_telas_de_permissoes_abrem_nas_tres_abas(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($admin)->get(route('configuracoes.permissoes', ['aba' => 'perfis']))->assertOk()->assertSee('Item do menu');
        $this->actingAs($admin)->get(route('configuracoes.permissoes', ['aba' => 'contas']))->assertOk()->assertSee($ana->name);
        $this->actingAs($admin)->get(route('configuracoes.permissoes', ['aba' => 'usuario', 'usuario' => $ana->id]))->assertOk()->assertSee('Liberar');
    }
}
