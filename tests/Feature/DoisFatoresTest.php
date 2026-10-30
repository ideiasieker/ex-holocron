<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Http\Controllers\Auth\DoisFatoresController;
use App\Models\LogAuditoria;
use App\Models\User;
use App\Services\DoisFatores;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class DoisFatoresTest extends TestCase
{
    use RefreshDatabase;

    private function codigoAtual(string $segredo = UserFactory::SEGREDO_DOIS_FATORES): string
    {
        return (new Google2FA)->getCurrentOtp($segredo);
    }

    public function test_usuario_sem_2fa_nao_acessa_nenhuma_rota_protegida(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertRedirect(route('dois-fatores.configurar'));
        $this->get(route('senha.edit'))->assertRedirect(route('dois-fatores.configurar'));
        $this->getJson('/')->assertForbidden();
    }

    public function test_entrada_com_senha_leva_ao_cadastro_do_autenticador(): void
    {
        $usuario = User::factory()->create();

        $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);

        $this->get('/')->assertRedirect(route('dois-fatores.configurar'));
        $this->get(route('dois-fatores.configurar'))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('Código do aplicativo');
    }

    public function test_cadastro_ativa_o_2fa_e_mostra_codigos_de_recuperacao_uma_vez(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->get(route('dois-fatores.configurar'));
        $segredo = session('dois_fatores.segredo_pendente');

        $this->post(route('dois-fatores.ativar'), ['codigo' => $this->codigoAtual($segredo)])
            ->assertRedirect(route('dois-fatores.codigos'));

        $resposta = $this->get(route('dois-fatores.codigos'))->assertOk();
        $codigos = $resposta->viewData('codigos');
        $this->assertCount(8, $codigos);

        $usuario->refresh();
        $this->assertTrue($usuario->temDoisFatoresAtivo());
        $this->assertSame($segredo, $usuario->dois_fatores_segredo);
        $this->assertCount(8, $usuario->dois_fatores_codigos_recuperacao);
        $this->assertNotContains($codigos[0], $usuario->dois_fatores_codigos_recuperacao);
        $this->assertTrue(Hash::check($codigos[0], $usuario->dois_fatores_codigos_recuperacao[0]));

        $this->get(route('dois-fatores.codigos'))->assertRedirect(route('inicio'));
        $this->get('/')->assertOk();
    }

    public function test_segredo_fica_criptografado_no_banco(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();

        $gravado = $usuario->getConnection()->table('users')->where('id', $usuario->id)->value('dois_fatores_segredo');

        $this->assertNotSame(UserFactory::SEGREDO_DOIS_FATORES, $gravado);
        $this->assertStringNotContainsString(UserFactory::SEGREDO_DOIS_FATORES, $gravado);
    }

    public function test_cadastro_recusa_codigo_errado_e_audita(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->get(route('dois-fatores.configurar'));

        $this->post(route('dois-fatores.ativar'), ['codigo' => '000000'])
            ->assertSessionHasErrors('codigo');

        $this->assertFalse($usuario->refresh()->temDoisFatoresAtivo());
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::TentativaFalha)->where('usuario_id', $usuario->id)->exists(),
        );
    }

    public function test_usuario_com_2fa_precisa_do_codigo_a_cada_sessao(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $this->actingAs($usuario);

        $this->get(route('senha.edit'))->assertRedirect(route('dois-fatores.verificar'));
        $this->get(route('dois-fatores.verificar'))->assertOk()->assertSee('Confiar neste navegador por 30 dias');

        $this->post(route('dois-fatores.confirmar'), ['codigo' => $this->codigoAtual()])
            ->assertRedirect(route('senha.edit'));

        $this->get('/')->assertOk();
    }

    public function test_mesmo_codigo_nao_vale_duas_vezes(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $codigo = $this->codigoAtual();
        $servico = app(DoisFatores::class);

        $this->assertTrue($servico->verificar($usuario, $codigo));
        $this->assertFalse($servico->verificar($usuario->fresh(), $codigo));
    }

    public function test_codigo_de_recuperacao_vale_uma_unica_vez(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $servico = app(DoisFatores::class);

        $this->assertTrue($servico->verificar($usuario, UserFactory::CODIGO_RECUPERACAO));
        $this->assertSame([], $usuario->fresh()->dois_fatores_codigos_recuperacao);
        $this->assertFalse($servico->verificar($usuario->fresh(), UserFactory::CODIGO_RECUPERACAO));
    }

    public function test_codigo_errado_e_auditado_e_bloqueia_depois_de_5_tentativas(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $this->actingAs($usuario);

        for ($tentativa = 0; $tentativa < DoisFatoresController::MAXIMO_TENTATIVAS; $tentativa++) {
            $this->post(route('dois-fatores.confirmar'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');
        }

        $this->post(route('dois-fatores.confirmar'), ['codigo' => $this->codigoAtual()])
            ->assertSessionHasErrors('codigo');

        $this->assertStringContainsString('Muitas tentativas', session('errors')->first('codigo'));
        $this->get('/')->assertRedirect(route('dois-fatores.verificar'));
        $this->assertSame(
            DoisFatoresController::MAXIMO_TENTATIVAS,
            LogAuditoria::query()->where('acao', AcaoAuditoria::TentativaFalha)->where('usuario_id', $usuario->id)->count(),
        );
    }

    public function test_navegador_confiavel_dispensa_o_codigo(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $this->actingAs($usuario);

        $resposta = $this->post(route('dois-fatores.confirmar'), [
            'codigo' => $this->codigoAtual(),
            'confiar_navegador' => '1',
        ]);

        $cookie = $resposta->getCookie(DoisFatores::COOKIE_NAVEGADOR);
        $this->assertNotNull($cookie);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $cookie->getExpiresTime(), 5);

        // Nova sessão, mesmo navegador.
        $this->flushSession();
        $this->actingAs($usuario)
            ->withCookie(DoisFatores::COOKIE_NAVEGADOR, $cookie->getValue())
            ->get('/')
            ->assertOk();
    }

    public function test_cookie_de_confianca_nao_vale_para_outro_usuario_nem_depois_de_refazer_o_2fa(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $outro = User::factory()->comDoisFatores()->create();
        $cookie = app(DoisFatores::class)->cookieNavegadorConfiavel($usuario)->getValue();

        $this->actingAs($outro)
            ->withCookie(DoisFatores::COOKIE_NAVEGADOR, $cookie)
            ->get('/')
            ->assertRedirect(route('dois-fatores.verificar'));

        $usuario->forceFill(['dois_fatores_confirmado_em' => now()->addMinute()])->save();
        $this->flushSession();

        $this->actingAs($usuario->fresh())
            ->withCookie(DoisFatores::COOKIE_NAVEGADOR, $cookie)
            ->get('/')
            ->assertRedirect(route('dois-fatores.verificar'));
    }

    public function test_redefinir_senha_pelo_link_dispensa_codigo_mas_a_entrada_exige_2fa(): void
    {
        $usuario = User::factory()->comDoisFatores()->create();
        $token = Password::createToken($usuario);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'NovaSenha#26',
            'password_confirmation' => 'NovaSenha#26',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NovaSenha#26', $usuario->fresh()->password));

        $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'NovaSenha#26']);
        $this->get('/')->assertRedirect(route('dois-fatores.verificar'));
    }

    public function test_usuario_com_2fa_dispensado_entra_so_com_senha(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->post(route('login.store'), ['email' => $usuario->email, 'password' => 'password']);

        $this->get('/')->assertOk();
        $this->get(route('dois-fatores.configurar'))->assertRedirect(route('inicio'));
        $this->get(route('dois-fatores.verificar'))->assertRedirect(route('inicio'));
    }

    public function test_usuario_gera_novos_codigos_de_recuperacao_com_o_codigo_do_autenticador(): void
    {
        $usuario = $this->entrarComDoisFatores();

        $this->get(route('seguranca'))->assertOk()->assertSee('Restam 1 códigos de recuperação');

        $this->post(route('seguranca.codigos'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');

        $this->post(route('seguranca.codigos'), ['codigo' => $this->codigoAtual()])
            ->assertRedirect(route('dois-fatores.codigos'));

        $codigos = $this->get(route('dois-fatores.codigos'))->assertOk()->viewData('codigos');
        $this->assertCount(8, $codigos);
        $this->assertCount(8, $usuario->fresh()->dois_fatores_codigos_recuperacao);
        $this->assertFalse(app(DoisFatores::class)->verificar($usuario->fresh(), UserFactory::CODIGO_RECUPERACAO));
    }

    public function test_alterar_senha_exige_senha_atual_e_codigo(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $dados = [
            'senha_atual' => 'password',
            'password' => 'NovaSenha#26',
            'password_confirmation' => 'NovaSenha#26',
        ];

        $this->get(route('senha.edit'))->assertOk();

        $this->put(route('senha.update'), [...$dados, 'codigo' => '000000'])->assertSessionHasErrors('codigo');
        $this->put(route('senha.update'), [...$dados, 'senha_atual' => 'errada', 'codigo' => $this->codigoAtual()])
            ->assertSessionHasErrors('senha_atual');
        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));

        $this->put(route('senha.update'), [...$dados, 'codigo' => $this->codigoAtual()])
            ->assertRedirect(route('senha.edit'))
            ->assertSessionHas('status', 'Senha alterada.');

        $this->assertTrue(Hash::check('NovaSenha#26', $usuario->fresh()->password));
        $this->assertTrue(
            LogAuditoria::query()
                ->where('acao', AcaoAuditoria::Editar)
                ->where('entidade_id', $usuario->id)
                ->get()
                ->contains(fn (LogAuditoria $registro): bool => $registro->dados_depois === ['senha' => 'alterada']),
        );
    }
}
