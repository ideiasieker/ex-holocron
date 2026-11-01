<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\CaixaEmail;
use App\Models\EnderecoEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaixaEmailTelaTest extends TestCase
{
    use RefreshDatabase;

    private function dadosCaixa(array $extra = []): array
    {
        return array_merge([
            'nome' => 'Contato', 'endereco' => 'Contato@Djuric.com.br', 'imap_servidor' => 'imap.hostinger.com', 'imap_porta' => 993,
            'smtp_servidor' => 'smtp.hostinger.com', 'smtp_porta' => 465, 'login' => 'contato@djuric.com.br',
            'senha' => 'senha-forte-de-teste', 'seguranca' => 'ssl', 'ativo' => 1,
        ], $extra);
    }

    public function test_administrador_cadastra_caixa_e_a_senha_fica_criptografada(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();

        $this->actingAs($admin)->post(route('configuracoes.caixas-email.caixas.store'), $this->dadosCaixa())->assertRedirect();

        $caixa = CaixaEmail::query()->sole();
        $this->assertSame('contato@djuric.com.br', $caixa->endereco);
        $this->assertSame('senha-forte-de-teste', $caixa->senha);
        $this->assertStringNotContainsString('senha-forte-de-teste', (string) \DB::table('caixas_email')->value('senha'));
    }

    public function test_edicao_sem_senha_mantem_a_senha_atual(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $this->actingAs($admin)->post(route('configuracoes.caixas-email.caixas.store'), $this->dadosCaixa());
        $caixa = CaixaEmail::query()->sole();

        $this->actingAs($admin)->put(route('configuracoes.caixas-email.caixas.update', $caixa), $this->dadosCaixa(['senha' => '', 'nome' => 'Contato 2']))->assertRedirect();

        $this->assertSame('Contato 2', $caixa->fresh()->nome);
        $this->assertSame('senha-forte-de-teste', $caixa->fresh()->senha);
    }

    public function test_alias_fica_ligado_a_um_usuario(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        $ana = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->actingAs($admin)->post(route('configuracoes.caixas-email.caixas.store'), $this->dadosCaixa());
        $caixa = CaixaEmail::query()->sole();

        $this->actingAs($admin)->post(route('configuracoes.caixas-email.aliases.store'), [
            'caixa_id' => $caixa->id, 'endereco' => 'ANA@djuric.com.br', 'nome_exibicao' => 'Ana Lima', 'usuario_id' => $ana->id,
        ])->assertRedirect();

        $alias = EnderecoEmail::query()->sole();
        $this->assertSame('ana@djuric.com.br', $alias->endereco);
        $this->assertSame($ana->id, $alias->usuario_id);
    }

    public function test_advogado_nao_acessa_a_tela_de_caixas(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.caixas-email.index'))->assertForbidden();
    }
}
