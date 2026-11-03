<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoEtiqueta;
use App\Enums\TipoPessoa;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\TipoEmail;
use App\Models\TipoEndereco;
use App\Models\TipoTelefone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContatoFichaPessoaFisicaTest extends TestCase
{
    use RefreshDatabase;

    private User $advogado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function dados(array $extra = []): array
    {
        return [
            'tipo_pessoa' => TipoPessoa::Fisica->value,
            'nome' => 'Maria Teste',
            'ativo' => '1',
            'telefones' => [['tipo_telefone_id' => (string) TipoTelefone::query()->where('nome', 'Celular')->value('id'), 'numero' => '(21) 99876-5432', 'whatsapp' => '1', 'principal' => '1']],
            'emails' => [['tipo_email_id' => (string) TipoEmail::query()->where('nome', 'Pessoal')->value('id'), 'email' => 'maria@exemplo.test', 'principal' => '1']],
            'enderecos' => [['tipo_endereco_id' => (string) TipoEndereco::query()->where('nome', 'Comercial')->value('id'), 'cep' => '20000-000', 'logradouro' => 'Rua Primeiro de Março', 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Rio de Janeiro', 'uf' => 'rj', 'principal' => '1']],
            ...$extra,
        ];
    }

    public function test_grava_apelido_sites_redes_tipos_e_etiquetas(): void
    {
        $etiqueta = Etiqueta::query()->create(['nome' => 'Cliente antigo', 'cor' => '#8A8444', 'tipo' => TipoEtiqueta::Geral, 'mostrar_em' => null, 'ativo' => true]);

        $this->actingAs($this->advogado)->post(route('contatos.store'), $this->dados([
            'apelido' => 'Mari',
            'sites_redes' => ['https://exemplo.test/maria', '', '  @maria  '],
            'etiquetas' => [$etiqueta->id],
        ]))->assertSessionHasNoErrors();

        $contato = Contato::query()->sole();
        $this->assertSame('Mari', $contato->apelido);
        $this->assertSame(['https://exemplo.test/maria', '@maria'], $contato->sites_redes);
        $this->assertSame((int) TipoTelefone::query()->where('nome', 'Celular')->value('id'), (int) $contato->telefones->first()->tipo_telefone_id);
        $this->assertSame([$etiqueta->id], $contato->etiquetas()->pluck('etiquetas.id')->all());
    }

    public function test_esvaziar_a_lista_de_sites_limpa_os_gravados(): void
    {
        $contato = Contato::factory()->create(['tipo_pessoa' => TipoPessoa::Fisica, 'sites_redes' => ['https://exemplo.test']]);

        $this->actingAs($this->advogado)->put(route('contatos.update', $contato), $this->dados([
            'nome' => $contato->nome,
            'sites_redes' => [''],
        ]))->assertSessionHasNoErrors();

        $this->assertSame([], $contato->fresh()->sites_redes);
    }

    public function test_tipo_fora_da_lista_e_recusado(): void
    {
        $this->actingAs($this->advogado)->post(route('contatos.store'), $this->dados([
            'telefones' => [['tipo_telefone_id' => '999999', 'numero' => '(21) 99876-5432', 'principal' => '1']],
        ]))->assertSessionHasErrors('telefones.0.tipo_telefone_id');
    }

    public function test_tela_mostra_a_ordem_da_ficha_e_as_listas_configuraveis(): void
    {
        TipoEndereco::query()->create(['nome' => 'Vaio de teste', 'ativo' => true]);

        $html = $this->actingAs($this->advogado)->get(route('contatos.create'))->assertOk()->getContent();

        $ordem = [
            strpos($html, 'Rua / logradouro'),
            strpos($html, '>Cidade<'),
            strpos($html, '>Estado<'),
        ];
        $this->assertSame($ordem, collect($ordem)->sort()->values()->all());
        $this->assertStringContainsString('Adicionar site ou rede', $html);
        $this->assertStringContainsString('Vaio de teste', $html);
    }
}
