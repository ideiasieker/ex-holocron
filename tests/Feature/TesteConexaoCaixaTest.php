<?php

namespace Tests\Feature;

use App\Models\CaixaEmail;
use App\Models\User;
use App\Services\Email\ClienteImap;
use App\Services\Email\EnvioEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TesteConexaoCaixaTest extends TestCase
{
    use RefreshDatabase;

    public function test_teste_mostra_sucesso_quando_imap_e_smtp_conectam(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $caixa = CaixaEmail::query()->create([
            'nome' => 'Contato', 'endereco' => 'contato@djuric.test', 'imap_servidor' => 'imap.test', 'imap_porta' => 993,
            'smtp_servidor' => 'smtp.test', 'smtp_porta' => 465, 'seguranca' => 'ssl', 'login' => 'contato@djuric.test', 'senha' => 'x', 'ativo' => true,
        ]);

        $this->mock(ClienteImap::class, fn ($m) => $m->shouldReceive('testarConexao')->once()->andReturnNull());
        $this->mock(EnvioEmail::class, fn ($m) => $m->shouldReceive('testarSmtp')->once()->andReturnNull());

        $this->actingAs($admin)->post(route('configuracoes.caixas-email.caixas.testar', $caixa))
            ->assertRedirect()->assertSessionHas('status');
    }

    public function test_teste_mostra_o_erro_de_cada_lado(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $caixa = CaixaEmail::query()->create([
            'nome' => 'Contato', 'endereco' => 'contato@djuric.test', 'imap_servidor' => 'imap.test', 'imap_porta' => 993,
            'smtp_servidor' => 'smtp.test', 'smtp_porta' => 465, 'seguranca' => 'ssl', 'login' => 'contato@djuric.test', 'senha' => 'x', 'ativo' => true,
        ]);

        $this->mock(ClienteImap::class, fn ($m) => $m->shouldReceive('testarConexao')->once()->andReturn('IMAP: senha recusada'));
        $this->mock(EnvioEmail::class, fn ($m) => $m->shouldReceive('testarSmtp')->once()->andReturn('SMTP: sem resposta'));

        $this->actingAs($admin)->post(route('configuracoes.caixas-email.caixas.testar', $caixa))
            ->assertSessionHasErrors('teste');
    }
}
