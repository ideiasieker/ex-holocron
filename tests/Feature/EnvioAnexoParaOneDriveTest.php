<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AcessoArquivos;
use App\Services\OneDrive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery\MockInterface;
use Tests\TestCase;

class EnvioAnexoParaOneDriveTest extends TestCase
{
    use RefreshDatabase;

    public function test_arquivo_vai_para_pasta_permitida_e_volta_com_o_id(): void
    {
        $usuario = $this->entrarComDoisFatores(User::factory()->administrador()->comDoisFatores()->create());

        $this->mock(AcessoArquivos::class, function (MockInterface $mock): void {
            $mock->shouldReceive('caminho')->with(\Mockery::any(), 'pasta-liberada')->andReturn([['id' => 'pasta-liberada', 'name' => 'Processos']]);
        });
        $this->mock(OneDrive::class, function (MockInterface $mock): void {
            $mock->shouldReceive('enviarArquivo')->with('pasta-liberada', 'contrato.pdf', 'conteudo')->once()->andReturn(['id' => 'novo-id', 'name' => 'contrato.pdf']);
        });

        $this->postJson(route('mensagens.email.anexos.enviar'), [
            'pasta' => 'pasta-liberada',
            'arquivo' => UploadedFile::fake()->createWithContent('contrato.pdf', 'conteudo'),
        ])->assertOk()->assertJson(['id' => 'novo-id', 'nome' => 'contrato.pdf']);
    }

    public function test_pasta_sem_permissao_nao_recebe_arquivo(): void
    {
        $this->entrarComDoisFatores(User::factory()->comDoisFatores()->create());

        $this->mock(AcessoArquivos::class, function (MockInterface $mock): void {
            $mock->shouldReceive('caminho')->andReturn(null);
        });
        $this->mock(OneDrive::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('enviarArquivo');
        });

        $this->postJson(route('mensagens.email.anexos.enviar'), [
            'pasta' => 'pasta-fechada',
            'arquivo' => UploadedFile::fake()->createWithContent('a.pdf', 'x'),
        ])->assertForbidden();
    }
}
