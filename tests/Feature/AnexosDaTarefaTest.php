<?php

namespace Tests\Feature;

use App\Models\ListaTarefa;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery\MockInterface;
use Tests\TestCase;

class AnexosDaTarefaTest extends TestCase
{
    use RefreshDatabase;

    public function test_anexo_vai_para_a_pasta_anexos_da_tarefa_e_cria_as_pastas_se_faltarem(): void
    {
        $admin = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        $processo = Processo::factory()->create();
        $tarefa = Tarefa::query()->create([
            'descricao' => 'Tarefa com anexo', 'data' => '2026-11-10', 'processo_id' => $processo->id,
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'situacao' => 'pendente', 'prioridade' => 'media', 'criado_por' => $admin->id,
        ]);

        $this->mock(PastasOneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('pastaDoProcesso')->andReturn(new PastaOneDrive(['item_id' => 'raiz-processo']));
        });
        $this->mock(OneDrive::class, function (MockInterface $mock) use ($tarefa): void {
            $mock->shouldReceive('garantirPasta')->with('raiz-processo', 'Tarefa '.$tarefa->id)->once()->andReturn(['id' => 'pasta-tarefa']);
            $mock->shouldReceive('garantirPasta')->with('pasta-tarefa', 'Anexos')->once()->andReturn(['id' => 'pasta-anexos']);
            $mock->shouldReceive('enviarArquivo')->with('pasta-anexos', 'contrato.pdf', 'conteudo')->once()->andReturn(['id' => 'x']);
        });

        $this->post(route('tarefas.anexos.store', $tarefa), [
            'arquivo' => UploadedFile::fake()->createWithContent('contrato.pdf', 'conteudo'),
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_tarefa_sem_processo_nao_recebe_anexo(): void
    {
        $admin = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        $tarefa = Tarefa::query()->create([
            'descricao' => 'Tarefa sem processo', 'data' => '2026-11-10',
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'situacao' => 'pendente', 'prioridade' => 'media', 'criado_por' => $admin->id,
        ]);

        $this->post(route('tarefas.anexos.store', $tarefa), [
            'arquivo' => UploadedFile::fake()->createWithContent('a.pdf', 'x'),
        ])->assertSessionHasErrors('arquivo', null, 'anexo');
    }

    public function test_anexo_existente_do_onedrive_e_copiado_para_a_pasta_de_anexos(): void
    {
        $admin = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());
        $processo = Processo::factory()->create();
        $tarefa = Tarefa::query()->create([
            'descricao' => 'Tarefa com anexo existente', 'data' => '2026-11-10', 'processo_id' => $processo->id,
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'situacao' => 'pendente', 'prioridade' => 'media', 'criado_por' => $admin->id,
        ]);

        $this->mock(PastasOneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('pastaDoProcesso')->andReturn(new PastaOneDrive(['item_id' => 'raiz-processo']));
        });
        $this->mock(OneDrive::class, function (MockInterface $mock) use ($tarefa): void {
            $mock->shouldReceive('dados')->with('arq-1')->andReturn(['id' => 'arq-1', 'name' => 'peticao.pdf', 'parentReference' => ['id' => 'pasta-x']]);
            $mock->shouldReceive('garantirPasta')->with('raiz-processo', 'Tarefa '.$tarefa->id)->once()->andReturn(['id' => 'pasta-tarefa']);
            $mock->shouldReceive('garantirPasta')->with('pasta-tarefa', 'Anexos')->once()->andReturn(['id' => 'pasta-anexos']);
            $mock->shouldReceive('copiar')->with('arq-1', 'pasta-anexos')->once()->andReturn(['id' => 'copia']);
        });

        $this->post(route('tarefas.anexos.onedrive', $tarefa), ['anexos_onedrive' => ['arq-1']])
            ->assertSessionHasNoErrors()->assertRedirect();
    }
}
