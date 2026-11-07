<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\User;
use App\Services\CadastroContatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class NomesDuplicadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_ve_o_relatorio_com_nomes_repetidos(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Contato::factory()->create(['nome' => 'João da Silva', 'cpf_cnpj' => null]);
        Contato::factory()->create(['nome' => 'JOAO DA SILVA', 'cpf_cnpj' => '12345678909']);
        Contato::factory()->create(['nome' => 'Outra Pessoa']);

        $this->actingAs($admin)->get(route('configuracoes.nomes_duplicados'))
            ->assertOk()
            ->assertSee('Contatos (1)')
            ->assertSee('sem CPF/CNPJ');
    }

    public function test_advogado_nao_acessa_o_relatorio(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('configuracoes.nomes_duplicados'))->assertForbidden();
    }

    public function test_criar_contato_com_nome_repetido_avisa_o_administrador(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Contato::factory()->create(['nome' => 'Maria Souza', 'cpf_cnpj' => null]);
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->actingAs($advogado);

        app(CadastroContatos::class)->criar([
            'nome' => 'MARIA SOUZA', 'tipo_pessoa' => TipoPessoa::Fisica->value, 'perfil' => PerfilContato::Cliente->value,
        ]);

        $this->assertTrue(DatabaseNotification::query()->where('notifiable_id', $admin->id)->where('data->tipo', 'nome_duplicado')->exists());
    }
}
