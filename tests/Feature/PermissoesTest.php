<?php

namespace Tests\Feature;

use App\Enums\AcaoPermissao;
use App\Enums\Modulo;
use App\Enums\Perfil;
use App\Models\PermissaoPerfil;
use App\Models\User;
use App\Services\Permissoes;
use Database\Seeders\PermissoesPerfilSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermissoesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Matriz aprovada (D35) para um módulo aberto (Processos) e um restrito
     * (Financeiro): [acessar, criar, editar, excluir].
     *
     * @return array<string, array{0: Perfil, 1: Modulo, 2: list<bool>}>
     */
    public static function matrizAprovada(): array
    {
        $casos = [];

        $processos = [
            'administrador' => [true, true, true, true],
            'advogado_principal' => [true, true, true, true],
            'advogado' => [true, true, true, false],
            'estagiario' => [true, true, true, false],
            'financeiro' => [true, true, true, false],
            'atendimento' => [true, true, true, false],
        ];

        $financeiro = [
            'administrador' => [true, true, true, true],
            'advogado_principal' => [true, true, true, true],
            'advogado' => [false, false, false, false],
            'estagiario' => [false, false, false, false],
            'financeiro' => [true, true, true, false],
            'atendimento' => [true, true, true, false],
        ];

        foreach ($processos as $perfil => $esperado) {
            $casos["processos (aberto), {$perfil}"] = [Perfil::from($perfil), Modulo::Processos, $esperado];
        }

        foreach ($financeiro as $perfil => $esperado) {
            $casos["financeiro (restrito), {$perfil}"] = [Perfil::from($perfil), Modulo::Financeiro, $esperado];
        }

        return $casos;
    }

    /**
     * @param  list<bool>  $esperado
     */
    #[DataProvider('matrizAprovada')]
    public function test_matriz_de_permissao_por_papel(Perfil $perfil, Modulo $modulo, array $esperado): void
    {
        $this->seed(PermissoesPerfilSeeder::class);
        $usuario = User::factory()->create(['perfil' => $perfil]);

        $obtido = array_map(
            fn (AcaoPermissao $acao): bool => Gate::forUser($usuario)->allows($modulo->value.'.'.$acao->value),
            AcaoPermissao::cases(),
        );

        $this->assertSame($esperado, $obtido);
    }

    /**
     * @return array<string, array{0: Modulo, 1: list<Perfil>}>
     */
    public static function acessoAosRestritos(): array
    {
        return [
            'relatórios' => [Modulo::Relatorios, [Perfil::Administrador, Perfil::AdvogadoPrincipal]],
            'relatórios financeiros' => [Modulo::RelatoriosFinanceiros, [Perfil::Administrador, Perfil::AdvogadoPrincipal]],
            'documentos' => [Modulo::Documentos, Perfil::cases()],
            'configurações' => [Modulo::Configuracoes, [Perfil::Administrador]],
            'auditoria' => [Modulo::Auditoria, [Perfil::Administrador]],
            'backup' => [Modulo::Backup, [Perfil::Administrador]],
        ];
    }

    /**
     * @param  list<Perfil>  $comAcesso
     */
    #[DataProvider('acessoAosRestritos')]
    public function test_quem_entra_nos_demais_modulos_restritos(Modulo $modulo, array $comAcesso): void
    {
        $servico = app(Permissoes::class);

        foreach (Perfil::cases() as $perfil) {
            $usuario = User::factory()->make(['perfil' => $perfil]);

            $this->assertSame(
                in_array($perfil, $comAcesso, true),
                $servico->pode($usuario, $modulo, AcaoPermissao::Acessar),
                "{$perfil->rotulo()} em {$modulo->rotulo()}",
            );
        }
    }

    public function test_todos_os_papeis_entram_em_todos_os_modulos_abertos(): void
    {
        $servico = app(Permissoes::class);
        $abertos = array_filter(Modulo::cases(), fn (Modulo $modulo): bool => ! $modulo->restrito());

        $this->assertCount(13, $abertos); // inclui Meus pagamentos (todos)

        foreach (Perfil::cases() as $perfil) {
            foreach ($abertos as $modulo) {
                $this->assertTrue($servico->pode(User::factory()->make(['perfil' => $perfil]), $modulo, AcaoPermissao::Acessar));
            }
        }
    }

    public function test_ninguem_altera_nem_exclui_a_auditoria_e_administrador_tem_as_demais_permissoes(): void
    {
        $administrador = User::factory()->administrador()->make();
        $servico = app(Permissoes::class);

        $this->assertTrue($servico->pode($administrador, Modulo::Auditoria, AcaoPermissao::Acessar));
        $this->assertFalse($servico->pode($administrador, Modulo::Auditoria, AcaoPermissao::Editar));
        $this->assertFalse($servico->pode($administrador, Modulo::Auditoria, AcaoPermissao::Excluir));
        $this->assertTrue($servico->pode($administrador, Modulo::Documentos, AcaoPermissao::Excluir));
        $this->assertFalse(Gate::forUser($administrador)->allows('auditoria.editar'));
        $this->assertTrue(Gate::forUser($administrador)->allows('restaurar-registros'));
    }

    public function test_usuario_inativo_nao_tem_permissao(): void
    {
        $usuario = User::factory()->administrador()->inativo()->make();

        $this->assertFalse(app(Permissoes::class)->pode($usuario, Modulo::Agenda, AcaoPermissao::Acessar));
    }

    public function test_mudanca_na_tabela_vale_sobre_o_padrao(): void
    {
        $this->seed(PermissoesPerfilSeeder::class);
        $advogado = User::factory()->create(['perfil' => Perfil::Advogado]);

        PermissaoPerfil::query()
            ->where(['perfil' => 'advogado', 'modulo' => 'financeiro', 'acao' => 'acessar'])
            ->sole()
            ->update(['permitido' => true]);

        $this->assertTrue(Gate::forUser($advogado)->allows('financeiro.acessar'));
    }

    public function test_seeder_cria_todas_as_combinacoes_e_nao_desfaz_mudancas(): void
    {
        $this->seed(PermissoesPerfilSeeder::class);

        $total = count(Perfil::cases()) * count(Modulo::cases()) * count(AcaoPermissao::cases());
        $this->assertSame($total, PermissaoPerfil::query()->count());

        $linha = PermissaoPerfil::query()->where(['perfil' => 'estagiario', 'modulo' => 'financeiro', 'acao' => 'acessar'])->sole();
        $linha->update(['permitido' => true]);

        $this->seed(PermissoesPerfilSeeder::class);

        $this->assertSame($total, PermissaoPerfil::query()->count());
        $this->assertTrue($linha->fresh()->permitido);
    }

    public function test_tela_de_usuarios_segue_a_permissao_de_configuracoes(): void
    {
        $this->seed(PermissoesPerfilSeeder::class);

        $this->entrarComDoisFatores(User::factory()->comDoisFatores()->create(['perfil' => Perfil::AdvogadoPrincipal]));
        $this->get(route('usuarios.index'))->assertForbidden();

        PermissaoPerfil::query()
            ->where(['perfil' => 'advogado_principal', 'modulo' => 'configuracoes'])
            ->whereIn('acao', ['acessar', 'editar'])
            ->update(['permitido' => true]);

        // Nova requisição: a matriz é lida de novo.
        $this->app->forgetScopedInstances();

        $this->get(route('usuarios.index'))->assertOk();
    }

    public function test_eixo_registro_usa_a_regra_do_model(): void
    {
        $dono = User::factory()->create();
        $outro = User::factory()->create();

        $registro = new class extends Model
        {
            public ?int $donoId = null;

            public function visivelPara(User $usuario): bool
            {
                return $usuario->id === $this->donoId;
            }
        };
        $registro->donoId = $dono->id;

        $this->assertTrue(Gate::forUser($dono)->allows('ver-registro', $registro));
        $this->assertFalse(Gate::forUser($outro)->allows('ver-registro', $registro));

        $semRegra = new class extends Model {};
        $this->assertTrue(Gate::forUser($outro)->allows('ver-registro', $semRegra));
    }
}
