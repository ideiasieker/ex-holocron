<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\User;
use App\Services\CadastroContatos;
use App\Services\Processos;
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

        $this->actingAs($admin)->get(route('relatorios.nomes_duplicados'))
            ->assertOk()
            ->assertSee('Contatos (1)')
            ->assertSee('sem CPF/CNPJ');
    }

    public function test_advogado_nao_acessa_o_relatorio(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->get(route('relatorios.nomes_duplicados'))->assertForbidden();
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

    public function test_editar_nome_de_contato_para_um_repetido_avisa_o_administrador(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Contato::factory()->create(['nome' => 'Carlos Dias', 'cpf_cnpj' => null]);
        $outro = Contato::factory()->create(['nome' => 'Outro Nome', 'cpf_cnpj' => null]);

        app(CadastroContatos::class)->atualizar($outro, ['nome' => 'CARLOS DIAS']);

        $this->assertTrue(DatabaseNotification::query()->where('notifiable_id', $admin->id)->where('data->tipo', 'nome_duplicado')->exists());
    }

    public function test_editar_titulo_de_processo_para_um_repetido_avisa_o_administrador(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Processo::factory()->create(['titulo' => 'Silva x Souza']);
        $processo = Processo::factory()->create(['titulo' => 'Outro']);

        app(Processos::class)->atualizar($processo, ['titulo' => 'silva x souza'], [], $admin);

        $this->assertTrue(DatabaseNotification::query()->where('notifiable_id', $admin->id)->where('data->tipo', 'nome_duplicado')->exists());
    }

    public function test_nomes_parecidos_por_preposicao_ou_ordem_entram_no_relatorio(): void
    {
        $admin = User::factory()->administrador()->semDoisFatores()->create();
        Contato::factory()->create(['nome' => 'Maria de Souza', 'cpf_cnpj' => null]);
        Contato::factory()->create(['nome' => 'Souza Maria', 'cpf_cnpj' => null]);
        Contato::factory()->create(['nome' => 'José Almeida', 'cpf_cnpj' => null]);

        $this->actingAs($admin)->get(route('relatorios.nomes_duplicados'))
            ->assertOk()
            ->assertSee('Contatos (1)')
            ->assertSee('Souza Maria');
    }
}
