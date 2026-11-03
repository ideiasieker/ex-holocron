<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Models\Contato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContatoDadosJuridicosTest extends TestCase
{
    use RefreshDatabase;

    public function test_grava_inscricoes_optante_pelo_simples_e_cargo(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->post(route('contatos.store'), [
            'tipo_pessoa' => 'pj',
            'nome' => 'Padaria Estrela Ltda',
            'cpf_cnpj' => '11.222.333/0001-81',
            'inscricao_estadual' => '123.456.789.000',
            'inscricao_municipal' => '98765',
            'optante_simples' => 'sim',
            'cargo' => 'Sócio administrador',
            'ativo' => '1',
        ])->assertSessionHasNoErrors();

        $contato = Contato::query()->sole();
        $this->assertSame('123.456.789.000', $contato->inscricao_estadual);
        $this->assertSame('98765', $contato->inscricao_municipal);
        $this->assertSame('sim', $contato->optante_simples);
        $this->assertSame('Sócio administrador', $contato->cargo);
    }

    public function test_optante_pelo_simples_so_aceita_sim_ou_nao(): void
    {
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);

        $this->actingAs($advogado)->post(route('contatos.store'), [
            'tipo_pessoa' => 'pj',
            'nome' => 'Empresa Teste Ltda',
            'optante_simples' => 'talvez',
            'ativo' => '1',
        ])->assertSessionHasErrors('optante_simples');
    }
}
