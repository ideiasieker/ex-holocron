<?php

namespace Tests\Feature;

use App\Exceptions\MotivoExclusaoObrigatorioException;
use App\Models\Concerns\RegistraExclusao;
use App\Models\Concerns\TemCodigoPublico;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class EntidadeBaseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('entidades_teste', function (Blueprint $table): void {
            $table->id();
            $table->codigoPublico();
            $table->string('nome');
            $table->timestamps();
            $table->camposExclusao();
        });
    }

    public function test_criacao_gera_codigo_publico_uuid_e_mantem_id_numerico(): void
    {
        $primeira = EntidadeTeste::create(['nome' => 'Primeira']);
        $segunda = EntidadeTeste::create(['nome' => 'Segunda']);

        $this->assertTrue(Str::isUuid($primeira->codigo_publico));
        $this->assertNotSame($primeira->codigo_publico, $segunda->codigo_publico);
        $this->assertIsInt($primeira->id);
        $this->assertSame($primeira->id + 1, $segunda->id);
        $this->assertSame('codigo_publico', $primeira->getRouteKeyName());
    }

    public function test_exclusao_registra_quem_quando_e_motivo(): void
    {
        $usuario = User::factory()->create();
        $entidade = EntidadeTeste::create(['nome' => 'Cliente teste']);

        $this->actingAs($usuario);
        $entidade->excluir('  Cadastro duplicado  ');

        $registro = EntidadeTeste::withTrashed()->findOrFail($entidade->id);

        $this->assertNotNull($registro->deleted_at);
        $this->assertSame($usuario->id, $registro->excluido_por);
        $this->assertNotNull($registro->excluido_em);
        $this->assertSame('Cadastro duplicado', $registro->motivo_exclusao);
        $this->assertNull(EntidadeTeste::find($entidade->id));
    }

    public function test_exclusao_sem_motivo_e_bloqueada(): void
    {
        $entidade = EntidadeTeste::create(['nome' => 'Sem motivo']);

        try {
            $entidade->delete();
            $this->fail('A exclusão sem motivo deveria ter sido bloqueada.');
        } catch (MotivoExclusaoObrigatorioException) {
            $this->assertNotNull(EntidadeTeste::find($entidade->id));
        }
    }

    public function test_restauracao_mantem_o_id_e_limpa_os_campos_de_exclusao(): void
    {
        $this->actingAs(User::factory()->administrador()->create());
        $entidade = EntidadeTeste::create(['nome' => 'Restaurar']);
        $idOriginal = $entidade->id;
        $codigoOriginal = $entidade->codigo_publico;

        $entidade->excluir('Teste de restauração');
        EntidadeTeste::withTrashed()->findOrFail($idOriginal)->restore();

        $restaurada = EntidadeTeste::findOrFail($idOriginal);

        $this->assertSame($codigoOriginal, $restaurada->codigo_publico);
        $this->assertNull($restaurada->deleted_at);
        $this->assertNull($restaurada->excluido_por);
        $this->assertNull($restaurada->excluido_em);
        $this->assertNull($restaurada->motivo_exclusao);
    }
}

class EntidadeTeste extends Model
{
    use RegistraExclusao;
    use TemCodigoPublico;

    protected $table = 'entidades_teste';

    protected $fillable = ['nome'];
}
