<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Equipe;
use App\Models\Feriado;
use App\Models\User;
use App\Models\WorkflowRegra;
use App\Notifications\RedefinicaoSenha;
use App\Services\Permissoes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ConfiguracoesSistemaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Administrador]);
    }

    public function test_cadastra_usuario_com_senha_e_ele_cadastra_o_2fa_na_primeira_entrada(): void
    {
        Notification::fake();
        $dados = ['name' => 'Ana Souza', 'email' => 'ana@exemplo.test', 'perfil' => 'advogado'];

        $this->actingAs($this->admin)->post(route('usuarios.store'), [...$dados, 'password' => 'fraca', 'password_confirmation' => 'fraca'])
            ->assertSessionHasErrors('password');
        $this->actingAs($this->admin)->post(route('usuarios.store'), [...$dados, 'password' => 'Segura@2026', 'password_confirmation' => 'Outra@2026'])
            ->assertSessionHasErrors('password');
        $this->assertFalse(User::query()->where('email', 'ana@exemplo.test')->exists());

        $this->actingAs($this->admin)->post(route('usuarios.store'), [...$dados, 'password' => 'Segura@2026', 'password_confirmation' => 'Segura@2026'])
            ->assertSessionHasNoErrors();
        $ana = User::query()->where('email', 'ana@exemplo.test')->firstOrFail();
        Notification::assertNothingSentTo($ana);

        auth()->logout();
        $this->post(route('login.store'), ['email' => 'ana@exemplo.test', 'password' => 'Segura@2026']);
        $this->assertAuthenticatedAs($ana);
        $this->get('/')->assertRedirect(route('dois-fatores.configurar'));
    }

    public function test_cadastra_e_edita_usuario_com_link_de_senha(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)->post(route('usuarios.store'), ['name' => 'Pedro Alves', 'email' => 'pedro@exemplo.test', 'perfil' => 'advogado', 'oab_numero' => '12345', 'oab_uf' => 'SP'])
            ->assertSessionHasNoErrors();
        $pedro = User::query()->where('email', 'pedro@exemplo.test')->firstOrFail();
        Notification::assertSentTo($pedro, RedefinicaoSenha::class);

        $this->actingAs($this->admin)->put(route('usuarios.update', $pedro), ['name' => 'Pedro Alves', 'email' => 'pedro@exemplo.test', 'perfil' => 'estagiario'])->assertSessionHasNoErrors();
        $this->assertFalse($pedro->fresh()->ativo);
        $this->assertSame(Perfil::Estagiario, $pedro->fresh()->perfil);

        // Não tira o próprio acesso.
        $this->actingAs($this->admin)->put(route('usuarios.update', $this->admin), ['name' => 'Admin', 'email' => $this->admin->email, 'perfil' => 'advogado', 'ativo' => '1'])->assertSessionHasErrors('perfil');
    }

    public function test_matriz_de_permissoes_salva_e_vale(): void
    {
        $estagiario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Estagiario]);
        $this->assertTrue(Gate::forUser($estagiario)->allows('documentos.acessar'));

        $this->actingAs($this->admin)->get(route('configuracoes.permissoes'))->assertOk()->assertSee('Estagiário');
        // O formulário envia o perfil e, para cada célula editável, 0 ou 1: aqui, documentos.acessar desligado para estagiário.
        $this->actingAs($this->admin)->post(route('configuracoes.permissoes.salvar'), [
            'perfil' => 'estagiario',
            'permitido' => ['documentos' => ['acessar' => '0']],
        ])->assertRedirect();

        app()->forgetInstance(Permissoes::class);
        $this->assertTrue(Gate::forUser($estagiario->fresh())->denies('documentos.acessar'));
        $this->actingAs($this->admin->fresh())->get(route('configuracoes.permissoes'))->assertOk();
    }

    public function test_feriados_equipes_e_fluxos(): void
    {
        $this->actingAs($this->admin)->post(route('configuracoes.feriados.salvar'), ['data' => '2026-11-20', 'descricao' => 'Consciência Negra', 'tipo' => 'feriado', 'abrangencia' => 'nacional'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->get(route('configuracoes.feriados', ['ano' => 2026]))->assertOk()->assertSee('Consciência Negra');
        $this->assertSame(1, Feriado::query()->count());

        $this->actingAs($this->admin)->post(route('configuracoes.equipes.salvar'), ['nome' => 'Criminal', 'ativo' => '1', 'usuarios' => [$this->admin->id]])->assertSessionHasNoErrors();
        $this->assertTrue(Equipe::query()->firstOrFail()->usuarios->contains($this->admin->id));

        $this->actingAs($this->admin)->post(route('configuracoes.fluxos.salvar'), ['nome' => 'Boas-vindas', 'grupo' => 'cliente', 'gatilho' => 'proposta_aceita', 'tipo' => 'criar_tarefa', 'descricao' => 'Ligar para o cliente', 'dias' => 1])->assertSessionHasNoErrors();
        $regra = WorkflowRegra::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('configuracoes.fluxos.alternar', $regra))->assertRedirect();
        $this->assertFalse($regra->fresh()->ativo);

        foreach (['configuracoes.fluxos', 'configuracoes.equipes', 'configuracoes.aparencia', 'usuarios.create'] as $rota) {
            $this->actingAs($this->admin)->get(route($rota))->assertOk();
        }
    }
}
