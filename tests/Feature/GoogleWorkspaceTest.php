<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\ConexaoGoogle;
use App\Models\User;
use App\Services\GoogleWorkspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleWorkspaceTest extends TestCase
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
    }

    private function falsoGoogle(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'acesso-1', 'refresh_token' => 'renovacao-1', 'expires_in' => 3600]),
            'openidconnect.googleapis.com/v1/userinfo' => Http::response(['email' => 'escritorio@djuricadvocacia.com.br']),
            'www.googleapis.com/drive/v3/files*' => Http::response(['id' => 'PASTA-BACKUP']),
            'www.googleapis.com/upload/drive/v3/files*' => Http::response(['id' => 'ARQ-1', 'name' => 'contrato.pdf']),
            'www.googleapis.com/calendar/v3/*' => Http::response(['hangoutLink' => 'https://meet.google.com/abc-defg-hij']),
        ]);
    }

    public function test_administrador_conecta_pela_volta_do_google_e_o_token_fica_criptografado(): void
    {
        $this->falsoGoogle();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->withSession(['google_estado' => 'ESTADO'])
            ->get(route('configuracoes.google.retorno', ['state' => 'ESTADO', 'code' => 'CODIGO']))
            ->assertRedirect();

        $conexao = ConexaoGoogle::atual();
        $this->assertSame('escritorio@djuricadvocacia.com.br', $conexao->conta_email);
        $this->assertSame('renovacao-1', $conexao->refresh_token);
        $this->assertStringNotContainsString('renovacao-1', (string) \DB::table('conexoes_google')->value('refresh_token'));
    }

    public function test_estado_que_nao_confere_nao_conecta(): void
    {
        $this->falsoGoogle();
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->withSession(['google_estado' => 'ESTADO'])
            ->get(route('configuracoes.google.retorno', ['state' => 'OUTRO', 'code' => 'CODIGO']))
            ->assertSessionHasErrors('google');

        $this->assertNull(ConexaoGoogle::atual());
    }

    public function test_cria_pasta_de_backup_envia_arquivo_e_cria_reuniao_com_meet(): void
    {
        $this->falsoGoogle();
        ConexaoGoogle::query()->create(['conta_email' => 'escritorio@djuricadvocacia.com.br', 'refresh_token' => 'renovacao-1', 'access_token' => 'acesso-1', 'expira_em' => now()->addHour()]);
        $google = app(GoogleWorkspace::class);

        $pasta = $google->pastaDeBackup();
        $this->assertSame('PASTA-BACKUP', $pasta);

        $arquivo = $google->enviarArquivo($pasta, 'contrato.pdf', 'conteudo', 'application/pdf');
        $this->assertSame('ARQ-1', $arquivo['id']);

        $link = $google->criarReuniao('Audiência', now()->addDay(), now()->addDay()->addHour(), ['cliente@exemplo.com']);
        $this->assertSame('https://meet.google.com/abc-defg-hij', $link);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'uploadType=multipart') && str_contains($req->body(), 'contrato.pdf'));
        Http::assertSent(fn ($req) => str_contains($req->url(), 'conferenceDataVersion=1') && str_contains($req->body(), 'hangoutsMeet'));
    }

    public function test_advogado_nao_conecta_a_conta_google(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.google.conectar'))->assertForbidden();
    }
}
