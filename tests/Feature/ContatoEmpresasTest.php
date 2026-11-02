<?php

namespace Tests\Feature;

use App\Models\Contato;
use App\Services\CadastroContatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContatoEmpresasTest extends TestCase
{
    use RefreshDatabase;

    public function test_contato_pode_estar_em_mais_de_uma_empresa_com_a_primeira_como_principal(): void
    {
        $pessoa = Contato::factory()->create();
        $empresaA = Contato::factory()->pessoaJuridica()->create();
        $empresaB = Contato::factory()->pessoaJuridica()->create();

        app(CadastroContatos::class)->atualizar($pessoa, ['empresas' => [$empresaB->id, $empresaA->id, $empresaB->id]]);

        $this->assertSame([$empresaB->id, $empresaA->id], $pessoa->fresh()->empresas->pluck('id')->all());
        $this->assertSame($empresaB->id, $pessoa->fresh()->pessoa_juridica_id);
        $this->assertTrue((bool) $pessoa->fresh()->empresas->firstWhere('id', $empresaB->id)->pivot->principal);
        $this->assertFalse((bool) $pessoa->fresh()->empresas->firstWhere('id', $empresaA->id)->pivot->principal);
        $this->assertTrue($empresaA->pessoasDeContato->contains($pessoa));
        $this->assertTrue($empresaB->pessoasDeContato->contains($pessoa));
    }

    public function test_envio_sem_empresas_nao_apaga_as_ligacoes_atuais(): void
    {
        $pessoa = Contato::factory()->create();
        $empresa = Contato::factory()->pessoaJuridica()->create();
        app(CadastroContatos::class)->atualizar($pessoa, ['empresas' => [$empresa->id]]);

        app(CadastroContatos::class)->atualizar($pessoa->fresh(), ['nome' => 'Nome novo']);

        $this->assertSame([$empresa->id], $pessoa->fresh()->empresas->pluck('id')->all());
    }

    public function test_remover_empresa_da_lista_desfaz_a_ligacao(): void
    {
        $pessoa = Contato::factory()->create();
        $empresaA = Contato::factory()->pessoaJuridica()->create();
        $empresaB = Contato::factory()->pessoaJuridica()->create();
        app(CadastroContatos::class)->atualizar($pessoa, ['empresas' => [$empresaA->id, $empresaB->id]]);

        app(CadastroContatos::class)->atualizar($pessoa->fresh(), ['empresas' => [$empresaB->id]]);

        $this->assertSame([$empresaB->id], $pessoa->fresh()->empresas->pluck('id')->all());
        $this->assertSame($empresaB->id, $pessoa->fresh()->pessoa_juridica_id);
        $this->assertSame(1, DB::table('contato_empresa')->where('contato_id', $pessoa->id)->count());
    }

    public function test_pessoa_juridica_nao_tem_empresa(): void
    {
        $empresaMae = Contato::factory()->pessoaJuridica()->create();
        $empresa = Contato::factory()->pessoaJuridica()->create();

        app(CadastroContatos::class)->atualizar($empresaMae, ['empresas' => [$empresa->id]]);

        $this->assertCount(0, $empresaMae->fresh()->empresas);
        $this->assertNull($empresaMae->fresh()->pessoa_juridica_id);
    }
}
