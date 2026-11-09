<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\TipoProcesso;
use App\Exceptions\OneDriveException;
use App\Models\Area;
use App\Models\ConexaoOneDrive;
use App\Models\Contato;
use App\Models\PastaLiberada;
use App\Models\PastaOneDrive;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Models\User;
use App\Services\AcessoArquivos;
use App\Services\FluxoJuridico;
use App\Services\OneDrive;
use App\Services\PastasOneDrive;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * OneDrive pelo Microsoft Graph (D02; especificação 8.2 e 8.3; D58), com as
 * respostas da Microsoft simuladas.
 */
class OneDriveTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.microsoft.client_id' => 'cliente', 'services.microsoft.client_secret' => 'segredo', 'services.microsoft.somente_leitura' => false]);
        $this->administrador = User::factory()->administrador()->semDoisFatores()->create();
    }

    private function conectado(): ConexaoOneDrive
    {
        return ConexaoOneDrive::create([
            'conta_email' => 'escritorio@exemplo.test', 'drive_id' => 'DRIVE', 'raiz_item_id' => 'RAIZ', 'raiz_caminho' => 'DJURIC ADVOCACIA',
            'access_token' => 'token', 'refresh_token' => 'renovar', 'expira_em' => now()->addHour(),
        ]);
    }

    /**
     * Graph simulado: pastas guardadas em memória; criar responde com um id novo.
     *
     * @param  list<string>  $criadas
     * @param  (\Closure(Request): ?Response)|null  $antes  respostas específicas do teste; null segue o padrão
     */
    private function graphFalso(array &$criadas, ?\Closure $antes = null): void
    {
        $pastas = [];

        Http::fake(function (Request $requisicao) use (&$pastas, &$criadas, $antes) {
            $url = urldecode($requisicao->url());

            if ($antes !== null && ($resposta = $antes($requisicao)) !== null) {
                return $resposta;
            }

            if (preg_match('#/items/([^/:]+):/([^:?]+)\?#', $url, $partes) === 1 && $requisicao->method() === 'GET') {
                $chave = $partes[1].'/'.$partes[2];

                return isset($pastas[$chave]) ? Http::response($pastas[$chave]) : Http::response(['error' => ['message' => 'not found']], 404);
            }

            if (str_contains($url, '/createLink')) {
                return Http::response(['link' => ['webUrl' => 'https://1drv.ms/f/link-teste']]);
            }

            if (str_contains($url, 'createUploadSession')) {
                return Http::response(['uploadUrl' => 'https://upload.onedrive.test/sessao']);
            }

            if (preg_match('#/items/([^/]+)/children$#', $url, $partes) === 1 && $requisicao->method() === 'POST') {
                $nome = $requisicao['name'];
                $item = ['id' => 'ID-'.count($criadas), 'name' => $nome, 'folder' => [], 'webUrl' => 'https://onedrive.test/'.$nome, 'parentReference' => ['id' => $partes[1]]];
                $pastas[$partes[1].'/'.$nome] = $item;
                $criadas[] = $nome;

                return Http::response($item, 201);
            }

            if (preg_match('#/items/([^/?:]+)\?#', $url, $partes) === 1) {
                foreach ($pastas as $item) {
                    if ($item['id'] === $partes[1]) {
                        return Http::response($item);
                    }
                }

                return Http::response(['error' => ['message' => 'not found']], 404);
            }

            if (preg_match('#/items/([^/]+)/children#', $url, $partes) === 1) {
                $filhos = array_values(array_filter($pastas, fn (string $chave): bool => str_starts_with($chave, $partes[1].'/'), ARRAY_FILTER_USE_KEY));

                return Http::response(['value' => $filhos]);
            }

            return Http::response(['value' => []]);
        });
    }

    public function test_conectar_confere_o_retorno_e_grava_a_conta(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'token', 'refresh_token' => 'renovar', 'expires_in' => 3600]),
            'graph.microsoft.com/v1.0/me/drive*' => Http::response(['id' => 'DRIVE']),
            'graph.microsoft.com/v1.0/me*' => Http::response(['displayName' => 'Escritório', 'mail' => 'escritorio@exemplo.test']),
        ]);

        $this->actingAs($this->administrador)->post(route('configuracoes.onedrive.conectar'))->assertRedirectContains('login.microsoftonline.com');
        $estado = session('onedrive_estado');

        // Estado errado: recusado.
        $this->actingAs($this->administrador)->withSession(['onedrive_estado' => $estado])
            ->get(route('configuracoes.onedrive.retorno', ['code' => 'x', 'state' => 'outro']))->assertSessionHasErrors('onedrive');
        $this->assertNull(ConexaoOneDrive::atual());

        $this->actingAs($this->administrador)->withSession(['onedrive_estado' => $estado])
            ->get(route('configuracoes.onedrive.retorno', ['code' => 'x', 'state' => $estado]))->assertSessionHasNoErrors();

        $conexao = ConexaoOneDrive::atual();
        $this->assertSame('escritorio@exemplo.test', $conexao->conta_email);
        $this->assertSame('DRIVE', $conexao->drive_id);
        $this->assertSame('renovar', $conexao->refresh_token);
        $this->assertStringNotContainsString('renovar', (string) \DB::table('conexoes_onedrive')->value('refresh_token'));
    }

    public function test_pastas_do_cliente_e_do_processo_sem_repetir_numero(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['nome' => 'Criminal', 'pasta_prefixo' => 'CR', 'pasta_nome' => 'CR - CRIMINAL', 'cria_pastas_documentos' => true]);

        $joao = Contato::factory()->create(['nome' => 'João da Silva']);
        $maria = Contato::factory()->create(['nome' => 'Maria Souza']);
        $processo = app(FluxoJuridico::class)->abrirProcesso($joao, ['tipo' => TipoProcesso::Extrajudicial, 'area_id' => $area->id, 'objeto' => 'Defesa']);

        $pastas = app(PastasOneDrive::class);
        $pastaDoProcesso = $pastas->pastaDoProcesso($processo);
        $pastas->pastaDoCliente($maria, $area);

        $this->assertSame('CR001', $joao->fresh()->codigo_pasta);
        $this->assertSame('CR002', $maria->fresh()->codigo_pasta);
        $this->assertSame('CR001.1', $processo->fresh()->codigo_pasta);
        $this->assertSame('CR001.1 - Defesa', $pastaDoProcesso->nome);
        $this->assertContains('CR001 - JOÃO DA SILVA', $criadas);
        $this->assertContains('Financeiro', $criadas);

        // De novo: reaproveita, não cria outra.
        $antes = count($criadas);
        $pastas->pastaDoProcesso($processo->fresh());
        $this->assertSame($antes, count($criadas));
        $this->assertSame(1, PastaOneDrive::query()->where('referencia_type', 'processo')->where('tipo', 'principal')->count());
    }

    public function test_nova_tentativa_nao_duplica_a_pasta_do_cliente(): void
    {
        $this->seed(QualificacoesSeeder::class);
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['nome' => 'Criminal', 'pasta_prefixo' => 'CR', 'pasta_nome' => 'CR - CRIMINAL', 'cria_pastas_documentos' => true]);
        $maria = Contato::factory()->create(['nome' => 'Maria Souza']);

        $pastas = app(PastasOneDrive::class);
        $pastas->pastaDoCliente($maria, $area);

        // Simula a falha depois de criar a pasta: o vínculo local se perde, mas o código já foi gravado.
        PastaOneDrive::query()->delete();

        $pastas->pastaDoCliente($maria->fresh(), $area);

        $this->assertSame(1, count(array_filter($criadas, fn (string $nome): bool => str_contains($nome, 'MARIA SOUZA'))));
        $this->assertSame('CR001', $maria->fresh()->codigo_pasta);
    }

    public function test_listagem_de_filhos_nao_repete_itens_entre_paginas(): void
    {
        $this->conectado();
        $a = ['id' => 'A', 'name' => 'N001 - MARINA', 'folder' => ['childCount' => 3]];
        $b = ['id' => 'B', 'name' => 'N002 - ALYNE', 'folder' => ['childCount' => 3]];
        $c = ['id' => 'C', 'name' => 'N003 - JOAQUIM', 'folder' => ['childCount' => 3]];

        $urls = [];

        Http::fake(function (Request $requisicao) use ($a, $b, $c, &$urls) {
            $urls[] = $requisicao->url();

            if (str_contains($requisicao->url(), 'skiptoken')) {
                // Segunda página repete A e B e traz C.
                return Http::response(['value' => [$a, $b, $c]]);
            }

            return Http::response(['value' => [$a, $b], '@odata.nextLink' => 'https://graph.microsoft.com/v1.0/x/children?skiptoken=2']);
        });

        $itens = app(OneDrive::class)->filhos('PASTA');

        $this->assertSame(['A', 'B', 'C'], array_column($itens, 'id'), implode(' | ', $urls));
    }

    public function test_dev_so_le_e_nada_e_apagado(): void
    {
        config(['services.microsoft.somente_leitura' => true]);
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);

        $this->expectException(OneDriveException::class);
        $this->expectExceptionMessage('só lê o OneDrive');

        try {
            app(OneDrive::class)->sessaoDeUpload('RAIZ', 'arquivo.pdf');
        } finally {
            // Regra fixa: o serviço não tem nenhuma chamada de exclusão.
            // O único delete do serviço desativa um compartilhamento (permissão), nunca um arquivo.
            preg_match_all('/->delete((.*))/', file_get_contents(app_path('Services/OneDrive.php')), $deletes);
            $this->assertNotEmpty($deletes[1]);
            $exclusoesDeArquivo = array_filter($deletes[1], fn (string $chamada): bool => ! str_contains($chamada, '/permissions/'));
            // Única exclusão de arquivo permitida: o arquivo de teste HOLOCRON-TESTE-*, com a guarda do nome.
            $this->assertCount(1, $exclusoesDeArquivo);
            $this->assertStringContainsString("str_starts_with(\$nome, 'HOLOCRON-TESTE-')", file_get_contents(app_path('Services/OneDrive.php')));
            Http::assertNothingSent();
        }
    }

    public function test_planilha_le_tabela_insere_linha_e_grava_celulas_pela_api_do_excel(): void
    {
        $this->conectado();
        Http::fake([
            'graph.microsoft.com/v1.0/drives/DRIVE/items/PLANILHA/workbook/tables/Processos/rows' => Http::response(['value' => [
                ['index' => 0, 'values' => [['CR001', '0001234-56.2026.8.26.0001']]],
            ]]),
            'graph.microsoft.com/v1.0/drives/DRIVE/items/PLANILHA/workbook/tables/Processos/rows/add' => Http::response(['index' => 1]),
            'graph.microsoft.com/v1.0/drives/DRIVE/items/PLANILHA/workbook/worksheets/*' => Http::response(['values' => [['x']], 'address' => 'Novos!A2:A2']),
        ]);

        $servico = app(OneDrive::class);
        $linhas = $servico->linhasDaTabela('PLANILHA', 'Processos');
        $servico->inserirLinhaNaTabela('PLANILHA', 'Processos', ['N400', '0009999-00.2026.8.26.0001']);
        $servico->lerIntervalo('PLANILHA', 'Novos', 'A2:A2');
        $servico->gravarIntervalo('PLANILHA', 'Novos', 'B2:B2', [['feita']]);

        $this->assertSame([['index' => 0, 'valores' => ['CR001', '0001234-56.2026.8.26.0001']]], $linhas);
        Http::assertSent(fn (Request $pedido): bool => $pedido->method() === 'POST' && str_ends_with($pedido->url(), '/rows/add')
            && $pedido['values'] === [['N400', '0009999-00.2026.8.26.0001']]);
        Http::assertSent(fn (Request $pedido): bool => $pedido->method() === 'PATCH' && str_contains($pedido->url(), "range(address='B2%3AB2')")
            && $pedido['values'] === [['feita']]);
    }

    public function test_valores_da_aba_informam_a_linha_inicial_da_area_usada(): void
    {
        $this->conectado();
        Http::fake([
            'graph.microsoft.com/v1.0/drives/DRIVE/items/PLANILHA/workbook/worksheets/*' => Http::response([
                'address' => "'(N) Novos'!B6:D8", 'values' => [['SITUAÇÃO', 'RESPONSÁVEL', 'TIPO'], ['N001', 'PABLO', 'ELETRÔNICO'], ['N001.1', 'NARA', 'ELETRÔNICO']],
            ]),
        ]);

        $resultado = app(OneDrive::class)->valoresDaAba('PLANILHA', '(N) Novos');

        $this->assertSame(6, $resultado['linhaInicial']);
        $this->assertCount(3, $resultado['valores']);
    }

    public function test_exclui_so_arquivo_de_teste_e_so_no_dev_que_permite(): void
    {
        $this->conectado();
        Http::fake([
            'graph.microsoft.com/v1.0/drives/DRIVE/items/TESTE*' => Http::response(['id' => 'TESTE', 'name' => 'HOLOCRON-TESTE-1.xlsx']),
            'graph.microsoft.com/v1.0/drives/DRIVE/items/REAL*' => Http::response(['id' => 'REAL', 'name' => 'NOVO - CONTROLE.xlsx']),
            'graph.microsoft.com/v1.0/drives/DRIVE/items/*' => Http::response(null, 204),
        ]);
        $servico = app(OneDrive::class);

        config(['services.microsoft.permitir_exclusao_teste' => false]);
        try {
            $servico->excluirArquivoDeTeste('TESTE');
            $this->fail('Deveria recusar com a exclusão desligada.');
        } catch (OneDriveException $e) {
            $this->assertStringContainsString('desligada', $e->getMessage());
        }

        config(['services.microsoft.permitir_exclusao_teste' => true]);
        try {
            $servico->excluirArquivoDeTeste('REAL');
            $this->fail('Deveria recusar arquivo sem o prefixo de teste.');
        } catch (OneDriveException $e) {
            $this->assertStringContainsString('HOLOCRON-TESTE-', $e->getMessage());
        }
        Http::assertNotSent(fn (Request $pedido): bool => $pedido->method() === 'DELETE');

        $servico->excluirArquivoDeTeste('TESTE');
        Http::assertSent(fn (Request $pedido): bool => $pedido->method() === 'DELETE' && str_ends_with($pedido->url(), '/items/TESTE'));
    }

    public function test_planilha_nao_grava_no_dev_somente_leitura(): void
    {
        config(['services.microsoft.somente_leitura' => true]);
        $this->conectado();
        Http::fake();

        $this->expectException(OneDriveException::class);

        try {
            app(OneDrive::class)->inserirLinhaNaTabela('PLANILHA', 'Processos', ['N400']);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_tela_de_configuracao(): void
    {
        $this->actingAs($this->administrador)->get(route('configuracoes.integracoes.index'))->assertOk()->assertSee('OneDrive');
        $this->actingAs($this->administrador)->get(route('configuracoes.onedrive.index'))->assertOk()->assertSee('Conectar ao OneDrive');

        $area = Area::factory()->create();
        $this->actingAs($this->administrador)->put(route('configuracoes.onedrive.areas'), ['areas' => [$area->id => ['pasta_prefixo' => 'cr', 'pasta_nome' => 'CR - CRIMINAL']]])->assertSessionHasNoErrors();
        $this->assertSame('CR', $area->fresh()->pasta_prefixo);
    }

    public function test_cliente_com_varias_pastas_atual_e_anteriores(): void
    {
        $this->conectado();
        $itens = [
            'RAIZ' => ['id' => 'RAIZ', 'name' => 'DJURIC ADVOCACIA', 'folder' => [], 'parentReference' => ['id' => 'TOPO']],
            'R019' => ['id' => 'R019', 'name' => 'R019 - FULANO', 'folder' => [], 'parentReference' => ['id' => 'RAIZ']],
            'D185' => ['id' => 'D185', 'name' => 'D185 - FULANO', 'folder' => [], 'parentReference' => ['id' => 'RAIZ']],
            'N137' => ['id' => 'N137', 'name' => 'N137 - FULANO', 'folder' => [], 'parentReference' => ['id' => 'RAIZ']],
            'FORA' => ['id' => 'FORA', 'name' => 'Pessoal', 'folder' => [], 'parentReference' => ['id' => 'TOPO']],
        ];
        Http::fake(function (Request $requisicao) use ($itens) {
            if (preg_match('#/items/([^/?:]+)/children#', urldecode($requisicao->url()), $partes) === 1) {
                return Http::response(['value' => array_values(array_filter($itens, fn (array $item): bool => $item['parentReference']['id'] === $partes[1]))]);
            }

            preg_match('#/items/([^/?:]+)#', urldecode($requisicao->url()), $partes);

            return isset($itens[$partes[1] ?? '']) ? Http::response($itens[$partes[1]]) : Http::response(['error' => ['message' => 'not found']], 404);
        });
        $cliente = Contato::factory()->create();
        $contexto = ['contato' => $cliente->codigo_publico];

        $this->actingAs($this->administrador)->get(route('arquivos.index', [...$contexto, 'associar' => 1, 'pasta' => 'R019']))
            ->assertOk()->assertSee('Associar como atual')->assertSee('Associar como anterior');

        $this->actingAs($this->administrador)->post(route('arquivos.associar', $contexto), ['item' => 'R019', 'atual' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->administrador)->post(route('arquivos.associar', $contexto), ['item' => 'D185', 'atual' => 0])->assertSessionHasNoErrors();
        $this->actingAs($this->administrador)->post(route('arquivos.associar', $contexto), ['item' => 'N137', 'atual' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->administrador)->post(route('arquivos.associar', $contexto), ['item' => 'FORA', 'atual' => 0])->assertSessionHasErrors('arquivos');

        $pastas = app(PastasOneDrive::class)->pastasDe($cliente);
        $this->assertSame(['N137 - FULANO', 'R019 - FULANO', 'D185 - FULANO'], $pastas->pluck('nome')->all());
        $this->assertSame([PastaOneDrive::PRINCIPAL, PastaOneDrive::ANTERIOR, PastaOneDrive::ANTERIOR], $pastas->pluck('tipo')->all());
        $this->assertSame('N137', $cliente->fresh()->codigo_pasta);

        // A tela abre na atual e lista as três.
        $this->actingAs($this->administrador)->get(route('arquivos.index', $contexto))->assertOk()->assertSee('R019 - FULANO')->assertSee('D185 - FULANO')->assertSee('tornar atual');

        // Outra pessoa não associa; desassociar não apaga nada no OneDrive.
        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $d185 = $pastas->firstWhere('nome', 'D185 - FULANO');
        $this->actingAs($advogado)->post(route('arquivos.associar', $contexto), ['item' => 'D185'])->assertForbidden();
        $this->actingAs($this->administrador)->delete(route('arquivos.associadas.desassociar', [...$contexto, 'pasta' => $d185->id]))->assertRedirect();
        $this->assertSoftDeleted($d185);
        Http::assertNotSent(fn (Request $requisicao): bool => $requisicao->method() === 'DELETE');

        // Processo do cliente: o associado vê todas as pastas do cliente.
        $processo = Processo::factory()->create();
        $processo->contatos()->attach($cliente->id, ['qualificacao_id' => Qualificacao::query()->where('representa_cliente', true)->value('id') ?? Qualificacao::factory()->create(['representa_cliente' => true])->id, 'principal' => true]);
        $processo->responsaveis()->attach($advogado->id);
        $entradas = app(AcessoArquivos::class)->pastasDoUsuario($advogado);
        $this->assertArrayHasKey('N137', $entradas);
        $this->assertArrayHasKey('R019', $entradas);
    }

    public function test_conferencia_sugere_as_pastas_pelos_codigos_e_associa_em_lote(): void
    {
        $this->conectado();
        $itens = [
            'PROC' => ['id' => 'PROC', 'name' => 'PROCESSOS', 'folder' => [], 'parentReference' => ['id' => 'RAIZ']],
            'NOVOS' => ['id' => 'NOVOS', 'name' => 'N - NOVOS', 'folder' => [], 'parentReference' => ['id' => 'PROC']],
            'DJ' => ['id' => 'DJ', 'name' => 'D - DJURIC & DJURIC', 'folder' => [], 'parentReference' => ['id' => 'RAIZ']],
            'N137' => ['id' => 'N137', 'name' => 'N137 - FULANO', 'folder' => [], 'parentReference' => ['id' => 'NOVOS']],
            'N1370' => ['id' => 'N1370', 'name' => 'N1370 - OUTRO', 'folder' => [], 'parentReference' => ['id' => 'NOVOS']],
            'D185' => ['id' => 'D185', 'name' => 'D185 - FULANO', 'folder' => [], 'parentReference' => ['id' => 'DJ']],
            'RAIZ' => ['id' => 'RAIZ', 'name' => 'DJURIC ADVOCACIA', 'folder' => [], 'parentReference' => ['id' => 'TOPO']],
        ];
        Http::fake(function (Request $requisicao) use ($itens) {
            if (preg_match('#/items/([^/?:]+)/children#', urldecode($requisicao->url()), $partes) === 1) {
                return Http::response(['value' => array_values(array_filter($itens, fn (array $item): bool => $item['parentReference']['id'] === $partes[1]))]);
            }

            preg_match('#/items/([^/?:]+)#', urldecode($requisicao->url()), $partes);

            return isset($itens[$partes[1] ?? '']) ? Http::response($itens[$partes[1]]) : Http::response(['error' => ['message' => 'not found']], 404);
        });
        Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $this->seed(QualificacoesSeeder::class);
        $cliente = Contato::factory()->create(['nome' => 'Fulano de Tal', 'perfil' => 'cliente']);
        $cliente2 = Processo::factory()->create(['codigo_pasta' => 'D185.2', 'created_at' => now()->subYear()]);
        $novo = Processo::factory()->create(['codigo_pasta' => 'N137.1']);
        $qualificacao = Qualificacao::query()->where('representa_cliente', true)->value('id');
        $cliente2->contatos()->attach($cliente->id, ['qualificacao_id' => $qualificacao, 'principal' => true]);
        $novo->contatos()->attach($cliente->id, ['qualificacao_id' => $qualificacao, 'principal' => true]);

        $this->actingAs($this->administrador)->get(route('configuracoes.onedrive.vincular'))
            ->assertOk()->assertSee('Fulano de Tal')->assertSee('N137, D185')->assertSee('N137 - FULANO')->assertSee('D185 - FULANO')->assertDontSee('N1370 - OUTRO');

        $this->actingAs($this->administrador)->post(route('configuracoes.onedrive.vincular.associar'), [
            'pastas' => [$cliente->id => ['N137', 'D185']],
            'atual' => [$cliente->id => 'N137'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $pastas = app(PastasOneDrive::class)->pastasDe($cliente);
        $this->assertSame(['N137 - FULANO', 'D185 - FULANO'], $pastas->pluck('nome')->all());
        $this->assertSame(PastaOneDrive::PRINCIPAL, $pastas->first()->tipo);

        // Cliente com pasta sai da conferência.
        $this->actingAs($this->administrador)->get(route('configuracoes.onedrive.vincular'))->assertDontSee('Fulano de Tal');
    }

    public function test_escolher_a_pasta_de_modelos(): void
    {
        $this->conectado();
        Http::fake(fn (Request $requisicao) => str_contains($requisicao->url(), '/children')
            ? Http::response(['value' => [['id' => 'MOD', 'name' => 'MODELOS', 'folder' => []]]])
            : Http::response(['id' => str_contains($requisicao->url(), 'MOD') ? 'MOD' : 'RAIZ', 'name' => 'MODELOS', 'folder' => [], 'parentReference' => ['path' => '/drive/root:/DJURIC ADVOCACIA']]));

        $this->actingAs($this->administrador)->get(route('configuracoes.onedrive.index', ['escolher' => 'modelos']))
            ->assertOk()->assertSee('Escolher a pasta de modelos')->assertSee('MODELOS');

        $this->actingAs($this->administrador)->post(route('configuracoes.onedrive.modelos'), ['item_id' => 'MOD'])->assertSessionHasNoErrors();
        $this->assertSame('MOD', ConexaoOneDrive::atual()->modelos_item_id);
        $this->assertSame('DJURIC ADVOCACIA/MODELOS', ConexaoOneDrive::atual()->modelos_caminho);

        $this->actingAs($this->administrador)->get(route('documentos.modelos'))->assertOk()->assertSee('exploradorModelos(', false)->assertSee('MOD', false);
    }

    public function test_areas_dividem_n_novos_e_numero_parte_do_maior_existente(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $familia = Area::factory()->create(['nome' => 'Família']);
        $civel = Area::factory()->create(['nome' => 'Cível']);

        // Duas áreas na mesma pasta, com o mesmo prefixo: aceito. Prefixo igual em pastas diferentes: recusado.
        $this->actingAs($this->administrador)->put(route('configuracoes.onedrive.areas'), ['areas' => [
            $familia->id => ['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS'],
            $civel->id => ['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS'],
        ]])->assertSessionHasNoErrors();
        $this->actingAs($this->administrador)->put(route('configuracoes.onedrive.areas'), ['areas' => [
            $familia->id => ['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS'],
            $civel->id => ['pasta_prefixo' => 'N', 'pasta_nome' => 'OUTRA'],
        ]])->assertSessionHasErrors('areas');

        // Já existe "N153 - ANTIGO" na pasta: o próximo é N154.
        $onedrive = app(OneDrive::class);
        $pastas = app(PastasOneDrive::class);
        $novos = $onedrive->garantirPasta($pastas->pastaProcessos()['id'], 'N - NOVOS');
        $onedrive->garantirPasta($novos['id'], 'N153 - ANTIGO');

        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);
        $pastas->pastaDoCliente($contato, $familia->fresh());
        $this->assertSame('N154', $contato->fresh()->codigo_pasta);

        $outro = Contato::factory()->create(['nome' => 'Bruno Reis']);
        $pastas->pastaDoCliente($outro, $civel->fresh());
        $this->assertSame('N155', $outro->fresh()->codigo_pasta);
    }

    public function test_tela_de_arquivos_na_pasta_do_cliente(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);

        // Sem pasta: oferece criar.
        $this->actingAs($this->administrador)->get(route('arquivos.index', ['contato' => $contato->codigo_publico]))->assertOk()->assertSee('Ainda não tem pasta');
        $this->actingAs($this->administrador)->post(route('arquivos.pasta', ['contato' => $contato->codigo_publico]), ['area_id' => $area->id])->assertSessionHasNoErrors();
        $pasta = app(PastasOneDrive::class)->pastaDe($contato->fresh());
        $this->assertNotNull($pasta);

        $this->actingAs($this->administrador)->get(route('arquivos.index', ['contato' => $contato->codigo_publico]))->assertOk()
            ->assertSee('Documentos')->assertSee('Enviar arquivos')->assertDontSee('lastModifiedBy');
    }

    public function test_usuario_ve_pastas_dos_seus_processos_e_as_liberadas(): void
    {
        Queue::fake();
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $onedrive = app(OneDrive::class);
        $planilhas = $onedrive->garantirPasta('RAIZ', 'PLANILHAS');
        $financeiro = $onedrive->garantirPasta('RAIZ', 'FINANCEIRO');
        $doProcesso = $onedrive->garantirPasta('RAIZ', 'N010 - CLIENTE DO PEDRO');
        $pedro = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado, 'name' => 'Pedro']);

        // Sem nada: a raiz fica vazia e outras pastas são proibidas.
        $this->actingAs($pedro)->get(route('arquivos.index'))->assertOk()->assertDontSee('PLANILHAS')->assertDontSee('FINANCEIRO');
        $this->actingAs($pedro)->get(route('arquivos.index', ['pasta' => $planilhas['id']]))->assertOk()->assertSee('Você não tem acesso a esta pasta');

        // Automático: pasta do processo em que está associado.
        $processo = Processo::factory()->create();
        $processo->responsaveis()->attach($pedro->id, ['papel' => 'responsavel']);
        PastaOneDrive::create(['referencia_type' => 'processo', 'referencia_id' => $processo->id, 'tipo' => PastaOneDrive::PRINCIPAL, 'drive_id' => 'DRIVE', 'item_id' => $doProcesso['id'], 'nome' => $doProcesso['name']]);

        // Liberada pelo administrador no cadastro do usuário.
        $this->actingAs($this->administrador)->post(route('usuarios.pastas.liberar', $pedro), ['item' => $planilhas['id']])->assertSessionHasNoErrors();
        $this->actingAs($this->administrador)->get(route('usuarios.pastas', $pedro))->assertOk()->assertSee('PLANILHAS')->assertSee('N010 - CLIENTE DO PEDRO');

        $this->actingAs($pedro)->get(route('arquivos.index'))->assertOk()->assertSee('PLANILHAS')->assertSee('N010 - CLIENTE DO PEDRO')->assertDontSee('FINANCEIRO')->assertDontSee('Enviar arquivos');
        $this->actingAs($pedro)->get(route('arquivos.index', ['pasta' => $planilhas['id']]))->assertOk()->assertSee('Enviar arquivos');
        $this->actingAs($pedro)->get(route('arquivos.index', ['pasta' => $financeiro['id']]))->assertOk()->assertSee('Você não tem acesso a esta pasta');

        // Na raiz, quem não vê tudo não envia.
        $this->actingAs($pedro)->postJson(route('arquivos.sessao'), ['pasta' => 'RAIZ', 'nome' => 'x.pdf'])->assertForbidden();

        // Revogar corta o acesso.
        $liberada = PastaLiberada::query()->where('usuario_id', $pedro->id)->firstOrFail();
        $this->actingAs($this->administrador)->delete(route('usuarios.pastas.revogar', [$pedro, $liberada]))->assertRedirect();
        $this->actingAs($pedro)->get(route('arquivos.index', ['pasta' => $planilhas['id']]))->assertOk()->assertSee('Você não tem acesso a esta pasta');
    }

    public function test_envio_abre_a_sessao_e_fora_da_pasta_e_proibido(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);
        $pasta = app(PastasOneDrive::class)->pastaDoCliente($contato, $area);

        $this->actingAs($this->administrador)->postJson(route('arquivos.sessao'), ['pasta' => $pasta->item_id, 'nome' => 'contrato.pdf', 'contato' => $contato->codigo_publico])
            ->assertOk()->assertJson(['url' => 'https://upload.onedrive.test/sessao', 'sobrescreve' => false]);

        // Outra pasta, que não está dentro da do cliente: proibido.
        $this->actingAs($this->administrador)->postJson(route('arquivos.sessao'), ['pasta' => 'OUTRA', 'nome' => 'x.pdf', 'contato' => $contato->codigo_publico])->assertForbidden();
    }

    public function test_proximo_numero_definido_e_tela_de_conferencia(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);

        $this->actingAs($this->administrador)->put(route('configuracoes.onedrive.sequencias'), ['proximos' => ['N' => 313]])->assertSessionHasNoErrors();

        $contato = Contato::factory()->create(['nome' => 'Cliente Novo']);
        app(PastasOneDrive::class)->pastaDoCliente($contato, $area);
        $this->assertSame('N313', $contato->fresh()->codigo_pasta);

        $antigo = Contato::factory()->create(['nome' => 'Cliente Antigo', 'perfil' => 'cliente']);
        $this->actingAs($this->administrador)->get(route('configuracoes.onedrive.vincular'))
            ->assertOk()->assertSee('Cliente Antigo')->assertDontSee('Cliente Novo');
    }

    public function test_mover_renomear_e_estrutura_protegida(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);
        $pasta = app(PastasOneDrive::class)->pastaDoCliente($contato, $area);
        $documentos = app(PastasOneDrive::class)->pastaDe($contato, PastaOneDrive::DOCUMENTOS);
        $avulsa = app(OneDrive::class)->garantirPasta($pasta->item_id, 'Escaneados');

        // Pasta da estrutura (Documentos do cliente): não move.
        $this->actingAs($this->administrador)->post(route('arquivos.mover', ['contato' => $contato->codigo_publico]), ['item' => $documentos->item_id, 'destino' => $avulsa['id']])
            ->assertSessionHasErrors('onedrive');

        // Pasta comum dentro do cliente: move e renomeia.
        Http::fake(fn () => Http::response(['id' => $avulsa['id'], 'name' => 'Escaneados 2026', 'parentReference' => ['id' => $documentos->item_id]]));
        $this->actingAs($this->administrador)->post(route('arquivos.renomear', ['contato' => $contato->codigo_publico]), ['item' => $avulsa['id'], 'nome' => 'Escaneados 2026'])
            ->assertSessionHasNoErrors();
    }

    public function test_mover_e_copiar_em_lote_tratam_cada_item_sozinho(): void
    {
        $this->conectado();
        $criadas = [];
        $arquivo = 'ARQUIVO-LOTE';
        $pastaDoArquivo = null;

        // O arquivo comum existe só aqui; as pastas seguem o Graph simulado.
        $this->graphFalso($criadas, function (Request $requisicao) use ($arquivo, &$pastaDoArquivo) {
            if (str_ends_with($requisicao->url(), '/copy')) {
                return Http::response('', 202, ['Location' => 'https://graph.test/monitor/1']);
            }

            if (str_contains($requisicao->url(), '/items/'.$arquivo) && $pastaDoArquivo !== null) {
                return Http::response(['id' => $arquivo, 'name' => 'Arquivo', 'parentReference' => ['id' => $pastaDoArquivo]]);
            }

            return null;
        });

        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);
        $pasta = app(PastasOneDrive::class)->pastaDoCliente($contato, $area);
        $pastaDoArquivo = $pasta->item_id;
        $documentos = app(PastasOneDrive::class)->pastaDe($contato, PastaOneDrive::DOCUMENTOS);
        $destino = app(OneDrive::class)->garantirPasta($pasta->item_id, 'Destino');

        // Estrutura protegida (Documentos do cliente) não entra; o arquivo comum é movido.
        $this->actingAs($this->administrador)->post(route('arquivos.mover-lote', ['contato' => $contato->codigo_publico]), [
            'itens' => [$arquivo, $documentos->item_id],
            'destino' => $destino['id'],
        ])->assertSessionHasErrors('onedrive');

        Http::assertSent(fn ($requisicao) => $requisicao->method() === 'PATCH');

        // Copiar: o OneDrive copia em segundo plano (monitor de andamento).
        $this->actingAs($this->administrador)->post(route('arquivos.copiar-lote', ['contato' => $contato->codigo_publico]), [
            'itens' => [$arquivo],
            'destino' => $destino['id'],
        ])->assertSessionHasNoErrors();

        Http::assertSent(fn ($requisicao) => str_ends_with($requisicao->url(), '/copy'));
    }

    public function test_compartilhar_gera_link_so_leitura_e_advogado_nao_compartilha(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);
        $pasta = app(PastasOneDrive::class)->pastaDoCliente($contato, $area);
        $contexto = ['contato' => $contato->codigo_publico];

        $advogado = User::factory()->semDoisFatores()->create(['perfil' => Perfil::Advogado]);
        $this->actingAs($advogado)->post(route('arquivos.compartilhar.criar', $contexto), ['item' => $pasta->item_id, 'forma' => 'link', 'permissao' => 'leitura', 'escopo' => 'anonymous'])->assertForbidden();

        $this->actingAs($this->administrador)->post(route('arquivos.compartilhar.criar', $contexto), ['item' => $pasta->item_id, 'forma' => 'link', 'permissao' => 'leitura', 'escopo' => 'anonymous'])
            ->assertSessionHasNoErrors()->assertSessionHas('link_novo', 'https://1drv.ms/f/link-teste');

        Http::assertSent(fn ($p) => str_contains($p->url(), '/createLink') && $p->data() === ['type' => 'view', 'scope' => 'anonymous']);
    }

    public function test_explorador_lista_subpastas_para_a_arvore_e_protege_a_estrutura(): void
    {
        $this->conectado();
        $criadas = [];
        $this->graphFalso($criadas);
        $area = Area::factory()->create(['pasta_prefixo' => 'N', 'pasta_nome' => 'N - NOVOS', 'cria_pastas_documentos' => true]);
        $contato = Contato::factory()->create(['nome' => 'Ana Lima']);
        $pasta = app(PastasOneDrive::class)->pastaDoCliente($contato, $area);
        $avulsa = app(OneDrive::class)->garantirPasta($pasta->item_id, 'Escaneados');
        $contexto = ['contato' => $contato->codigo_publico];

        // Árvore: só pastas, dentro da pasta do cliente.
        $this->actingAs($this->administrador)->getJson(route('arquivos.pastas', [...$contexto, 'pasta' => $pasta->item_id]))
            ->assertOk()->assertJsonFragment(['nome' => 'Documentos'])->assertJsonFragment(['nome' => 'Escaneados']);
        $this->actingAs($this->administrador)->getJson(route('arquivos.pastas', [...$contexto, 'pasta' => 'OUTRA']))->assertForbidden();

        // Na tela, a pasta comum é arrastável; Documentos (estrutura) não.
        $tela = $this->actingAs($this->administrador)->get(route('arquivos.index', $contexto))->assertOk()->assertSee('Arraste arquivos');
        $html = $tela->getContent();
        $this->assertStringContainsString('arrastar($event, \''.$avulsa['id']."'", $html);
        $documentos = app(PastasOneDrive::class)->pastaDe($contato, PastaOneDrive::DOCUMENTOS);
        $this->assertStringNotContainsString('arrastar($event, \''.$documentos->item_id."'", $html);
    }
}
