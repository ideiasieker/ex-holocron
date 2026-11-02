<?php

namespace Tests\Feature;

use App\Jobs\ImportarAstreaJob;
use App\Models\Contato;
use App\Models\Feriado;
use App\Models\Processo;
use App\Models\User;
use App\Services\BancoHolocron;
use App\Services\EstadoImportacaoAstrea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BancoHolocronTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        @unlink(EstadoImportacaoAstrea::caminho());

        parent::tearDown();
    }

    public function test_exportacao_tem_um_arquivo_por_tabela_e_manifesto_sem_infraestrutura(): void
    {
        Contato::factory()->create();

        $caminho = app(BancoHolocron::class)->exportar();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($caminho) === true);

        $this->assertNotFalse($zip->locateName('contatos.jsonl'));
        $this->assertNotFalse($zip->locateName('manifesto.json'));
        $this->assertFalse($zip->locateName('cache.jsonl'));
        $this->assertFalse($zip->locateName('sessions.jsonl'));
        $this->assertFalse($zip->locateName('migrations.jsonl'));

        $manifesto = json_decode($zip->getFromName('manifesto.json'), true);
        $this->assertSame(1, $manifesto['tabelas']['contatos']);
        $zip->close();
        @unlink($caminho);
    }

    public function test_so_administrador_exporta_e_limpa(): void
    {
        $advogado = User::factory()->semDoisFatores()->create();

        $this->actingAs($advogado)->get(route('configuracoes.importacao-astrea.banco.exportar'))->assertForbidden();
        $this->actingAs($advogado)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'LIMPAR BANCO', 'backup' => '1',
        ])->assertForbidden();
    }

    public function test_limpeza_so_roda_com_confirmacao_exata_e_do_backup(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Contato::factory()->create();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'limpar', 'backup' => '1',
        ])->assertSessionHasErrors('confirmacao');

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'LIMPAR BANCO',
        ])->assertSessionHasErrors('backup');

        $this->assertSame(1, Contato::query()->count());
    }

    public function test_limpeza_apaga_dados_e_usuarios_mas_mantem_admin_e_configuracoes(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        User::factory()->semDoisFatores()->create();
        Contato::factory()->create();
        Processo::factory()->create();
        $feriado = Feriado::factory()->create();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'LIMPAR BANCO', 'backup' => '1',
        ])->assertRedirect(route('configuracoes.importacao-astrea.index'));

        $this->assertSame(0, Contato::query()->count());
        $this->assertSame(0, Processo::query()->count());
        $this->assertSame([$admin->id], User::query()->pluck('id')->all());
        $this->assertTrue(Feriado::query()->whereKey($feriado->id)->exists());
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('migrations'));
    }

    public function test_tela_inicial_funciona_depois_da_limpeza_do_banco(): void
    {
        $protegida = User::factory()->administrador()->semDoisFatores()->create(['email' => 'tomas@djuricadvocacia.com']);
        Processo::factory()->create();

        $this->actingAs($protegida)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'LIMPAR BANCO', 'backup' => '1',
        ])->assertRedirect();

        $this->actingAs($protegida->fresh())->get('/')->assertOk();
        $this->assertSame(5, DB::table('estados_prazo')->whereNotNull('codigo')->count());
    }

    public function test_conta_protegida_nunca_e_apagada_mesmo_quando_outro_administrador_limpa(): void
    {
        $protegida = User::factory()->semDoisFatores()->create(['email' => 'tomas@djuricadvocacia.com']);
        $executor = User::factory()->administrador()->semDoisFatores()->create();
        $outro = User::factory()->semDoisFatores()->create();

        $this->actingAs($executor)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'LIMPAR BANCO', 'backup' => '1',
        ])->assertRedirect();

        $this->assertEqualsCanonicalizing([$executor->id, $protegida->id], User::query()->pluck('id')->all());
        $this->assertFalse(User::query()->whereKey($outro->id)->exists());
    }

    public function test_envio_com_criar_usuarios_cria_os_novos_antes_de_enfileirar(): void
    {
        Queue::fake();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $caminho = sys_get_temp_dir().'/backup-total-'.uniqid().'.zip';
        $zip = new ZipArchive;
        $zip->open($caminho, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('BACKUP_TOTAL/Usuário.csv', "Login,Apelido,Contato,Perfil,Tipo,Status,Administrador\npessoa@exemplo.test,Pessoa,C9,Advogado com autonomia,Usuário,Ativo,Não\n");
        $zip->addFromString('BACKUP_TOTAL/Contatos.csv', "Código,Nome\nC9,Pessoa Teste\n");
        $zip->close();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.astrea.importar'), [
            'total' => new UploadedFile($caminho, 'BACKUP_TOTAL.zip', 'application/zip', null, true),
            'criar_usuarios' => '1',
            'senha_padrao' => 'Senha-forte-123',
            'senha_padrao_confirmacao' => 'Senha-forte-123',
        ])->assertRedirect(route('configuracoes.importacao-astrea.index'));

        $this->assertTrue(User::query()->where('email', 'pessoa@exemplo.test')->exists());
        Queue::assertPushed(ImportarAstreaJob::class);

        @unlink($caminho);
        Storage::disk('local')->deleteDirectory('importacoes-astrea');
    }

    public function test_criar_usuarios_exige_senha_e_confirmacao_iguais(): void
    {
        Queue::fake();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.astrea.importar'), [
            'total' => UploadedFile::fake()->create('BACKUP_TOTAL.zip', 10, 'application/zip'),
            'criar_usuarios' => '1',
            'senha_padrao' => 'Senha-forte-123',
            'senha_padrao_confirmacao' => 'outra',
        ])->assertSessionHasErrors('senha_padrao_confirmacao');

        Queue::assertNotPushed(AppJobsImportarAstreaJob::class);
    }

    public function test_importacao_do_astrea_enfileira_e_bloqueia_nova_enquanto_roda(): void
    {
        Queue::fake();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.astrea.importar'), [
            'total' => UploadedFile::fake()->create('BACKUP_TOTAL.zip', 10, 'application/zip'),
            'diferenciais' => [UploadedFile::fake()->create('BACKUP_DIFF_2.zip', 10, 'application/zip')],
        ])->assertRedirect(route('configuracoes.importacao-astrea.index'));

        $this->assertSame(EstadoImportacaoAstrea::EM_FILA, EstadoImportacaoAstrea::ler()['status']);
        Queue::assertPushed(ImportarAstreaJob::class);

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.astrea.importar'), [
            'total' => UploadedFile::fake()->create('BACKUP_TOTAL.zip', 10, 'application/zip'),
        ])->assertSessionHasErrors('astrea');

        $this->actingAs($admin)->post(route('configuracoes.importacao-astrea.banco.limpar'), [
            'confirmacao' => 'LIMPAR BANCO', 'backup' => '1',
        ])->assertSessionHasErrors('limpeza');

        Storage::disk('local')->deleteDirectory('importacoes-astrea');
    }
}
