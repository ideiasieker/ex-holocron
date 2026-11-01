<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Models\LogAuditoria;
use App\Models\User;
use App\Services\DoisFatores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdministracaoDoisFatoresTest extends TestCase
{
    use RefreshDatabase;

    private function entrarComoAdministrador(): User
    {
        return $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function registroDeAuditoria(User $usuario, array $dados): bool
    {
        return LogAuditoria::query()
            ->where('acao', AcaoAuditoria::Editar)
            ->where('entidade_id', $usuario->id)
            ->get()
            ->contains(fn (LogAuditoria $registro): bool => $registro->dados_depois === $dados);
    }

    public function test_so_o_administrador_ve_a_lista_de_usuarios(): void
    {
        $this->entrarComDoisFatores();
        $this->get(route('usuarios.index'))->assertForbidden();
        $this->get('/')->assertDontSee('Usuários');

        $this->entrarComoAdministrador();
        $this->get('/')->assertSee('Usuários');
        $this->get(route('usuarios.index'))->assertOk()->assertSee('>Ativo<', false);
    }

    public function test_quem_nao_e_administrador_nao_zera_nem_dispensa_2fa(): void
    {
        $this->entrarComDoisFatores();
        $alvo = User::factory()->comDoisFatores()->create();

        $this->post(route('usuarios.dois-fatores.zerar', $alvo), ['motivo' => 'teste'])->assertForbidden();
        $this->post(route('usuarios.dois-fatores.dispensar', $alvo), ['motivo' => 'teste'])->assertForbidden();

        $this->assertTrue($alvo->fresh()->temDoisFatoresAtivo());
        $this->assertTrue($alvo->fresh()->precisaDeDoisFatores());
    }

    public function test_administrador_zera_2fa_de_quem_perdeu_o_celular(): void
    {
        config(['session.driver' => 'database']);
        $this->entrarComoAdministrador();
        $alvo = User::factory()->comDoisFatores()->create();
        DB::table('sessions')->insert([
            'id' => 'sessao-do-alvo', 'user_id' => $alvo->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
        $cookieAntigo = app(DoisFatores::class)->cookieNavegadorConfiavel($alvo)->getValue();

        $this->post(route('usuarios.dois-fatores.zerar', $alvo), ['motivo' => 'Perdeu o celular'])
            ->assertRedirect(route('usuarios.index'))
            ->assertSessionHas('status');

        $alvo->refresh();
        $this->assertFalse($alvo->temDoisFatoresAtivo());
        $this->assertNull($alvo->dois_fatores_codigos_recuperacao);
        $this->assertFalse(DB::table('sessions')->where('user_id', $alvo->id)->exists());
        $this->assertTrue($this->registroDeAuditoria($alvo, ['dois_fatores' => 'zerado', 'motivo' => 'Perdeu o celular']));

        // No próximo acesso, mesmo no navegador antes confiável, cadastra o autenticador de novo.
        $this->flushSession();
        $this->actingAs($alvo)
            ->withCookie(DoisFatores::COOKIE_NAVEGADOR, $cookieAntigo)
            ->get('/')
            ->assertRedirect(route('dois-fatores.configurar'));
    }

    public function test_zerar_e_dispensar_exigem_motivo(): void
    {
        $this->entrarComoAdministrador();
        $alvo = User::factory()->comDoisFatores()->create();

        $this->post(route('usuarios.dois-fatores.zerar', $alvo))->assertSessionHasErrors(['motivo' => 'Informe o motivo.']);
        $this->post(route('usuarios.dois-fatores.dispensar', $alvo))->assertSessionHasErrors('motivo');

        $this->assertTrue($alvo->fresh()->temDoisFatoresAtivo());
        $this->assertTrue($alvo->fresh()->precisaDeDoisFatores());
    }

    public function test_administrador_dispensa_e_volta_a_exigir_2fa(): void
    {
        $this->entrarComoAdministrador();
        $alvo = User::factory()->create();

        $this->post(route('usuarios.dois-fatores.dispensar', $alvo), ['motivo' => 'Sem celular corporativo'])
            ->assertRedirect(route('usuarios.index'));

        $this->assertFalse($alvo->fresh()->precisaDeDoisFatores());
        $this->assertTrue($this->registroDeAuditoria($alvo, ['dois_fatores' => 'dispensado', 'motivo' => 'Sem celular corporativo']));
        $this->get(route('usuarios.index'))->assertSee('>Dispensado<', false);

        $this->post(route('usuarios.dois-fatores.exigir', $alvo))->assertRedirect(route('usuarios.index'));

        $this->assertTrue($alvo->fresh()->precisaDeDoisFatores());
        $this->assertTrue($this->registroDeAuditoria($alvo, ['dois_fatores' => 'exigido']));
    }

    public function test_administrador_nao_altera_o_proprio_2fa(): void
    {
        $administrador = $this->entrarComoAdministrador();

        $this->post(route('usuarios.dois-fatores.zerar', $administrador), ['motivo' => 'teste'])->assertForbidden();
        $this->post(route('usuarios.dois-fatores.dispensar', $administrador), ['motivo' => 'teste'])->assertForbidden();

        $this->assertTrue($administrador->fresh()->temDoisFatoresAtivo());
        $this->assertTrue($administrador->fresh()->precisaDeDoisFatores());
    }
}
