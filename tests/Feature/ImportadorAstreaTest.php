<?php

namespace Tests\Feature;

use App\Enums\EtapaProcesso;
use App\Enums\SituacaoProcesso;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoProcesso;
use App\Enums\TipoVinculoProcesso;
use App\Jobs\CriarPastaNoOneDrive;
use App\Models\Andamento;
use App\Models\Audiencia;
use App\Models\Caso;
use App\Models\Contato;
use App\Models\Evento;
use App\Models\ImportacaoExterna;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\Publicacao;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\ImportadorAstrea;
use App\Support\NumeroCnj;
use Database\Seeders\AreasSeeder;
use Database\Seeders\QualificacoesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use ReflectionMethod;
use ReflectionProperty;
use Tests\TestCase;

/**
 * Importação do backup do Astrea, com CSVs fictícios no formato do export.
 */
class ImportadorAstreaTest extends TestCase
{
    use RefreshDatabase;

    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([AreasSeeder::class, QualificacoesSeeder::class]);
        $this->pasta = storage_path('framework/testing/astrea-'.uniqid());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(dirname($this->pasta.'/x'), true);
        File::deleteDirectory($this->pasta);

        parent::tearDown();
    }

    /**
     * @param  array<string, list<array<string, string>>>  $arquivos
     */
    private function backup(string $nome, array $arquivos): string
    {
        $pasta = $this->pasta.'/'.$nome;
        File::ensureDirectoryExists($pasta);

        foreach ($arquivos as $arquivo => $linhas) {
            $handle = fopen($pasta.'/'.$arquivo, 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            $cabecalho = array_keys(array_merge(...$linhas));
            fputcsv($handle, $cabecalho, ',', '"', '');

            foreach ($linhas as $linha) {
                fputcsv($handle, array_map(fn (string $coluna): string => (string) ($linha[$coluna] ?? ''), $cabecalho), ',', '"', '');
            }

            fclose($handle);
        }

        return $pasta;
    }

    public function test_recurso_e_incidente_viram_vinculo_do_tipo_correto(): void
    {
        Queue::fake();
        $base = [
            'Titulo' => 'Cobrança', 'Clientes' => '', 'Qualificações dos clientes' => '', 'Cliente principal' => '', 'Responsável' => '',
            'Pasta' => 'N1', 'Tipo' => 'Processo', 'Status' => 'Ativo', 'Valor' => '', 'Instância' => '1', 'Contatos das partes' => '',
            'Qualificações das partes' => '', 'Parte principal' => '', 'Usuários' => '', 'Acesso' => 'Público', 'Quem criou' => '',
            'Tipo de ação' => '', 'Número do processo' => '', 'Nome da Vara' => '', 'Data de distribuição' => '', 'Data de criação' => '',
            'Etiquetas' => '', 'Descrição' => '', 'Observação' => '', 'Decisão da Ficha do Processo' => '', 'Apenso à' => '', 'Processo Pai Id' => '',
        ];
        $cnjPrincipal = $this->cnj('0001234', '20248190068');

        $total = $this->backup('BACKUP_TOTAL_2_2026-10-27', ['Processos.csv' => [
            [...$base, 'Código' => 'P1', 'Número do processo' => NumeroCnj::formatar($cnjPrincipal)],
            [...$base, 'Código' => 'P2', 'Tipo' => 'Recurso', 'Número do processo' => NumeroCnj::formatar($this->cnj('0005678', '20248190068')), 'Processo Pai Id' => 'P1'],
            [...$base, 'Código' => 'P3', 'Tipo' => 'Incidente', 'Número do processo' => NumeroCnj::formatar($this->cnj('0009999', '20248190068')), 'Processo Pai Id' => 'P1'],
        ]]);

        app(ImportadorAstrea::class)->importar([$total]);

        $principal = Processo::query()->where('numero_cnj', $cnjPrincipal)->firstOrFail();
        $tipos = ProcessoVinculo::query()->where('processo_principal_id', $principal->id)->orderBy('id')->get()->map(fn ($vinculo): string => $vinculo->tipo->value)->all();

        $this->assertSame(['recurso', 'desdobramento'], $tipos);
    }

    public function test_recurso_com_o_mesmo_cnj_do_pai_vira_processo_proprio_sem_cnj(): void
    {
        Queue::fake();
        $base = [
            'Titulo' => 'Cobrança', 'Clientes' => '', 'Qualificações dos clientes' => '', 'Cliente principal' => '', 'Responsável' => '',
            'Pasta' => 'N1', 'Tipo' => 'Processo', 'Status' => 'Ativo', 'Valor' => '', 'Instância' => '1', 'Contatos das partes' => '',
            'Qualificações das partes' => '', 'Parte principal' => '', 'Usuários' => '', 'Acesso' => 'Público', 'Quem criou' => '',
            'Tipo de ação' => '', 'Número do processo' => '', 'Nome da Vara' => '', 'Data de distribuição' => '', 'Data de criação' => '',
            'Etiquetas' => '', 'Descrição' => '', 'Observação' => '', 'Decisão da Ficha do Processo' => '', 'Apenso à' => '', 'Processo Pai Id' => '',
        ];
        $cnj = $this->cnj('0001234', '20248190068');

        $total = $this->backup('BACKUP_TOTAL_3_2026-10-27', ['Processos.csv' => [
            [...$base, 'Código' => 'P1', 'Número do processo' => NumeroCnj::formatar($cnj)],
            [...$base, 'Código' => 'P2', 'Tipo' => 'Recurso', 'Número do processo' => NumeroCnj::formatar($cnj), 'Processo Pai Id' => 'P1'],
        ]]);

        app(ImportadorAstrea::class)->importar([$total]);

        $this->assertSame(2, Processo::query()->count());
        $principal = Processo::query()->where('numero_cnj', $cnj)->firstOrFail();
        $recurso = Processo::query()->whereNull('numero_cnj')->firstOrFail();
        $this->assertSame($cnj, $recurso->numero_externo);
        $this->assertSame(TipoProcesso::Judicial, $recurso->tipo);
        $this->assertSame('recurso', ProcessoVinculo::query()->where('processo_principal_id', $principal->id)->where('processo_id', $recurso->id)->firstOrFail()->tipo->value);
    }

    public function test_apenso_de_2o_grau_vira_recurso_com_a_direcao_certa(): void
    {
        Queue::fake();
        $base = [
            'Titulo' => 'Cobrança', 'Clientes' => '', 'Qualificações dos clientes' => '', 'Cliente principal' => '', 'Responsável' => '',
            'Pasta' => 'N1', 'Tipo' => 'Processo', 'Status' => 'Ativo', 'Valor' => '', 'Instância' => '1', 'Contatos das partes' => '',
            'Qualificações das partes' => '', 'Parte principal' => '', 'Usuários' => '', 'Acesso' => 'Público', 'Quem criou' => '',
            'Tipo de ação' => '', 'Número do processo' => '', 'Nome da Vara' => '', 'Data de distribuição' => '', 'Data de criação' => '',
            'Etiquetas' => '', 'Descrição' => '', 'Observação' => '', 'Decisão da Ficha do Processo' => '', 'Apenso à' => '', 'Processo Pai Id' => '',
        ];
        $origem = $this->cnj('0001234', '20248190068');   // 1º grau, termina em 0068
        $segundoGrau = $this->cnj('0005678', '20248190000'); // 2º grau, termina em 0000

        // Caso 1: o 2º grau aponta para a origem (filho de 2º grau, pai de 1º grau).
        // Caso 2: o 1º grau está gravado como apenso do 2º grau (direção invertida).
        $total = $this->backup('BACKUP_TOTAL_4_2026-10-27', ['Processos.csv' => [
            [...$base, 'Código' => 'O1', 'Número do processo' => NumeroCnj::formatar($origem)],
            [...$base, 'Código' => 'T1', 'Número do processo' => NumeroCnj::formatar($segundoGrau), 'Apenso à' => 'O1'],
            [...$base, 'Código' => 'O2', 'Número do processo' => NumeroCnj::formatar($this->cnj('0009999', '20248190068'))],
            [...$base, 'Código' => 'T2', 'Número do processo' => NumeroCnj::formatar($this->cnj('0008888', '20248190000'))],
            [...$base, 'Código' => 'O3', 'Número do processo' => NumeroCnj::formatar($this->cnj('0007777', '20248190068')), 'Apenso à' => 'T2'],
        ]]);

        app(ImportadorAstrea::class)->importar([$total]);

        $origemProcesso = Processo::query()->where('numero_cnj', $origem)->firstOrFail();
        $segundoProcesso = Processo::query()->where('numero_cnj', $segundoGrau)->firstOrFail();
        $vinculo = ProcessoVinculo::query()->where('processo_id', $segundoProcesso->id)->firstOrFail();
        $this->assertSame($origemProcesso->id, $vinculo->processo_principal_id);
        $this->assertSame(TipoVinculoProcesso::Recurso, $vinculo->tipo);

        $o3 = Processo::query()->where('numero_cnj', $this->cnj('0007777', '20248190068'))->firstOrFail();
        $t2 = Processo::query()->where('numero_cnj', $this->cnj('0008888', '20248190000'))->firstOrFail();
        // O 1º grau (O3) vira o pai, e o 2º grau (T2) vira o recurso.
        $invertido = ProcessoVinculo::query()->where('processo_id', $t2->id)->firstOrFail();
        $this->assertSame($o3->id, $invertido->processo_principal_id);
        $this->assertSame(TipoVinculoProcesso::Recurso, $invertido->tipo);
    }

    public function test_reimportacao_nao_sobrescreve_o_principal_com_linha_fundida(): void
    {
        Queue::fake();
        $base = [
            'Titulo' => 'Cobrança', 'Clientes' => '', 'Qualificações dos clientes' => '', 'Cliente principal' => '', 'Responsável' => '',
            'Pasta' => '', 'Tipo' => 'Processo', 'Status' => 'Ativo', 'Valor' => '', 'Instância' => '1', 'Contatos das partes' => '',
            'Qualificações das partes' => '', 'Parte principal' => '', 'Usuários' => '', 'Acesso' => 'Público', 'Quem criou' => '',
            'Tipo de ação' => '', 'Número do processo' => '', 'Nome da Vara' => '', 'Data de distribuição' => '', 'Data de criação' => '',
            'Etiquetas' => '', 'Descrição' => '', 'Observação' => '', 'Decisão da Ficha do Processo' => '', 'Apenso à' => '', 'Processo Pai Id' => '',
        ];
        $cnj = $this->cnj('0004321', '20248190068');

        $total = $this->backup('BACKUP_TOTAL_5_2026-10-27', ['Processos.csv' => [
            [...$base, 'Código' => 'P1', 'Pasta' => 'N101', 'Número do processo' => NumeroCnj::formatar($cnj)],
            [...$base, 'Código' => 'P2', 'Pasta' => 'T181', 'Número do processo' => NumeroCnj::formatar($cnj)],
        ]]);

        app(ImportadorAstrea::class)->importar([$total]);
        app(ImportadorAstrea::class)->importar([$total]);

        $this->assertSame(1, Processo::query()->count());
        $this->assertSame('N101', Processo::query()->firstOrFail()->codigo_pasta);
    }

    public function test_simulacao_nao_grava_nada(): void
    {
        Queue::fake();
        $base = [
            'Titulo' => 'Cobrança', 'Clientes' => '', 'Qualificações dos clientes' => '', 'Cliente principal' => '', 'Responsável' => '',
            'Pasta' => 'N1', 'Tipo' => 'Processo', 'Status' => 'Ativo', 'Valor' => '', 'Instância' => '1', 'Contatos das partes' => '',
            'Qualificações das partes' => '', 'Parte principal' => '', 'Usuários' => '', 'Acesso' => 'Público', 'Quem criou' => '',
            'Tipo de ação' => '', 'Número do processo' => '', 'Nome da Vara' => '', 'Data de distribuição' => '', 'Data de criação' => '',
            'Etiquetas' => '', 'Descrição' => '', 'Observação' => '', 'Decisão da Ficha do Processo' => '', 'Apenso à' => '', 'Processo Pai Id' => '',
        ];
        $total = $this->backup('BACKUP_TOTAL_6_2026-10-27', ['Processos.csv' => [
            [...$base, 'Código' => 'P1', 'Número do processo' => NumeroCnj::formatar($this->cnj('0001234', '20248190068'))],
        ]]);

        Artisan::call('astrea:importar', ['pastas' => [$total], '--simular' => true]);

        $this->assertSame(0, Processo::query()->count());
    }

    private function cnj(string $sequencial, string $resto): string
    {
        return $sequencial.NumeroCnj::digitoVerificador($sequencial.'00'.$resto).$resto;
    }

    public function test_tipo_de_acao_e_o_titulo_do_processo_e_o_codigo_so_entra_sem_titulo(): void
    {
        $importador = app(ImportadorAstrea::class);
        $acoes = new ReflectionProperty($importador, 'acoes');
        $acoes->setValue($importador, ['4566954415947776' => 'RECURSO INOMINADO']);
        $metodo = new ReflectionMethod($importador, 'tipoDeAcao');

        $this->assertSame('Danos Materiais e Morais', $metodo->invoke($importador, ['Titulo' => 'Danos Materiais e Morais', 'Tipo de ação' => '4566954415947776']));
        $this->assertSame('RECURSO INOMINADO', $metodo->invoke($importador, ['Titulo' => '  ', 'Tipo de ação' => '4566954415947776']));
    }

    public function test_importa_o_backup_e_o_diferencial_sem_duplicar(): void
    {
        Queue::fake();
        $pablo = User::factory()->semDoisFatores()->create(['email' => 'pablo@exemplo.test']);
        $ana = User::factory()->semDoisFatores()->create(['name' => 'Ana Lúcia Souza', 'email' => 'ana@djuric.test']);
        $cnj = $this->cnj('0001234', '20248190068');
        $processo = [
            'Código' => 'P1', 'Titulo' => 'Indenização', 'Clientes' => 'C1', 'Qualificações dos clientes' => 'Q1', 'Cliente principal' => 'Sim',
            'Responsável' => 'U1', 'Pasta' => 'N137.1', 'Tipo' => 'Processo', 'Status' => 'Ativo', 'Valor' => '1302', 'Instância' => '1',
            'Contatos das partes' => 'C2', 'Qualificações das partes' => 'Q2', 'Parte principal' => 'Sim', 'Usuários' => 'U1', 'Acesso' => 'Público',
            'Quem criou' => 'U1', 'Tipo de ação' => 'A1', 'Número do processo' => NumeroCnj::formatar($cnj), 'Nome da Vara' => '2ª Vara Cível',
            'Data de distribuição' => '28/10/2020 09:00', 'Data de criação' => '10/05/2024 14:43', 'Etiquetas' => 'E1', 'Descrição' => '', 'Observação' => '',
            'Decisão da Ficha do Processo' => '', 'Apenso à' => '', 'Processo Pai Id' => '',
        ];

        $total = $this->backup('BACKUP_TOTAL_1_2026-10-27', [
            'Usuário.csv' => [['Código' => 'U1', 'Login' => 'pablo@exemplo.test', 'Apelido' => 'Pablo'], ['Código' => 'U2', 'Login' => 'saiu@exemplo.test', 'Apelido' => 'Zé'], ['Código' => 'U3', 'Login' => 'ana@antigo.test', 'Apelido' => 'Ana', 'Contato' => 'C3']],
            'Ações.csv' => [['Código' => 'A1', 'Nome' => 'Indenização por Dano Moral']],
            'Varas.csv' => [['Código' => 'V1', 'Nome' => 'Vara']],
            'Qualificações.csv' => [['Código' => 'Q1', 'Nome' => 'Autor', 'Tipo' => 'Ativo'], ['Código' => 'Q2', 'Nome' => 'Ré', 'Tipo' => 'Passivo']],
            'Etiquetas.csv' => [['Código' => 'E1', 'Texto' => 'CÍVEL', 'Cor' => '#ce0000', 'Ativa' => 'Sim']],
            'Listas de tarefa.csv' => [['Código' => 'L1', 'Nome' => 'Lista de tarefas']],
            'Contatos.csv' => [
                ['Código' => 'C1', 'Nome' => 'MARIA DA SILVA', 'Apelido' => '', 'Tipo do contato' => 'Pessoa Física', 'Classificação' => 'Cliente', 'CPF' => '529.982.247-25',
                    'Tipo dos telefones' => 'Celular; WhatsApp', 'Número dos telefones' => '5521999990000; 5521988887777', 'Tipo dos emails' => 'Pessoal', 'Endereços de email' => 'maria@exemplo.test',
                    'Tipo dos endereços' => 'Casa', 'Ruas' => 'Rua A', 'Números' => '10', 'Complementos' => '', 'Bairros' => 'Centro', 'Cidades' => 'Macaé', 'Estados' => 'RJ', 'CEP' => '27910-000',
                    'Dia de nascimento' => '5', 'Mês de nascimento' => '3', 'Ano de nascimento' => '1980', 'Estado civil' => 'casada'],
                ['Código' => 'C2', 'Nome' => 'Banco Exemplo S.A.', 'Apelido' => 'Banco', 'Tipo do contato' => 'Pessoa Jurídica', 'Classificação' => 'Contato', 'CPF' => ''],
                ['Código' => 'C3', 'Nome' => 'ANA LUCIA SOUZA', 'Apelido' => 'Ana', 'Tipo do contato' => 'Pessoa Física', 'Classificação' => 'Contato', 'CPF' => ''],
            ],
            'Processos.csv' => [
                $processo,
                [...$processo, 'Código' => 'P2', 'Pasta' => 'D185.2', 'Etiquetas' => ''],
                [...$processo, 'Código' => 'P3', 'Tipo' => 'Caso', 'Número do processo' => '', 'Titulo' => 'Revisão de contrato', 'Pasta' => 'CR010', 'Contatos das partes' => ''],
            ],
            'Tarefas.csv' => [[
                'Código' => 'T1', 'Descrição' => 'Fazer a inicial

Pedir os documentos
ao cliente', 'Realizada' => 'Sim', 'Data de vencimento' => '14/01/2025 06:00', 'Processo' => 'P1', 'Prioridade' => 'Média',
                'Responsável' => 'U1', 'Quem criou' => 'U2', 'Data fim' => '13/01/2025 10:00', 'Data de criação' => '02/12/2024 09:49', 'Listas de tarefa' => 'L1', 'Envolvidos' => 'U3',
                'Etiquetas' => 'E1', 'Data da última alteração' => '', 'Quem alterou o status' => 'U1',
                'Comentários' => 'Primeiro @[Pablo Antigo](U1) veja; Segundo; Terceiro no mesmo segundo', 'Data comentário' => 'Mon Dec 02 12:49:30 UTC 2024; Thu Jan 09 14:04:51 UTC 2025; Thu Jan 09 14:04:51 UTC 2025', 'Autor comentário' => 'U1; U1; U1',
            ]],
            'Eventos.csv' => [['Código' => 'EV1', 'Data de início' => '19/03/2026', 'Data de término' => '19/03/2026', 'Hora de início' => '09:00 ', 'Hora de fim' => ' 10:00', 'Dia inteiro' => 'Não',
                'Descrição' => 'Reunião', 'Detalhes' => '', 'Responsável' => 'U1', 'Quem criou' => 'U1', 'Status' => 'Feito', 'Processo' => 'P3', 'Etiquetas' => '', 'Envolvidos' => '']],
            'Audiências.csv' => [['Código' => 'AU1', 'Nome' => 'Audiência de conciliação', 'Data de início' => '2026-03-10', 'Hora de início' => '14:00', 'Hora de fim' => '',
                'Fórum' => 'Fórum de Macaé', 'Endereço' => '', 'Sala do Fórum' => '', 'Processo' => 'P1', 'Comentários' => '', 'Responsável' => 'U1', 'Envolvidos' => '', 'Status' => 'Em progresso']],
            'Publicações.csv' => [
                ['Código' => 'PU1', 'Orgão' => 'CARTORIO DA 2A VARA', 'Vara' => 'Comarca de Macaé', 'Data publicacao' => '03/12/2025 09:00', 'Data de lançamento' => '2025-12-02',
                    'Data divulgacao' => '02/12/2025 09:00', 'Matéria' => 'Intimação no processo '.NumeroCnj::formatar($cnj), 'Status' => 'Recebido', 'Processo' => 'P1'],
                ['Código' => 'PU2', 'Orgão' => 'TJRJ', 'Vara' => '', 'Data publicacao' => '20/10/2026 09:00', 'Data de lançamento' => '2026-10-20',
                    'Data divulgacao' => '19/10/2026 09:00', 'Matéria' => 'Outra intimação', 'Status' => 'Recebido', 'Processo' => ''],
            ],
            'Históricos.csv' => [
                ['Código' => 'H1', 'Descrição' => 'Conclusos para despacho', 'Data' => '26/10/2026 12:00', 'Tipo' => 'Andamento', 'Responsável' => 'U1', 'Processo' => 'P1', 'Etiquetas' => '', 'Número da Instância' => '1'],
                ['Código' => 'H2', 'Descrição' => 'Cliente ligou', 'Data' => '20/10/2026 10:00', 'Tipo' => 'Manual', 'Responsável' => 'U1', 'Processo' => 'P3', 'Etiquetas' => '', 'Número da Instância' => ''],
            ],
        ]);

        $resultado = app(ImportadorAstrea::class)->importar([$total]);

        // Contato com telefones, e-mail, endereço e CPF; vira cliente.
        $maria = Contato::query()->where('cpf_cnpj', '52998224725')->firstOrFail();
        $this->assertSame('cliente', $maria->perfil->value);
        $this->assertSame(2, $maria->telefones()->count());
        $this->assertTrue($maria->telefones()->where('whatsapp', true)->exists());
        $this->assertSame('27910000', $maria->enderecos()->first()->cep);
        $this->assertSame('1980-03-05', $maria->data_nascimento->toDateString());

        // CNJ repetido vira um processo só; o caso vira processo extrajudicial.
        $this->assertSame(2, Processo::query()->count());
        $importado = Processo::query()->whereNotNull('numero_cnj')->sole();
        $this->assertSame(TipoProcesso::Judicial, $importado->tipo);
        $this->assertSame('TJRJ', $importado->tribunal);
        $this->assertSame('N137.1', $importado->codigo_pasta);
        $this->assertSame('Cível', $importado->area->nome);
        $this->assertTrue($importado->responsaveis()->whereKey($pablo->id)->exists());
        $this->assertSame(2, $importado->contatos()->count());
        // Caso do Astrea vira processo extrajudicial, sem CNJ.
        $casoComoProcesso = Processo::query()->whereHas('area', fn ($area) => $area->where('nome', 'Criminal'))->sole();
        $this->assertSame(TipoProcesso::Extrajudicial, $casoComoProcesso->tipo);
        $this->assertSame(EtapaProcesso::EmAndamento, $casoComoProcesso->etapa);

        // Tarefa concluída com os dois comentários; evento no caso; audiência no processo.
        $tarefa = Tarefa::query()->firstOrFail();
        $this->assertSame(SituacaoTarefa::Concluida, $tarefa->situacao);
        $this->assertSame(3, $tarefa->comentarios()->count());
        $primeiro = $tarefa->comentarios()->oldest('id')->firstOrFail();
        $this->assertSame('Primeiro @'.$pablo->name.' veja', $primeiro->texto);
        $this->assertSame([$pablo->id], $primeiro->mencionados);
        $this->assertSame('2024-12-02 09:49:30', $primeiro->created_at->format('Y-m-d H:i:s'));
        // O MySQL limita o código externo a 40 caracteres (o SQLite dos testes não).
        $this->assertLessThanOrEqual(40, ImportacaoExterna::query()->get()->max(fn ($item): int => strlen($item->codigo_externo)));
        $this->assertSame($importado->id, $tarefa->processo_id);

        // Título e detalhe separados; usuário achado pelo nome do contato; etiqueta com a cor do Astrea.
        $this->assertSame('Fazer a inicial', $tarefa->descricao);
        $this->assertSame('Pedir os documentos
ao cliente', $tarefa->detalhes);
        $this->assertTrue($tarefa->responsaveis()->whereKey($ana->id)->exists());
        $this->assertSame('#CE0000', $tarefa->etiquetas()->firstOrFail()->cor);
        $this->assertNotNull(Evento::query()->whereHas('processo', fn ($processo) => $processo->where('tipo', TipoProcesso::Extrajudicial))->first());
        $this->assertSame('conciliacao', Audiencia::query()->firstOrFail()->tipo->value);

        // Publicação antiga entra tratada; a recente, a tratar.
        $this->assertSame('tratada', Publicacao::query()->where('id_externo', 'PU1')->firstOrFail()->situacao->value);
        $this->assertSame('nao_tratada', Publicacao::query()->where('id_externo', 'PU2')->firstOrFail()->situacao->value);

        // Andamento no processo; histórico do caso na linha do tempo.
        $this->assertSame(1, Andamento::query()->where('processo_id', $importado->id)->count());
        $this->assertTrue(Andamento::query()->where('processo_id', $casoComoProcesso->id)->where('descricao', 'Cliente ligou')->exists());

        // Nada de pastas no OneDrive nem workflows em massa.
        Queue::assertNotPushed(CriarPastaNoOneDrive::class);
        $this->assertSame(0, DB::table('notifications')->count());
        $this->assertNotEmpty(array_filter($resultado['avisos'], fn (string $aviso): bool => str_contains($aviso, 'Zé')));

        // Diferencial com só algumas colunas: atualiza sem apagar o resto e sem duplicar.
        $diferencial = $this->backup('BACKUP_DIFFERENTIAL_1_2026-10-31', [
            'Processos.csv' => [['Código' => 'P1', 'Titulo' => 'Indenização', 'Pasta' => 'N137.1', 'Tipo' => 'Processo', 'Status' => 'Inativo', 'Clientes' => 'C1']],
            'Tarefas.csv' => [['Código' => 'T2', 'Descrição' => 'Nova tarefa', 'Realizada' => 'Não', 'Data de vencimento' => '05/11/2026 08:00', 'Processo' => 'P1', 'Prioridade' => 'Alta', 'Responsável' => 'U1']],
            'Históricos.csv' => [['Código' => 'H1', 'Descrição' => 'Conclusos para despacho', 'Data' => '26/10/2026 12:00', 'Tipo' => 'Andamento', 'Responsável' => 'U1', 'Processo' => 'P1']],
        ]);

        app(ImportadorAstrea::class)->importar([$total, $diferencial]);

        $importado->refresh();
        $this->assertSame(SituacaoProcesso::Encerrado, $importado->situacao);
        $this->assertSame(EtapaProcesso::Concluido, $importado->etapa);
        $this->assertSame('2ª Vara Cível', $importado->orgao_julgador);
        $this->assertSame(2, Processo::query()->count());
        $this->assertSame(3, Contato::query()->count());
        $this->assertSame(2, Tarefa::query()->count());
        $this->assertSame(3, $tarefa->comentarios()->count());
        $this->assertSame(2, Andamento::query()->count());
        $this->assertSame(2, Publicacao::query()->count());
    }
}
