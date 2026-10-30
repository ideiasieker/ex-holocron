<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\Perfil;
use App\Models\LogAuditoria;
use App\Models\User;
use Database\Seeders\AdministradorSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AdministradorSeederTest extends TestCase
{
    use RefreshDatabase;

    private const SENHA = 'Inicial#2026';

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.senha_administrador_inicial' => self::SENHA]);
    }

    public function test_cria_o_administrador_inicial_com_a_senha_do_ambiente(): void
    {
        $this->seed(DatabaseSeeder::class);

        $administrador = User::query()->where('email', 'tomas@holocron.test')->sole();

        $this->assertSame('Tomas', $administrador->name);
        $this->assertSame(Perfil::Administrador, $administrador->perfil);
        $this->assertTrue($administrador->ativo);
        $this->assertTrue($administrador->precisaDeDoisFatores());
        $this->assertFalse($administrador->temDoisFatoresAtivo());
        $this->assertTrue(Hash::check(self::SENHA, $administrador->password));
        $this->assertTrue(Str::isUuid($administrador->codigo_publico));
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::Criar)->where('entidade_id', $administrador->id)->exists(),
        );
    }

    public function test_e_idempotente_e_nao_troca_a_senha_ja_alterada(): void
    {
        $this->seed(AdministradorSeeder::class);
        $administrador = User::query()->where('email', 'tomas@holocron.test')->sole();
        $administrador->forceFill(['password' => 'Alterada#2026', 'perfil' => Perfil::Advogado, 'ativo' => false])->save();

        $this->seed(AdministradorSeeder::class);

        $this->assertSame(1, User::query()->where('email', 'tomas@holocron.test')->count());
        $administrador->refresh();
        $this->assertTrue(Hash::check('Alterada#2026', $administrador->password));
        $this->assertSame(Perfil::Administrador, $administrador->perfil);
        $this->assertTrue($administrador->ativo);
    }

    public function test_nao_restaura_administrador_excluido(): void
    {
        $this->seed(AdministradorSeeder::class);
        User::query()->where('email', 'tomas@holocron.test')->sole()->excluir('Teste');

        $this->seed(AdministradorSeeder::class);

        $this->assertSame(0, User::query()->where('email', 'tomas@holocron.test')->count());
        $this->assertSame(1, User::withTrashed()->where('email', 'tomas@holocron.test')->count());
    }

    public function test_exige_a_senha_no_ambiente(): void
    {
        config(['auth.senha_administrador_inicial' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Defina ADMIN_SENHA_INICIAL');

        $this->seed(AdministradorSeeder::class);
    }

    public function test_recusa_senha_fora_da_regra_d29(): void
    {
        config(['auth.senha_administrador_inicial' => 'fraca']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('regra de senha (D29)');

        $this->seed(AdministradorSeeder::class);
    }
}
