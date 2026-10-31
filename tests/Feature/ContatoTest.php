<?php

namespace Tests\Feature;

use App\Enums\AcaoAuditoria;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\LogAuditoria;
use App\Models\Qualificacao;
use App\Models\Tratamento;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContatoTest extends TestCase
{
    use RefreshDatabase;

    public function test_contato_nasce_como_contato_com_codigo_publico_e_auditoria(): void
    {
        $contato = Contato::factory()->create();

        $this->assertSame(PerfilContato::Contato, $contato->fresh()->perfil);
        $this->assertTrue(Str::isUuid($contato->codigo_publico));
        $this->assertSame('codigo_publico', $contato->getRouteKeyName());
        $this->assertTrue(
            LogAuditoria::query()->where('acao', AcaoAuditoria::Criar)->where('entidade', 'contatos')->where('entidade_id', $contato->id)->exists(),
        );
    }

    public function test_cpf_e_cnpj_sao_guardados_so_com_digitos(): void
    {
        $pessoa = Contato::factory()->create(['cpf_cnpj' => '123.456.789-09']);
        $empresa = Contato::factory()->pessoaJuridica()->create(['cpf_cnpj' => '12.345.678/0001-95']);

        $this->assertSame('12345678909', $pessoa->cpf_cnpj);
        $this->assertSame('12345678000195', $empresa->cpf_cnpj);
        $this->assertSame(TipoPessoa::Juridica, $empresa->tipo_pessoa);
    }

    public function test_cpf_ou_cnpj_nao_se_repete(): void
    {
        Contato::factory()->create(['cpf_cnpj' => '123.456.789-09']);

        $this->expectException(QueryException::class);

        Contato::factory()->create(['cpf_cnpj' => '12345678909']);
    }

    public function test_cpf_ou_cnpj_e_opcional(): void
    {
        $primeiro = Contato::factory()->semDocumento()->create();
        $segundo = Contato::factory()->semDocumento()->create(['cpf_cnpj' => '']);

        $this->assertNull($primeiro->cpf_cnpj);
        $this->assertNull($segundo->cpf_cnpj);
    }

    public function test_busca_por_nome_ignora_acentos_e_maiusculas(): void
    {
        $contato = Contato::factory()->create(['nome' => 'João Ávila']);
        $empresa = Contato::factory()->pessoaJuridica()->create(['nome' => 'Construtora Ltda', 'nome_fantasia' => 'Obras São Jorge']);

        $this->assertTrue(Contato::pesquisar('joao avila')->whereKey($contato->id)->exists());
        $this->assertTrue(Contato::pesquisar('SAO JORGE')->whereKey($empresa->id)->exists());
    }

    public function test_pessoa_de_contato_da_empresa_e_indicacao(): void
    {
        $empresa = Contato::factory()->pessoaJuridica()->create();
        $indicador = Contato::factory()->create();
        $pessoa = Contato::factory()->create([
            'pessoa_juridica_id' => $empresa->id,
            'indicado_por_id' => $indicador->id,
        ]);

        $this->assertTrue($empresa->pessoasDeContato->contains($pessoa));
        $this->assertTrue($pessoa->indicadoPor->is($indicador));
    }

    public function test_tratamento_vem_da_lista_cadastrada(): void
    {
        $tratamento = Tratamento::factory()->create(['nome' => 'Dra.']);
        $contato = Contato::factory()->create(['tratamento_id' => $tratamento->id]);

        $this->assertSame('Dra.', $contato->tratamento->nome);
    }

    public function test_exclusao_e_logica_com_motivo(): void
    {
        $contato = Contato::factory()->create();

        $contato->excluir('Cadastro duplicado');

        $this->assertSoftDeleted($contato);
        $this->assertSame('Cadastro duplicado', Contato::withTrashed()->find($contato->id)->motivo_exclusao);
    }

    public function test_qualificacoes_iniciais_e_seeder_idempotente(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $this->seed(QualificacoesSeeder::class);

        $this->assertSame(30, Qualificacao::query()->count());
        $this->assertSame('passivo', Qualificacao::pesquisar('reu')->sole()->polo->value);
        $this->assertSame(['Cliente'], Qualificacao::query()->where('representa_cliente', true)->pluck('nome')->all());
        $this->assertTrue(Qualificacao::pesquisar('parte contraria')->exists());
    }
}
