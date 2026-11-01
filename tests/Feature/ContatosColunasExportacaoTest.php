<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContatosColunasExportacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_exibe_so_as_colunas_escolhidas_e_exporta_csv_com_elas(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        Contato::factory()->create(['nome' => 'Contato Exemplo']);

        $this->actingAs($usuario)->get(route('contatos.index', ['colunas' => ['documento']]))
            ->assertOk()
            ->assertSee('CPF/CNPJ')
            ->assertDontSee('>E-mail<', false);

        $resposta = $this->actingAs($usuario)->get(route('contatos.index', ['formato' => 'csv', 'colunas' => ['documento', 'telefone']]));
        $resposta->assertOk();
        $resposta->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Nome;CPF/CNPJ;Telefone', $resposta->streamedContent());
    }

    public function test_recusa_coluna_desconhecida(): void
    {
        $usuario = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($usuario)->get(route('contatos.index', ['colunas' => ['senha']]))->assertSessionHasErrors('colunas.0');
    }
}
