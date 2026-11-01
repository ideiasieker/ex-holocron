<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\ConexaoGoogle;
use App\Models\User;
use App\Services\BackupBanco;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BackupBancoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.client_id' => 'id-de-teste',
            'services.google.client_secret' => 'segredo-de-teste',
            'services.google.redirect_uri' => 'https://holocron-dev.djuricadvocacia.com.br/configuracoes/integracoes/google/retorno',
        ]);
        ConexaoGoogle::query()->create(['conta_email' => 'escritorio@djuricadvocacia.com.br', 'refresh_token' => 'r', 'access_token' => 'a', 'expira_em' => now()->addHour(), 'pasta_backup_id' => 'PASTA']);
    }

    public function test_backup_gera_arquivo_compactado_e_envia_ao_drive(): void
    {
        $banco = tempnam(sys_get_temp_dir(), 'bancoteste').'.sqlite';
        file_put_contents($banco, 'conteudo do banco de teste');
        config(['database.connections.sqlite.database' => $banco]);
        config(['database.default' => 'sqlite']);

        Http::fake(['www.googleapis.com/upload/drive/v3/files*' => Http::response(['id' => 'ARQ', 'name' => 'x.sql.gz'])]);

        $nome = app(BackupBanco::class)->executar();

        $this->assertStringEndsWith('.sqlite.gz', $nome);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'uploadType=multipart') && str_contains($req->body(), $nome));
        unlink($banco);
    }

    public function test_administrador_dispara_backup_pelo_botao(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $banco = tempnam(sys_get_temp_dir(), 'bancoteste').'.sqlite';
        file_put_contents($banco, 'x');
        config(['database.connections.sqlite.database' => $banco, 'database.default' => 'sqlite']);
        Http::fake(['www.googleapis.com/upload/drive/v3/files*' => Http::response(['id' => 'ARQ'])]);

        $this->actingAs($admin)->post(route('configuracoes.google.backup'))->assertSessionHas('status');
        unlink($banco);
    }

    public function test_advogado_nao_dispara_backup(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->post(route('configuracoes.google.backup'))->assertForbidden();
    }
}
