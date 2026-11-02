<?php

namespace Tests\Feature;

use App\Enums\NivelAcesso;
use App\Enums\Perfil;
use App\Enums\PrioridadeTarefa;
use App\Models\Contato;
use App\Models\ListaTarefa;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\Qualificacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\BuscaGlobal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscaResultadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_sugestoes_comecam_no_segundo_caractere_e_seguem_o_formato_tipo_titulo_cliente(): void
    {
        $this->entrarComDoisFatores();
        Contato::factory()->create(['nome' => 'João Ávila']);

        $this->getJson(route('busca', ['q' => 'j']))->assertOk()->assertExactJson(['termo' => 'j', 'itens' => []]);

        $itens = $this->getJson(route('busca', ['q' => 'JOAO AVI']))->assertOk()->json('itens');

        $this->assertSame(['tipo' => 'Contato', 'titulo' => 'João Ávila', 'cliente' => '—', 'url' => route('contatos.show', Contato::query()->first())], $itens[0]);
    }

    public function test_termo_com_letras_nao_casa_contato_pelos_digitos_do_cpf_cnpj(): void
    {
        $this->entrarComDoisFatores();
        Contato::factory()->create(['nome' => 'Booking Brasil', 'cpf_cnpj' => '12.100.000/0001-00']);

        $itens = $this->getJson(route('busca', ['q' => 'N100']))->json('itens');

        $this->assertSame([], array_values(array_filter($itens, fn (array $i): bool => $i['tipo'] === 'Contato')));
    }

    public function test_processo_mostra_acao_e_todos_os_clientes(): void
    {
        $this->entrarComDoisFatores();
        $processo = $this->processoComClientes('Danos Morais e Materiais', ['Tomás Ieker Costa', 'Maria Souza']);

        $itens = $this->getJson(route('busca', ['q' => 'danos morais']))->json('itens');

        $this->assertSame('Processo', $itens[0]['tipo']);
        $this->assertSame('Danos Morais e Materiais', $itens[0]['titulo']);
        $this->assertSame('Tomás Ieker Costa, Maria Souza', $itens[0]['cliente']);
        $this->assertSame(route('processos.show', $processo), $itens[0]['url']);
    }

    public function test_busca_acha_processo_pelo_cliente_e_pelo_numero(): void
    {
        $this->entrarComDoisFatores();
        $processo = $this->processoComClientes('Cobrança', ['Construtora Horizonte']);

        $porCliente = $this->getJson(route('busca', ['q' => 'horizonte']))->json('itens');
        $porNumero = $this->getJson(route('busca', ['q' => substr($processo->numeroCnjFormatado(), 0, 9)]))->json('itens');

        $this->assertContains('Cobrança', array_column(array_filter($porCliente, fn (array $i): bool => $i['tipo'] === 'Processo'), 'titulo'));
        $this->assertContains('Cobrança', array_column(array_filter($porNumero, fn (array $i): bool => $i['tipo'] === 'Processo'), 'titulo'));
    }

    public function test_tarefa_e_encontrada_pelo_nome_do_cliente_do_processo(): void
    {
        $this->entrarComDoisFatores();
        $processo = $this->processoComClientes('Cobrança', ['Tomás Ieker Costa']);
        Tarefa::factory()->create([
            'descricao' => 'Revisar petição inicial',
            'processo_id' => $processo->id,
            'lista_id' => ListaTarefa::query()->create(['nome' => 'Geral'])->id,
            'prioridade' => PrioridadeTarefa::Alta,
        ]);

        $itens = $this->getJson(route('busca', ['q' => 'ieker']))->json('itens');

        $this->assertContains(['tipo' => 'Tarefa', 'titulo' => 'Revisar petição inicial', 'cliente' => 'Tomás Ieker Costa', 'url' => route('tarefas.show', Tarefa::query()->first())], $itens);
    }

    public function test_recurso_e_apenso_aparecem_nas_abas_certas(): void
    {
        $this->entrarComDoisFatores();
        $principal = $this->processoComClientes('Principal', ['Tomás Ieker Costa']);
        $recurso = $this->processoComClientes('Recurso', ['Tomás Ieker Costa']);
        $apenso = $this->processoComClientes('Apenso', ['Tomás Ieker Costa']);
        ProcessoVinculo::query()->create(['processo_principal_id' => $principal->id, 'processo_id' => $recurso->id, 'tipo' => 'recurso', 'criado_por' => User::query()->value('id')]);
        ProcessoVinculo::query()->create(['processo_principal_id' => $principal->id, 'processo_id' => $apenso->id, 'tipo' => 'apenso', 'criado_por' => User::query()->value('id')]);

        // Contatos também casam com "ieker"; aqui só interessam os processos.
        $linhas = fn (string $aba) => collect($this->get(route('busca.resultados', ['q' => 'ieker', 'aba' => $aba]))->viewData('linhas')->items())
            ->reject(fn (array $linha): bool => $linha['tipo'] === 'Contato')
            ->pluck('titulo')->all();

        $this->assertEqualsCanonicalizing(['Principal', 'Recurso', 'Apenso'], $linhas('todos'));
        $this->assertSame(['Recurso'], $linhas('recursos'));
        $this->assertSame([], $linhas('desdobramentos'));
        $this->assertContains('Apenso', $linhas('processos'));
    }

    public function test_pastas_so_mostram_principal_e_anterior_de_quem_pode_ver(): void
    {
        $usuario = $this->entrarComDoisFatores();
        $cliente = Contato::factory()->create(['nome' => 'Tomás Ieker Costa']);
        PastaOneDrive::query()->create(['referencia_type' => 'contato', 'referencia_id' => $cliente->id, 'tipo' => PastaOneDrive::PRINCIPAL, 'drive_id' => 'd', 'item_id' => 'i1', 'nome' => 'N101 - TOMÁS IEKER COSTA', 'criado_por' => $usuario->id]);
        PastaOneDrive::query()->create(['referencia_type' => 'contato', 'referencia_id' => $cliente->id, 'tipo' => PastaOneDrive::DOCUMENTOS, 'drive_id' => 'd', 'item_id' => 'i2', 'nome' => 'Documentos', 'criado_por' => $usuario->id]);

        $pastas = $this->getJson(route('busca', ['q' => 'n101']))->json('itens');
        $porCliente = $this->getJson(route('busca', ['q' => 'ieker']))->json('itens');

        $this->assertSame([['tipo' => 'Pasta', 'titulo' => 'N101 - TOMÁS IEKER COSTA', 'cliente' => 'Tomás Ieker Costa', 'url' => route('arquivos.index', ['contato' => $cliente->codigo_publico, 'pasta' => 'i1'])]], array_values(array_filter($pastas, fn (array $item): bool => $item['tipo'] === 'Pasta')));
        $this->assertNotContains('Documentos', array_column($porCliente, 'titulo'));
    }

    public function test_busca_respeita_permissoes_do_processo(): void
    {
        $advogado = $this->entrarComDoisFatores(User::factory()->comDoisFatores()->create(['perfil' => Perfil::Advogado]));
        $privado = Processo::factory()->create(['nivel_acesso' => NivelAcesso::Privado, 'tipo_acao' => 'Ação sigilosa de cobrança']);
        Processo::factory()->create(['tipo_acao' => 'Ação pública de cobrança']);

        $titulos = fn () => array_column(array_filter($this->getJson(route('busca', ['q' => 'cobranca']))->json('itens'), fn (array $i): bool => in_array($i['tipo'], ['Processo'], true)), 'titulo');

        $this->assertSame(['Ação pública de cobrança'], $titulos());

        $privado->responsaveis()->attach($advogado->id);
        $this->assertCount(2, $titulos());
    }

    public function test_tela_de_resultados_mostra_abas_com_contagem_e_destaca_o_termo(): void
    {
        $this->entrarComDoisFatores();
        $this->processoComClientes('Cobrança de honorários', ['Tomás Ieker Costa']);

        $this->get(route('busca.resultados', ['q' => 'ieker']))
            ->assertOk()
            ->assertSee('Resultados para “ieker”')
            ->assertSee('Todos <span class="text-texto-secundario">(2)</span>', false)
            ->assertSee('Processos <span class="text-texto-secundario">(1)</span>', false)
            ->assertSee('Contatos <span class="text-texto-secundario">(1)</span>', false)
            ->assertSee('<mark', false)
            ->assertSee('Itens por página')
            ->assertSee('Cobrança de honorários');
    }

    public function test_seletor_de_itens_por_pagina_pagina_os_resultados(): void
    {
        $this->entrarComDoisFatores();
        for ($i = 1; $i <= 12; $i++) {
            Contato::factory()->create(['nome' => 'Cliente Teste '.$i]);
        }

        $todos = $this->get(route('busca.resultados', ['q' => 'cliente teste', 'aba' => 'contatos', 'por_pagina' => 0]))->viewData('linhas');
        $dezPorPagina = $this->get(route('busca.resultados', ['q' => 'cliente teste', 'aba' => 'contatos', 'por_pagina' => 10]))->viewData('linhas');

        $this->assertCount(12, $todos->items());
        $this->assertSame(1, $todos->lastPage());
        $this->assertCount(10, $dezPorPagina->items());
        $this->assertSame(2, $dezPorPagina->lastPage());
    }

    public function test_destacar_escapa_html_e_marca_o_termo(): void
    {
        $this->assertSame('<mark class="rounded bg-acento-suave px-0.5 text-titulo">Ieker</mark> Costa &lt;b&gt;', BuscaGlobal::destacar('Ieker Costa <b>', 'ieker'));
    }

    /**
     * @param  list<string>  $nomes
     */
    private function processoComClientes(string $tipoAcao, array $nomes): Processo
    {
        $processo = Processo::factory()->create(['tipo_acao' => $tipoAcao]);

        foreach ($nomes as $indice => $nome) {
            $cliente = Contato::factory()->create(['nome' => $nome]);
            $processo->contatos()->attach($cliente->id, ['qualificacao_id' => Qualificacao::factory()->create()->id, 'principal' => $indice === 0]);
        }

        return $processo;
    }
}
