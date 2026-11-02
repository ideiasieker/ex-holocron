<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerfilDadosTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_usuario_altera_o_proprio_cadastro(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['name' => 'Ana Antiga', 'email' => 'ana@exemplo.test']);

        $this->actingAs($usuario)->get(route('perfil.dados'))->assertOk()->assertSee('Meus dados');

        $this->actingAs($usuario)->put(route('perfil.dados.update'), [
            'name' => 'Ana Nova',
            'email' => 'ana.nova@exemplo.test',
            'oab_numero' => '123456',
            'oab_uf' => 'sp',
        ])->assertRedirect(route('perfil.dados'));

        $usuario->refresh();
        $this->assertSame('Ana Nova', $usuario->name);
        $this->assertSame('ana.nova@exemplo.test', $usuario->email);
        $this->assertSame('123456', $usuario->oab_numero);
    }

    public function test_email_de_outro_usuario_e_recusado(): void
    {
        User::factory()->semDoisFatores()->create(['email' => 'ocupado@exemplo.test']);
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->put(route('perfil.dados.update'), [
            'name' => $usuario->name,
            'email' => 'ocupado@exemplo.test',
        ])->assertSessionHasErrors('email');
    }

    public function test_usuario_envia_e_remove_a_propria_foto(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->post(route('perfil.foto.store'), [
            'foto' => UploadedFile::fake()->image('retrato.jpg', 200, 200),
        ])->assertRedirect(route('perfil.dados'));

        $usuario->refresh();
        $this->assertNotNull($usuario->foto_caminho);
        Storage::disk('local')->assertExists($usuario->foto_caminho);

        $this->actingAs($usuario)->get(route('perfil.foto.show', $usuario))->assertOk();

        $this->actingAs($usuario)->delete(route('perfil.foto.destroy'))->assertRedirect(route('perfil.dados'));

        $usuario->refresh();
        $this->assertNull($usuario->foto_caminho);
        $this->actingAs($usuario)->get(route('perfil.foto.show', $usuario))->assertNotFound();
    }

    public function test_foto_precisa_ser_imagem_e_ter_ate_3_mb(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->post(route('perfil.foto.store'), [
            'foto' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('foto');

        $this->actingAs($usuario)->post(route('perfil.foto.store'), [
            'foto' => UploadedFile::fake()->image('grande.png')->size(4000),
        ])->assertSessionHasErrors('foto');
    }

    public function test_administrador_define_a_senha_de_outro_usuario_sem_2fa(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($admin)->put(route('usuarios.update', $usuario), [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'perfil' => Perfil::Advogado->value,
            'ativo' => '1',
            'password' => 'Nova-senha1',
            'password_confirmation' => 'Nova-senha1',
        ])->assertRedirect(route('usuarios.index'));

        $this->assertTrue(Hash::check('Nova-senha1', $usuario->fresh()->password));
    }

    public function test_edicao_de_usuario_sem_senha_nao_altera_a_senha(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $senhaAntiga = $usuario->password;

        $this->actingAs($admin)->put(route('usuarios.update', $usuario), [
            'name' => 'Nome Novo',
            'email' => $usuario->email,
            'perfil' => Perfil::Advogado->value,
            'ativo' => '1',
        ])->assertRedirect(route('usuarios.index'));

        $this->assertSame($senhaAntiga, $usuario->fresh()->password);
        $this->assertSame('Nome Novo', $usuario->fresh()->name);
    }

    public function test_topbar_mostra_meus_dados_e_nao_tem_timesheet(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();

        $this->actingAs($usuario)->get(route('inicio'))
            ->assertOk()
            ->assertSee('Meus dados')
            ->assertDontSee('Timesheet')
            ->assertDontSee('Cronômetro');
    }
}
