<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Jobs\GravarLogAuditoria;
use App\Models\Concerns\Auditavel;
use App\Models\Concerns\NormalizaBusca;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\LogAuditoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('contratos_teste', function (Blueprint $table): void {
            $table->id();
            $table->codigoPublico();
            $table->string('titulo');
            $table->string('titulo_busca');
            $table->string('chave_secreta')->nullable();
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function test_criar_editar_excluir_e_restaurar_passam_pela_fila_com_diff(): void
    {
        $this->actingAs($usuario = User::factory()->administrador()->create());
        Queue::fake();

        $contrato = ContratoTeste::create(['titulo' => 'Honorários', 'chave_secreta' => 'nao-auditar']);
        $contrato->update(['titulo' => 'Honorários revisados']);
        $contrato->excluir('Contrato cancelado');
        ContratoTeste::withTrashed()->findOrFail($contrato->id)->restore();

        $registros = Queue::pushedJobs()[GravarLogAuditoria::class] ?? [];
        $dados = array_map(fn (array $item): array => $item['job']->dados, $registros);

        $this->assertSame(
            ['criar', 'editar', 'excluir', 'restaurar'],
            array_column($dados, 'acao'),
        );

        [$criar, $editar, $excluir] = $dados;

        $this->assertSame('contratos_teste', $criar['entidade']);
        $this->assertSame($contrato->id, $criar['entidade_id']);
        $this->assertSame($contrato->codigo_publico, $criar['entidade_codigo_publico']);
        $this->assertSame($usuario->id, $criar['usuario_id']);
        $this->assertSame('testing', $criar['ambiente']);
        $this->assertArrayNotHasKey('chave_secreta', $criar['dados_depois']);
        $this->assertArrayNotHasKey('titulo_busca', $criar['dados_depois']);

        $this->assertSame(['titulo' => 'Honorários'], $editar['dados_antes']);
        $this->assertSame(['titulo' => 'Honorários revisados'], $editar['dados_depois']);

        $this->assertSame('Contrato cancelado', $excluir['dados_depois']['motivo_exclusao']);
        $this->assertSame($usuario->id, $excluir['dados_depois']['excluido_por']);
    }

    public function test_alteracao_so_de_campo_oculto_nao_gera_registro(): void
    {
        Queue::fake();
        $contrato = ContratoTeste::create(['titulo' => 'Procuração']);

        $contrato->update(['chave_secreta' => 'outra']);

        Queue::assertPushed(GravarLogAuditoria::class, 1);
    }

    public function test_worker_grava_no_banco_de_auditoria(): void
    {
        $this->actingAs($usuario = User::factory()->create());

        $contrato = ContratoTeste::create(['titulo' => 'Contrato social']);

        $registro = LogAuditoria::query()->where('entidade', 'contratos_teste')->where('entidade_id', $contrato->id)->sole();

        $this->assertSame('auditoria', $registro->getConnectionName());
        $this->assertSame(AcaoAuditoria::Criar, $registro->acao);
        $this->assertSame($usuario->id, $registro->usuario_id);
        $this->assertSame('Contrato social', $registro->dados_depois['titulo']);
        $this->assertNotNull($registro->criado_em);
    }

    public function test_registro_de_auditoria_nao_pode_ser_alterado(): void
    {
        $registro = $this->criarRegistroDireto();

        $this->expectException(LogicException::class);

        $registro->update(['acao' => AcaoAuditoria::Excluir]);
    }

    public function test_registro_de_auditoria_nao_pode_ser_excluido(): void
    {
        $registro = $this->criarRegistroDireto();

        $this->expectException(LogicException::class);

        $registro->delete();
    }

    public function test_login_logout_e_tentativa_falha_sao_auditados(): void
    {
        $usuario = User::factory()->create(['email' => 'advogado@holocron.test']);
        Queue::fake();

        Auth::attempt(['email' => 'ninguem@holocron.test', 'password' => 'errada']);
        Auth::attempt(['email' => 'advogado@holocron.test', 'password' => 'errada']);
        Auth::attempt(['email' => 'advogado@holocron.test', 'password' => 'password']);
        Auth::logout();

        $dados = array_map(
            fn (array $item): array => $item['job']->dados,
            Queue::pushedJobs()[GravarLogAuditoria::class] ?? [],
        );

        $this->assertSame(
            ['tentativa_falha', 'tentativa_falha', 'login', 'logout'],
            array_column($dados, 'acao'),
        );
        $this->assertNull($dados[0]['usuario_id']);
        $this->assertSame('ninguem@holocron.test', $dados[0]['email_informado']);
        $this->assertSame($usuario->id, $dados[1]['usuario_id']);
        $this->assertSame($usuario->id, $dados[2]['usuario_id']);
        $this->assertSame($usuario->id, $dados[3]['usuario_id']);
    }

    private function criarRegistroDireto(): LogAuditoria
    {
        return LogAuditoria::create([
            'ambiente' => 'testing',
            'acao' => AcaoAuditoria::Criar,
            'entidade' => 'contratos_teste',
            'criado_em' => now(),
        ]);
    }
}

class ContratoTeste extends Model
{
    use Auditavel;
    use NormalizaBusca;
    use RegistraExclusao;
    use TemCodigoPublico;

    protected $table = 'contratos_teste';

    /**
     * @var list<string>
     */
    protected $fillable = ['titulo', 'chave_secreta'];

    /**
     * @var list<string>
     */
    protected $hidden = ['chave_secreta'];

    public function camposPesquisaveis(): array
    {
        return ['titulo'];
    }
}
