<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LogAuditoria;
use App\Models\User;
use App\Notifications\RedefinicaoSenha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_e_levado_para_a_tela_de_entrada(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Entrar')
            ->assertSee('Esqueci a senha');
    }

    public function test_usuario_entra_com_email_e_senha_corretos(): void
    {
        $usuario = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertRedirect(route('inicio'));

        $this->assertAuthenticatedAs($usuario);
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::Login)->where('usuario_id', $usuario->id)->exists(),
        );
    }

    public function test_senha_errada_nao_entra_e_registra_tentativa_falha(): void
    {
        $usuario = User::factory()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'senha-errada',
        ])->assertRedirect(route('login'))->assertSessionHasErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertGuest();
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::TentativaFalha)->where('usuario_id', $usuario->id)->exists(),
        );
    }

    public function test_usuario_inativo_nao_entra(): void
    {
        $usuario = User::factory()->inativo()->create();

        $this->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::TentativaFalha)->where('usuario_id', $usuario->id)->exists(),
        );
    }

    public function test_usuario_excluido_nao_entra(): void
    {
        $usuario = User::factory()->create();
        $usuario->excluir('Saiu do escritório');

        $this->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_entrada_e_bloqueada_depois_de_muitas_tentativas(): void
    {
        $usuario = User::factory()->create();

        for ($tentativa = 0; $tentativa < LoginRequest::MAXIMO_TENTATIVAS; $tentativa++) {
            $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'senha-errada']);
        }

        $this->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString('Muitas tentativas', session('errors')->first('email'));
    }

    public function test_usuario_sai_e_logout_e_auditado(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::Logout)->where('usuario_id', $usuario->id)->exists(),
        );
    }

    public function test_usuario_autenticado_ve_o_inicio_e_nao_a_tela_de_entrada(): void
    {
        $usuario = User::factory()->create(['name' => 'Tomas']);

        $this->actingAs($usuario)->get('/')->assertOk()->assertSee('Olá, Tomas.');
        $this->actingAs($usuario)->get(route('login'))->assertRedirect(route('inicio'));
    }

    public function test_pedido_de_redefinicao_envia_link_ao_usuario(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();

        $this->get(route('password.request'))->assertOk();

        $this->post(route('password.email'), ['email' => $usuario->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($usuario, RedefinicaoSenha::class);
    }

    public function test_pedido_para_email_desconhecido_tem_a_mesma_resposta(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'ninguem@holocron.test'])
            ->assertSessionHas('status', 'Se o e-mail estiver cadastrado, enviamos um link para redefinir a senha.')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_email_de_redefinicao_esta_em_portugues(): void
    {
        $usuario = User::factory()->create();

        $mensagem = (new RedefinicaoSenha('token-teste'))->toMail($usuario);

        $this->assertSame('Redefinição de senha', $mensagem->subject);
        $this->assertStringContainsString('/redefinir-senha/token-teste', $mensagem->actionUrl);
    }

    public function test_usuario_redefine_a_senha_com_link_valido(): void
    {
        $usuario = User::factory()->create();
        $token = Password::createToken($usuario);

        $this->get(route('password.reset', ['token' => $token, 'email' => $usuario->email]))
            ->assertOk()
            ->assertSee($usuario->email);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'NovaSenha2026',
            'password_confirmation' => 'NovaSenha2026',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('NovaSenha2026', $usuario->fresh()->password));
        $this->assertTrue(
            LogAuditoria::query()
                ->where('acao', AcaoAuditoria::Editar)
                ->where('usuario_id', $usuario->id)
                ->get()
                ->contains(fn (LogAuditoria $registro): bool => $registro->dados_depois === ['senha' => 'redefinida']),
        );
    }

    public function test_redefinicao_recusa_link_invalido(): void
    {
        $usuario = User::factory()->create();

        $this->post(route('password.update'), [
            'token' => 'token-invalido',
            'email' => $usuario->email,
            'password' => 'NovaSenha2026',
            'password_confirmation' => 'NovaSenha2026',
        ])->assertSessionHasErrors(['email' => 'Este link de redefinição é inválido ou expirou. Peça um novo.']);

        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
    }

    public function test_redefinicao_exige_senha_forte(): void
    {
        $usuario = User::factory()->create();
        $token = Password::createToken($usuario);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'curta',
            'password_confirmation' => 'curta',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
    }

    public function test_usuario_recebe_codigo_publico_e_nome_normalizado(): void
    {
        $usuario = User::factory()->create(['name' => 'Tomás Djuric']);

        $this->assertTrue(Str::isUuid($usuario->codigo_publico));
        $this->assertSame('tomas djuric', $usuario->name_busca);
        $this->assertTrue(User::pesquisar('TOMAS')->whereKey($usuario->id)->exists());
    }
}
