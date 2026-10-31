<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CriarUsuariosAstreaTest extends TestCase
{
    use RefreshDatabase;

    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pasta = sys_get_temp_dir().'/astrea-usuarios-'.uniqid();
        File::ensureDirectoryExists($this->pasta);
        file_put_contents($this->pasta.'/Usuário.csv', "\xEF\xBB\xBF".implode("\n", [
            'Código,Login,Apelido,Contato,Status,Administrador,Perfil,Tipo',
            'U1,Chefe@Exemplo.test,Chefe,C1,Ativo,Sim,Coordenador,Usuário',
            'U2,coord@exemplo.test,Coord,C2,Ativo,Não,Coordenador,Usuário',
            'U3,saiu@exemplo.test,Saiu,C3,Inativo,Não,"Advogado restrito",Usuário',
            'U4,existe@exemplo.test,Existe,,Ativo,Não,"Advogado com autonomia",Usuário',
            'U5,cliente@exemplo.test,Cliente,C4,Ativo,Não,"Advogado restrito",Cliente',
        ])."\n");
        file_put_contents($this->pasta.'/Contatos.csv', "\xEF\xBB\xBF".implode("\n", [
            'Código,Nome',
            'C1,"Maria Chefe"',
            'C2,"João Coordenador"',
            'C3,"Pedro Antigo"',
        ])."\n");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pasta);
        parent::tearDown();
    }

    public function test_cria_os_usuarios_do_astrea_com_a_senha_padrao(): void
    {
        $existente = User::factory()->create(['email' => 'existe@exemplo.test', 'perfil' => Perfil::Estagiario]);

        $this->artisan('astrea:usuarios', ['pasta' => $this->pasta])
            ->expectsQuestion('Senha padrão (mínimo de 8 caracteres, uma maiúscula e um caractere especial)', 'Astrea@2026')
            ->expectsQuestion('Repita a senha', 'Astrea@2026')
            ->assertSuccessful();

        $chefe = User::query()->where('email', 'chefe@exemplo.test')->firstOrFail();
        $this->assertSame('Maria Chefe', $chefe->name);
        $this->assertSame(Perfil::Administrador, $chefe->perfil);
        $this->assertTrue(Hash::check('Astrea@2026', $chefe->password));
        $this->assertNull($chefe->dois_fatores_confirmado_em);
        $this->assertFalse((bool) $chefe->dois_fatores_dispensado);

        $this->assertSame(Perfil::AdvogadoPrincipal, User::query()->where('email', 'coord@exemplo.test')->value('perfil'));
        $this->assertFalse(User::query()->where('email', 'saiu@exemplo.test')->firstOrFail()->ativo);
        $this->assertSame(Perfil::Estagiario, $existente->fresh()->perfil);
        $this->assertFalse(User::query()->where('email', 'cliente@exemplo.test')->exists());
        $this->assertSame(4, User::query()->count());
    }

    public function test_recusa_senha_fraca_e_simular_nao_cria(): void
    {
        $this->artisan('astrea:usuarios', ['pasta' => $this->pasta, '--simular' => true])->assertSuccessful();
        $this->assertSame(0, User::query()->count());

        $this->artisan('astrea:usuarios', ['pasta' => $this->pasta])
            ->expectsQuestion('Senha padrão (mínimo de 8 caracteres, uma maiúscula e um caractere especial)', 'fraca')
            ->assertFailed();
        $this->assertSame(0, User::query()->count());
    }
}
