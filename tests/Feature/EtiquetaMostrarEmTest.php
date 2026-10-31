<?php

namespace Tests\Feature;

use App\Enums\MostrarEtiquetaEm;
use App\Enums\TipoEtiqueta;
use App\Models\Etiqueta;
use App\Models\Tarefa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EtiquetaMostrarEmTest extends TestCase
{
    use RefreshDatabase;

    private function etiqueta(string $nome, ?array $mostrarEm = null, TipoEtiqueta $tipo = TipoEtiqueta::Geral): Etiqueta
    {
        return Etiqueta::query()->create(['nome' => $nome, 'cor' => '#8A8444', 'tipo' => $tipo, 'mostrar_em' => $mostrarEm, 'ativo' => true]);
    }

    public function test_lista_so_as_etiquetas_que_valem_para_o_tipo_de_registro(): void
    {
        $todas = $this->etiqueta('Todas');
        $soTarefa = $this->etiqueta('So tarefa', [MostrarEtiquetaEm::Tarefa->value]);
        $soProcesso = $this->etiqueta('So processo', [MostrarEtiquetaEm::Processo->value]);

        $this->assertEqualsCanonicalizing(
            [$todas->id, $soTarefa->id],
            Etiqueta::ativas(MostrarEtiquetaEm::Tarefa)->pluck('id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$todas->id, $soProcesso->id],
            Etiqueta::ativas(MostrarEtiquetaEm::Processo)->pluck('id')->all(),
        );
        $this->assertCount(3, Etiqueta::ativas());
    }

    public function test_recusa_etiqueta_que_nao_vale_para_o_registro(): void
    {
        $usuario = User::factory()->semDoisFatores()->create();
        $soProcesso = $this->etiqueta('So processo', [MostrarEtiquetaEm::Processo->value]);
        $tarefa = Tarefa::factory()->create(['criado_por' => $usuario->id]);

        $pedido = Request::create('/', 'POST', ['etiquetas' => [$soProcesso->id]]);
        $pedido->setUserResolver(fn () => $usuario);

        $this->expectException(ValidationException::class);
        Etiqueta::sincronizar($tarefa, $pedido);
    }

    public function test_administrador_cria_etiqueta_com_tipo_e_mostrar_em(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.listas.store', 'etiquetas'), [
            'nome' => 'Cível',
            'cor' => '#2E5C8A',
            'tipo' => TipoEtiqueta::Area->value,
            'mostrar_em' => [MostrarEtiquetaEm::Processo->value, MostrarEtiquetaEm::Tarefa->value],
        ])->assertSessionHasNoErrors();

        $etiqueta = Etiqueta::query()->where('nome', 'Cível')->firstOrFail();
        $this->assertSame(TipoEtiqueta::Area, $etiqueta->tipo);
        $this->assertEqualsCanonicalizing(['processo', 'tarefa'], $etiqueta->mostrar_em);
    }

    public function test_sem_marcacao_grava_todos_os_tipos(): void
    {
        $administrador = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($administrador)->post(route('configuracoes.listas.store', 'etiquetas'), [
            'nome' => 'Geral',
            'cor' => '#2E5C8A',
            'tipo' => TipoEtiqueta::Geral->value,
        ])->assertSessionHasNoErrors();

        $this->assertNull(Etiqueta::query()->where('nome', 'Geral')->firstOrFail()->mostrar_em);
    }
}
