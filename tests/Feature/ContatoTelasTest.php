<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PerfilContato;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\ContatoTelefone;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Services\CadastroContatos;
use App\Support\NomeProprio;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

/**
 * Fase 3, bloco A: lista, ficha, cadastro e edição de contatos.
 */
class ContatoTelasTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    private User $advogado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dadosValidos(array $extra = []): array
    {
        return [
            'tipo_pessoa' => 'pf',
            'nome' => 'JOÃO DA SILVA SANTOS DE ALMEIDA',
            'cpf_cnpj' => '123.456.789-09',
            'ativo' => '1',
            'telefones' => [
                ['numero' => '(21) 99876-5432', 'descricao' => 'Pessoal', 'whatsapp' => '1', 'principal' => '0'],
                ['numero' => '(21) 3333-4444', 'descricao' => 'Trabalho', 'whatsapp' => '0', 'principal' => '1'],
            ],
            'emails' => [['email' => 'Joao@Exemplo.test', 'descricao' => '', 'principal' => '0']],
            'enderecos' => [
                ['cep' => '20000-000', 'logradouro' => 'Rua Primeiro de Março', 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Rio de Janeiro', 'uf' => 'rj', 'principal' => '0'],
                ['cep' => '', 'logradouro' => '', 'numero' => '', 'bairro' => '', 'cidade' => '', 'uf' => '', 'principal' => '0'],
            ],
            ...$extra,
        ];
    }

    public function test_nomes_sao_normalizados_conforme_o_tipo(): void
    {
        $this->assertSame('Tomás Ieker Costa', NomeProprio::normalizar('TOMÁS  IEKER COSTA', TipoPessoa::Fisica));
        $this->assertSame('João da Silva Santos de Almeida', NomeProprio::normalizar('JOÃO DA SILVA SANTOS DE ALMEIDA', TipoPessoa::Fisica));
        $this->assertSame('Ana-Maria D\'Ávila', NomeProprio::normalizar('ana-maria d\'ávila', TipoPessoa::Fisica));
        $this->assertSame('Djuric Advocacia Ltda', NomeProprio::normalizar('Djuric Advocacia Ltda', TipoPessoa::Juridica), 'Empresa fica como digitada (D53).');
    }

    public function test_cadastro_completo_grava_listas_e_normaliza(): void
    {
        $resposta = $this->actingAs($this->advogado)->post(route('contatos.store'), $this->dadosValidos());

        $contato = Contato::query()->sole();
        $resposta->assertRedirect(route('contatos.show', $contato));

        $this->assertSame('João da Silva Santos de Almeida', $contato->nome);
        $this->assertSame('12345678909', $contato->cpf_cnpj);
        $this->assertSame(PerfilContato::Contato, $contato->perfil);

        // O principal vem primeiro.
        $this->assertSame(['2133334444', '21998765432'], $contato->telefones->pluck('numero')->all());
        $this->assertTrue($contato->telefones->firstWhere('numero', '21998765432')->whatsapp);
        $this->assertSame('joao@exemplo.test', $contato->emailPrincipal());
        $this->assertCount(1, $contato->enderecos, 'A linha de endereço em branco é descartada.');
        $this->assertSame('20000000', $contato->enderecos->first()->cep);
        $this->assertSame('RJ', $contato->enderecos->first()->uf);
        $this->assertTrue($contato->enderecos->first()->principal, 'Sem marcação, o primeiro vira principal.');
    }

    public function test_cpf_invalido_repetido_ou_do_tamanho_errado_e_recusado(): void
    {
        $this->actingAs($this->advogado);

        $this->post(route('contatos.store'), $this->dadosValidos(['cpf_cnpj' => '123.456.789-00']))->assertSessionHasErrors('cpf_cnpj');
        $this->post(route('contatos.store'), $this->dadosValidos(['cpf_cnpj' => '12.345.678/0001-95']))->assertSessionHasErrors('cpf_cnpj');

        Contato::factory()->create(['cpf_cnpj' => '12345678909']);
        $this->post(route('contatos.store'), $this->dadosValidos())->assertSessionHasErrors('cpf_cnpj');

        $this->post(route('contatos.store'), $this->dadosValidos(['tipo_pessoa' => 'pj', 'nome' => 'Empresa exemplo LTDA', 'cpf_cnpj' => '12.345.678/0001-95']))
            ->assertSessionDoesntHaveErrors();
        $this->assertSame('Empresa exemplo LTDA', Contato::query()->where('cpf_cnpj', '12345678000195')->value('nome'));
    }

    public function test_contato_sem_documento_avisa_administradores_ate_o_preenchimento(): void
    {
        $this->actingAs($this->advogado)->post(route('contatos.store'), $this->dadosValidos(['cpf_cnpj' => '']));

        $contato = Contato::query()->sole();
        $aviso = $this->administrador->unreadNotifications()->sole();
        $this->assertSame(CadastroContatos::AVISO_SEM_DOCUMENTO, $aviso->data['tipo']);
        $this->assertSame($contato->id, $aviso->data['contato_id']);
        $this->assertSame(0, $this->advogado->notifications()->count());

        $this->put(route('contatos.update', $contato), $this->dadosValidos())->assertSessionDoesntHaveErrors();

        $this->assertSame(0, $this->administrador->unreadNotifications()->count());
        $this->assertNotNull(DatabaseNotification::query()->find($aviso->id)->read_at);
    }

    public function test_edicao_atualiza_inclui_e_exclui_itens_das_listas(): void
    {
        $this->actingAs($this->advogado)->post(route('contatos.store'), $this->dadosValidos());
        $contato = Contato::query()->sole();
        [$trabalho, $pessoal] = $contato->telefones->all();

        $this->put(route('contatos.update', $contato), $this->dadosValidos([
            'telefones' => [
                ['id' => $pessoal->id, 'numero' => '21998765432', 'descricao' => 'Celular', 'whatsapp' => '1', 'principal' => '1'],
                ['numero' => '11912345678', 'descricao' => 'Novo', 'whatsapp' => '0', 'principal' => '0'],
            ],
        ]))->assertSessionDoesntHaveErrors();

        $contato->refresh();
        $this->assertSame(['Celular', 'Novo'], $contato->telefones->pluck('descricao')->all());
        $this->assertSame($pessoal->id, $contato->telefonePrincipal()->id);

        $removido = ContatoTelefone::withTrashed()->find($trabalho->id);
        $this->assertTrue($removido->trashed());
        $this->assertSame('Removido na edição do contato.', $removido->motivo_exclusao);
    }

    public function test_obito_exige_responsavel_pelo_espolio_e_avisa_responsaveis(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $this->actingAs($this->advogado)->post(route('contatos.store'), $this->dadosValidos());
        $contato = Contato::query()->sole();

        $processo = Processo::factory()->create();
        $processo->responsaveis()->attach($this->advogado->id);
        $processo->vincularContato($contato, Qualificacao::query()->where('representa_cliente', true)->firstOrFail());

        $this->put(route('contatos.update', $contato), $this->dadosValidos(['data_obito' => '2026-10-01']))
            ->assertSessionHasErrors('responsavel_espolio_id');

        $this->put(route('contatos.update', $contato), $this->dadosValidos(['data_obito' => '2026-10-01', 'responsavel_espolio_nome' => 'MARIA DA SILVA']))
            ->assertSessionDoesntHaveErrors();

        $contato->refresh();
        $this->assertTrue($contato->falecido);
        $this->assertSame('Maria da Silva', $contato->responsavelEspolio->nome);

        $aviso = $this->advogado->notifications()->where('data->tipo', CadastroContatos::AVISO_OBITO)->sole();
        $this->assertStringContainsString('01/10/2026', $aviso->data['mensagem']);
    }

    public function test_lista_busca_sem_acento_por_documento_e_telefone(): void
    {
        $joao = Contato::factory()->create(['nome' => 'João Araújo', 'cpf_cnpj' => '12345678909']);
        $joao->telefones()->create(['numero' => '21998765432', 'principal' => true]);
        $cliente = Contato::factory()->cliente()->create(['nome' => 'Empresa Cliente']);
        Contato::factory()->create(['nome' => 'Outra Pessoa']);

        $this->actingAs($this->advogado);

        $this->get(route('contatos.index', ['q' => 'joao araujo']))->assertOk()->assertSee('João Araújo')->assertDontSee('Outra Pessoa');
        $this->get(route('contatos.index', ['q' => '456.789']))->assertSee('João Araújo')->assertDontSee('Outra Pessoa');
        $this->get(route('contatos.index', ['q' => '98765']))->assertSee('João Araújo')->assertDontSee('Outra Pessoa');

        $this->get(route('clientes.index'))->assertOk()->assertSee($cliente->nome)->assertDontSee('João Araújo');
    }

    public function test_indice_alfabetico_em_contatos_e_clientes(): void
    {
        Contato::factory()->create(['nome' => 'Érica Lima']);
        Contato::factory()->create(['nome' => 'Fábio Souza']);
        Contato::factory()->cliente()->create(['nome' => 'Empresa Cliente']);
        Contato::factory()->cliente()->create(['nome' => 'Zeta Cliente']);
        $numero = Contato::factory()->create(['nome' => '3M do Brasil']);

        $this->actingAs($this->administrador);

        $this->get(route('contatos.index', ['letra' => 'e']))->assertOk()
            ->assertSee('Érica Lima')->assertSee('Empresa Cliente')->assertDontSee('Fábio Souza')->assertDontSee($numero->nome);
        $this->get(route('contatos.index', ['letra' => '#']))->assertSee($numero->nome)->assertDontSee('Érica Lima');
        $this->get(route('clientes.index', ['letra' => 'e']))->assertOk()
            ->assertSee('Empresa Cliente')->assertDontSee('Érica Lima')->assertDontSee('Zeta Cliente');
        $this->get(route('contatos.index', ['letra' => 'ab']))->assertSessionHasErrors('letra');
    }

    public function test_busca_do_seletor_devolve_json(): void
    {
        Contato::factory()->create(['nome' => 'Construtora Ávila', 'tipo_pessoa' => TipoPessoa::Juridica, 'cpf_cnpj' => null]);
        Contato::factory()->create(['nome' => 'Ávila Pessoa']);

        $this->actingAs($this->advogado)
            ->getJson(route('contatos.buscar', ['q' => 'avila', 'tipo' => 'pj']))
            ->assertOk()
            ->assertJsonCount(1, 'resultados')
            ->assertJsonPath('resultados.0.nome', 'Construtora Ávila');
    }

    public function test_ficha_esconde_processo_privado_de_quem_nao_e_responsavel(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $contato = Contato::factory()->create();
        $cliente = Qualificacao::query()->where('representa_cliente', true)->firstOrFail();

        $publico = Processo::factory()->create(['tipo_acao' => 'Ação pública de cobrança']);
        $privado = Processo::factory()->create(['tipo_acao' => 'Ação sigilosa de família', 'nivel_acesso' => NivelAcesso::Privado]);
        $publico->vincularContato($contato, $cliente);
        $privado->vincularContato($contato, $cliente);

        $this->actingAs($this->advogado)->get(route('contatos.show', $contato))
            ->assertOk()->assertSee('Ação pública de cobrança')->assertDontSee('Ação sigilosa de família');

        $this->actingAs($this->administrador)->get(route('contatos.show', $contato))
            ->assertSee('Ação sigilosa de família');
    }

    public function test_so_administrador_e_advogado_principal_excluem_com_motivo(): void
    {
        $contato = Contato::factory()->create();

        $this->actingAs($this->advogado)->get(route('contatos.show', $contato))->assertDontSee('Excluir contato');
        $this->delete(route('contatos.destroy', $contato), ['motivo' => 'Duplicado'])->assertForbidden();

        $this->actingAs($this->administrador)->delete(route('contatos.destroy', $contato), ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->delete(route('contatos.destroy', $contato), ['motivo' => 'Duplicado'])->assertRedirect(route('contatos.index'));

        $this->assertSoftDeleted($contato);
        $this->assertSame('Duplicado', Contato::withTrashed()->find($contato->id)->motivo_exclusao);
    }

    public function test_telas_abrem_e_o_menu_aponta_para_elas(): void
    {
        $contato = Contato::factory()->create();

        $this->actingAs($this->advogado);
        $this->get(route('contatos.index'))->assertOk()->assertSee(route('clientes.index'));
        $this->get(route('contatos.create'))->assertOk()->assertSee('Informações complementares');
        $this->get(route('contatos.edit', $contato))->assertOk()->assertSee($contato->nome);
        $this->get(route('contatos.show', $contato))->assertOk();
    }
}
