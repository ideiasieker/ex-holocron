<?php

namespace App\Services;

use App\Enums\AcaoAuditoria;
use App\Enums\EstadoCivil;
use App\Enums\EtapaProcesso;
use App\Enums\FontePublicacao;
use App\Enums\InstanciaProcesso;
use App\Enums\ModalidadeAudiencia;
use App\Enums\NivelAcesso;
use App\Enums\PerfilContato;
use App\Enums\PrioridadeTarefa;
use App\Enums\SituacaoAudiencia;
use App\Enums\SituacaoEvento;
use App\Enums\SituacaoProcesso;
use App\Enums\SituacaoPublicacao;
use App\Enums\SituacaoTarefa;
use App\Enums\TipoAudiencia;
use App\Enums\TipoPessoa;
use App\Enums\TipoProcesso;
use App\Enums\TipoVinculoProcesso;
use App\Models\Area;
use App\Models\Atendimento;
use App\Models\Audiencia;
use App\Models\Contato;
use App\Models\Etiqueta;
use App\Models\Evento;
use App\Models\ImportacaoExterna;
use App\Models\ListaTarefa;
use App\Models\Processo;
use App\Models\ProcessoVinculo;
use App\Models\Publicacao;
use App\Models\Qualificacao;
use App\Models\Tarefa;
use App\Models\TarefaComentario;
use App\Models\User;
use App\Support\CpfCnpj;
use App\Support\Importacao;
use App\Support\Mencoes;
use App\Support\NormalizadorBusca;
use App\Support\NumeroCnj;
use DateTime;
use DateTimeZone;
use Generator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Importa o backup do Astrea (CSV) para o Holocron. Repetível: cada registro
 * fica no de-para (importacoes_externas), então o backup diferencial atualiza
 * em vez de duplicar. O financeiro não é importado (decisão de 31/10/2026).
 *
 * Durante a importação não são criadas pastas no OneDrive (já existem) nem
 * disparados workflows e avisos em massa (App\Support\Importacao).
 */
class ImportadorAstrea
{
    private const ORIGEM = 'astrea';

    /** Publicações recebidas há mais que isto (antes do backup) entram como tratadas. */
    private const DIAS_PUBLICACAO_PENDENTE = 30;

    /** Colunas que a importação lê; as que faltam no arquivo entram vazias. */
    private const COLUNAS = [
        'Acesso',
        'Ano de nascimento',
        'Apelido',
        'Apenso à',
        'Atividade econômica',
        'Autor comentário',
        'Bairros',
        'CEP',
        'CNH',
        'CPF',
        'CTPS',
        'Certidão reservista',
        'Cidades',
        'Classificação',
        'Cliente principal',
        'Clientes',
        'Comentário',
        'Comentários',
        'Complementos',
        'Contatos das partes',
        'Código',
        'Data',
        'Data comentário',
        'Data da última alteração',
        'Data de criação',
        'Data de distribuição',
        'Data de início',
        'Data de lançamento',
        'Data de término',
        'Data de vencimento',
        'Data divulgacao',
        'Data fim',
        'Data publicacao',
        'Decisão da Ficha do Processo',
        'Descrição',
        'Detalhes',
        'Dia de nascimento',
        'Dia inteiro',
        'Endereço',
        'Endereços de email',
        'Envolvidos',
        'Estado civil',
        'Estados',
        'Etiquetas',
        'Fórum',
        'Hora de fim',
        'Hora de início',
        'Instância',
        'Listas de tarefa',
        'Login',
        'Matéria',
        'Mês de nascimento',
        'Nacionalidade',
        'Naturalidade',
        'Nome',
        'Nome da Vara',
        'Nome da mãe',
        'Nome do pai',
        'Número da Instância',
        'Número do processo',
        'Número dos telefones',
        'Números',
        'Observação',
        'Ocupação',
        'Orgão',
        'PIS',
        'Parte principal',
        'Pasta',
        'Prioridade',
        'Processo',
        'Processo Pai Id',
        'Qualificações das partes',
        'Qualificações dos clientes',
        'Quem alterou o status',
        'Quem criou',
        'RG',
        'Realizada',
        'Responsável',
        'Ruas',
        'Sala do Fórum',
        'Status',
        'Texto',
        'Tipo',
        'Tipo de ação',
        'Tipo do contato',
        'Tipo dos emails',
        'Tipo dos endereços',
        'Tipo dos telefones',
        'Titulo',
        'Título de eleitor',
        'Usuários',
        'Valor',
        'Vara',
    ];

    private string $pasta = '';

    /** @var array<string, array<string, array{0: string, 1: int}>> entidade => código => [tipo, id] */
    private array $mapa = [];

    /** @var array<string, ?int> código Astrea do usuário => id no Holocron */
    private array $usuarios = [];

    /** @var array<string, int> código Astrea do usuário => id no Holocron (só os achados, sem o padrão) */
    private array $usuariosAchados = [];

    /** @var array<string, string> */
    private array $acoes = [];

    /** @var array<string, string> */
    private array $varas = [];

    /** @var array<string, array{nome: string, tipo: string}> */
    private array $qualificacoesAstrea = [];

    /** @var array<string, string> código da etiqueta => nome */
    private array $etiquetasAstrea = [];

    /** @var array<string, string> código da lista => nome */
    private array $listasAstrea = [];

    /** @var array<string, int> */
    private array $contagem = [];

    /** @var array<string, int> colunas que vieram no arquivo em leitura */
    private array $presentes = [];

    /** @var list<string> */
    private array $avisos = [];

    /** @var (callable(string): void)|null */
    private $progresso = null;

    private ?Carbon $dataDoBackup = null;

    public function __construct(private Auditoria $auditoria) {}

    /**
     * @param  list<string>  $pastas  backups em ordem (total, depois os diferenciais)
     * @param  (callable(string): void)|null  $progresso
     * @return array{contagem: array<string, int>, avisos: list<string>}
     */
    public function importar(array $pastas, ?int $usuarioPadrao = null, ?callable $progresso = null): array
    {
        $this->progresso = $progresso;
        $this->carregarMapa();

        Importacao::durante(function () use ($pastas, $usuarioPadrao): void {
            foreach ($pastas as $pasta) {
                $this->pasta = rtrim($pasta, '/\\');
                $this->dataDoBackup = $this->dataDoBackup($pasta);
                $this->informar('Backup: '.basename($this->pasta));

                $this->carregarUsuarios($usuarioPadrao);
                $this->carregarTabelasAuxiliares();
                $this->importarContatos();
                $this->importarProcessos();
                $this->importarTarefas();
                $this->importarEventos();
                $this->importarAudiencias();
                $this->importarPublicacoes();
                $this->importarHistoricos();
            }
        });

        $this->unirContatosDeMesmoNome();
        $this->vincularPastasDoOnedrive();

        $this->auditoria->registrar(
            acao: AcaoAuditoria::Criar,
            entidade: 'importacao_astrea',
            dadosDepois: ['backups' => array_map('basename', $pastas), 'contagem' => $this->contagem, 'avisos' => count($this->avisos)],
        );

        return ['contagem' => $this->contagem, 'avisos' => $this->avisos];
    }

    /**
     * Une os cadastros de mesmo nome ao fim da importação (o mesmo que astrea:unir-contatos faz à mão).
     * Não derruba a importação se falhar: registra o aviso.
     */
    private function unirContatosDeMesmoNome(): void
    {
        try {
            $resultado = app(UniaoDeContatos::class)->unirDuplicados();
            $this->informar('Cadastros de mesmo nome unidos: '.$resultado['unidos'].' em '.$resultado['grupos'].' grupos · pastas mantidas: '.$resultado['pastasMantidas']);
        } catch (Throwable $erro) {
            $this->avisar('União de cadastros de mesmo nome não concluída: '.$erro->getMessage());
        }
    }

    /**
     * Liga a pasta de cada cliente no OneDrive ao fim da importação, sem depender de comando manual.
     * Sem OneDrive conectado, só registra o aviso: a importação não falha por isso.
     */
    private function vincularPastasDoOnedrive(): void
    {
        try {
            $resultado = app(VinculoPastasAstrea::class)->vincular();

            if ($resultado === null) {
                $this->avisar('Pastas do OneDrive não ligadas: o OneDrive não está conectado neste ambiente.');

                return;
            }

            $this->informar('Pastas do OneDrive ligadas: '.$resultado['ligados'].' · já ligadas: '.$resultado['jaLigados'].' · sem pasta: '.count($resultado['semPasta']));

            if ($resultado['semNomeCorrespondente'] !== []) {
                $this->avisar('Pasta sem cliente de mesmo nome (ligar à mão): '.implode(', ', array_slice($resultado['semNomeCorrespondente'], 0, 50)));
            }
        } catch (Throwable $erro) {
            $this->avisar('Pastas do OneDrive não ligadas: '.$erro->getMessage());
        }
    }

    // ---------------------------------------------------------------- etapas

    private function carregarUsuarios(?int $usuarioPadrao): void
    {
        $linhas = iterator_to_array($this->ler('Usuário.csv'), false);

        // O nome completo do usuário fica no contato ligado a ele no Astrea.
        $codigosDosContatos = array_flip(array_filter(array_column($linhas, 'Contato')));
        $nomes = [];

        if ($codigosDosContatos !== []) {
            foreach ($this->ler('Contatos.csv') as $contato) {
                if (isset($codigosDosContatos[$contato['Código']])) {
                    $nomes[$contato['Código']] = trim($contato['Nome']);
                }
            }
        }

        foreach ($linhas as $linha) {
            $email = mb_strtolower(trim($linha['Login']));
            $nome = $nomes[$linha['Contato']] ?? '';
            $nomeBusca = NormalizadorBusca::normalizar($nome);
            $usuario = ($email !== '' ? User::query()->whereRaw('lower(email) = ?', [$email])->first() : null)
                ?? ($nomeBusca !== '' ? User::query()->where('name_busca', $nomeBusca)->first() : null);

            if ($usuario === null && ! array_key_exists($linha['Código'], $this->usuarios)) {
                $this->avisar('Usuário do Astrea sem correspondente no Holocron: '.($nome ?: $linha['Apelido'])." ({$email})".($usuarioPadrao ? '; usado o usuário padrão.' : '.'));
            }

            $this->usuarios[$linha['Código']] = $usuario?->id ?? $usuarioPadrao;

            if ($usuario !== null) {
                $this->usuariosAchados[$linha['Código']] = $usuario->id;
            }
        }
    }

    private function carregarTabelasAuxiliares(): void
    {
        foreach ($this->ler('Ações.csv') as $linha) {
            $this->acoes[$linha['Código']] = trim($linha['Nome']);
        }

        foreach ($this->ler('Varas.csv') as $linha) {
            $this->varas[$linha['Código']] = trim($linha['Nome']);
        }

        foreach ($this->ler('Qualificações.csv') as $linha) {
            $this->qualificacoesAstrea[$linha['Código']] = ['nome' => trim($linha['Nome']), 'tipo' => trim($linha['Tipo'])];
        }

        foreach ($this->ler('Etiquetas.csv') as $linha) {
            $nome = Str::limit(trim($linha['Texto']), 60, '');
            $this->etiquetasAstrea[$linha['Código']] = $nome;

            if ($nome === '') {
                continue;
            }

            // A etiqueta entra com a cor do Astrea; no diferencial, só muda o que veio.
            $etiqueta = Etiqueta::withTrashed()->firstOrNew(['nome_busca' => NormalizadorBusca::normalizar($nome)], ['nome' => $nome]);
            $cor = trim($linha['Cor'] ?? '');

            if (preg_match('/^#[0-9A-Fa-f]{6}$/', $cor)) {
                $etiqueta->cor = strtoupper($cor);
            }

            if (isset($this->presentes['Ativa'])) {
                $etiqueta->ativo = $linha['Ativa'] !== 'Não';
            }

            if (! $etiqueta->exists || $etiqueta->isDirty()) {
                $etiqueta->save();
            }
        }

        foreach ($this->ler('Listas de tarefa.csv') as $linha) {
            $this->listasAstrea[$linha['Código']] = trim($linha['Nome']);
        }
    }

    private function importarContatos(): void
    {
        $this->informar('Contatos…');

        foreach ($this->ler('Contatos.csv') as $linha) {
            $this->protegido('contato', $linha['Código'], function () use ($linha): void {
                $tipo = $linha['Tipo do contato'] === 'Pessoa Jurídica' ? TipoPessoa::Juridica : TipoPessoa::Fisica;
                $dados = [
                    'tipo_pessoa' => $tipo,
                    'perfil' => $linha['Classificação'] === 'Cliente' ? PerfilContato::Cliente : PerfilContato::Contato,
                    'nome' => $this->texto($linha['Nome'], 255) ?? '(sem nome)',
                    'nome_fantasia' => $tipo === TipoPessoa::Juridica ? $this->texto($linha['Apelido'], 255) : null,
                    'rg' => $this->texto($linha['RG'], 20),
                    'ctps' => $this->texto($linha['CTPS'], 30),
                    'pis' => $this->digitos($linha['PIS'], 11),
                    'titulo_eleitor' => $this->digitos($linha['Título de eleitor'], 12),
                    'cnh' => $this->digitos($linha['CNH'], 11),
                    'certificado_reservista' => $this->texto($linha['Certidão reservista'], 30),
                    'data_nascimento' => $this->nascimento($linha),
                    'profissao' => $this->texto($linha['Ocupação'], 100),
                    'estado_civil' => $this->estadoCivil($linha['Estado civil']),
                    'nome_mae' => $this->texto($linha['Nome da mãe'], 255),
                    'nome_pai' => $this->texto($linha['Nome do pai'], 255),
                    'naturalidade' => $this->texto($linha['Naturalidade'], 100),
                    'nacionalidade' => $this->texto($linha['Nacionalidade'], 60),
                    'atividade_economica' => $this->texto($linha['Atividade econômica'], 255),
                    'observacoes' => $this->texto($linha['Comentário']),
                ];

                $existente = $this->achar('contato', $linha['Código']);

                if ($existente instanceof Contato) {
                    // Diferencial: atualiza os dados; telefones, e-mails e endereços já vieram.
                    $existente->fill(array_filter($dados, fn (mixed $valor): bool => $valor !== null))->save();
                    $this->contar('contatos atualizados');

                    return;
                }

                $documento = CpfCnpj::digitos($linha['CPF']);

                if ($documento !== '') {
                    if (CpfCnpj::valido($documento) && ! Contato::withTrashed()->where('cpf_cnpj', $documento)->exists()) {
                        $dados['cpf_cnpj'] = $documento;
                    } else {
                        $dados['observacoes'] = trim(($dados['observacoes'] ?? '')."\nCPF/CNPJ no Astrea: {$linha['CPF']} (inválido ou repetido).");
                        $this->avisar("Contato {$linha['Nome']}: CPF/CNPJ inválido ou repetido ({$linha['CPF']}), guardado nas observações.");
                    }
                }

                $contato = new Contato($dados);
                $contato->created_at = $this->data($linha['Data de criação'] ?? null);
                $contato->save();
                $this->registrar('contato', $linha['Código'], $contato);
                $this->contar('contatos');

                $this->telefones($contato, $linha);
                $this->emails($contato, $linha);
                $this->enderecos($contato, $linha);
            });
        }
    }

    private function importarProcessos(): void
    {
        $this->informar('Processos, casos (como processos) e atendimentos…');
        $vinculos = [];

        foreach ($this->ler('Processos.csv') as $linha) {
            $this->protegido('processo', $linha['Código'], function () use ($linha, &$vinculos): void {
                $registro = match ($linha['Tipo']) {
                    'Caso' => $this->caso($linha),
                    'Atendimento' => $this->atendimento($linha),
                    default => $this->processo($linha),
                };

                if ($registro === null) {
                    return;
                }

                $this->pessoasDoRegistro($registro, $linha);

                // O tipo do Astrea (Recurso, Incidente, Processo) define o vínculo; Incidente e demais pais viram desdobramento.
                $tipoPai = $linha['Tipo'] === 'Recurso' ? TipoVinculoProcesso::Recurso : TipoVinculoProcesso::Desdobramento;

                foreach (['Processo Pai Id' => $tipoPai, 'Apenso à' => TipoVinculoProcesso::Apenso] as $coluna => $tipo) {
                    if (filled($linha[$coluna]) && $linha[$coluna] !== $linha['Código'] && $registro instanceof Processo) {
                        $vinculos[] = [$linha[$coluna], $registro, $tipo];
                    }
                }
            });
        }

        // Vínculos entre processos depois que todos existem.
        foreach ($vinculos as [$codigoPrincipal, $processo, $tipo]) {
            $principal = $this->achar('processo', $codigoPrincipal);

            if ($principal instanceof Processo) {
                [$principal, $processo, $tipo] = $this->orientarApenso($principal, $processo, $tipo);
            }

            if ($principal instanceof Processo && $principal->id !== $processo->id
                && ! ProcessoVinculo::query()->where('processo_principal_id', $principal->id)->where('processo_id', $processo->id)->exists()) {
                ProcessoVinculo::create(['processo_principal_id' => $principal->id, 'processo_id' => $processo->id, 'tipo' => $tipo, 'observacao' => 'Importado do Astrea']);
                $this->contar('vínculos entre processos');
            }
        }
    }

    /**
     * Regra de 2º grau: um número que termina em .0000 (TJ) é recurso do processo de 1º grau de origem.
     * O Astrea às vezes grava "apenso" ou com a direção invertida; aqui isso é corrigido.
     *
     * @return array{0: Processo, 1: Processo, 2: TipoVinculoProcesso}
     */
    private function orientarApenso(Processo $principal, Processo $processo, TipoVinculoProcesso $tipo): array
    {
        if ($tipo !== TipoVinculoProcesso::Apenso) {
            return [$principal, $processo, $tipo];
        }

        $principalEhSegundoGrau = $this->segundoGrau($principal);
        $processoEhSegundoGrau = $this->segundoGrau($processo);

        // Pai de 2º grau e filho de 1º grau: o de 2º grau é o recurso, e o de 1º grau é a origem.
        if ($principalEhSegundoGrau && ! $processoEhSegundoGrau) {
            return [$processo, $principal, TipoVinculoProcesso::Recurso];
        }

        // Filho de 2º grau e pai de 1º grau: é recurso, com a direção certa.
        if ($processoEhSegundoGrau && ! $principalEhSegundoGrau) {
            return [$principal, $processo, TipoVinculoProcesso::Recurso];
        }

        return [$principal, $processo, $tipo];
    }

    private function fundido(string $codigo): bool
    {
        $registro = ImportacaoExterna::query()->where('origem', self::ORIGEM)->where('entidade', 'processo')->where('codigo_externo', $codigo)->first();

        return ($registro?->dados['fundido'] ?? false) === true;
    }

    private function segundoGrau(Processo $processo): bool
    {
        $numero = preg_replace('/\D/', '', (string) ($processo->numero_cnj ?? $processo->numero_externo));

        return strlen($numero) === 20 && str_ends_with($numero, '0000');
    }

    /**
     * Tipo de ação é o Título do processo no Astrea. O código de "Tipo de ação" só entra
     * quando o título vem vazio (o catálogo do Astrea não bate com a tela em alguns casos).
     *
     * @param  array<string, string>  $linha
     */
    private function tipoDeAcao(array $linha): ?string
    {
        $titulo = trim((string) ($linha['Titulo'] ?? ''));

        return $titulo !== '' ? $titulo : ($this->acoes[$linha['Tipo de ação']] ?? null);
    }

    private function processo(array $linha): ?Processo
    {
        $numero = NumeroCnj::normalizar($linha['Número do processo']);
        $valido = $numero !== null && NumeroCnj::valido($numero);
        $existente = $this->achar('processo', $linha['Código']);

        // Recurso autuado em apartado tem processo próprio (Resolução CNJ 65/2008). Se o Astrea repete o
        // número do pai, ele fica sem CNJ e guarda o número em numero_externo, até o número real ser conhecido.
        $recursoComMesmoNumero = false;

        // Mesmo número CNJ em dois registros do Astrea: vira um processo só (D09).
        if (! $existente instanceof Processo && $valido) {
            $mesmoNumero = Processo::withTrashed()->where('numero_cnj', $numero)->first();

            if ($mesmoNumero !== null && $linha['Tipo'] === 'Recurso') {
                $recursoComMesmoNumero = true;
            } elseif ($mesmoNumero !== null) {
                $this->registrar('processo', $linha['Código'], $mesmoNumero, ['fundido' => true, 'pasta' => $linha['Pasta']]);
                $this->contar('processos com CNJ repetido (unidos)');
                $this->avisar("CNJ {$linha['Número do processo']} aparece mais de uma vez no Astrea; unido ao processo já importado".(filled($linha['Pasta']) ? " (pasta {$linha['Pasta']})." : '.'));

                return $mesmoNumero;
            }
        }

        $objeto = collect([$linha['Titulo'], $linha['Descrição'], $linha['Observação'], $linha['Decisão da Ficha do Processo']])
            ->map(fn (string $parte): string => trim($parte))->filter()->unique()->implode("\n\n");

        if (! $valido && filled($linha['Número do processo'])) {
            $objeto = trim("Número no Astrea: {$linha['Número do processo']}\n\n".$objeto);
            $this->avisar("Processo {$linha['Número do processo']} (pasta {$linha['Pasta']}): número fora do padrão CNJ, importado como extrajudicial.");
        }

        $dados = [
            'tipo' => $valido ? TipoProcesso::Judicial : TipoProcesso::Extrajudicial,
            'numero_cnj' => $valido && ! $recursoComMesmoNumero ? $numero : null,
            'numero_externo' => $recursoComMesmoNumero ? $numero : null,
            'tribunal' => $valido && ! $recursoComMesmoNumero ? $this->tribunal($numero) : null,
            'orgao_julgador' => $this->texto($this->varas[$linha['Nome da Vara']] ?? $linha['Nome da Vara'], 255),
            'instancia' => match (trim($linha['Instância'])) {
                '1' => InstanciaProcesso::PrimeiroGrau,
                '2' => InstanciaProcesso::SegundoGrau,
                default => null,
            },
            'area_id' => $this->area($linha, $numero),
            'tipo_acao' => $this->texto($this->tipoDeAcao($linha), 255),
            'objeto' => $objeto !== '' ? $objeto : null,
            'valor_causa' => $this->valor($linha['Valor']),
            // D70: inativo vira Encerrado e Concluído; ativo vira Ativo em andamento.
            'situacao' => $linha['Status'] === 'Inativo' ? SituacaoProcesso::Encerrado : SituacaoProcesso::Ativo,
            'etapa' => $linha['Status'] === 'Inativo' ? EtapaProcesso::Concluido : EtapaProcesso::EmAndamento,
            'data_distribuicao' => $this->data($linha['Data de distribuição'])?->toDateString(),
            'nivel_acesso' => $linha['Acesso'] === 'Equipe' ? NivelAcesso::Privado : NivelAcesso::Publico,
            'codigo_pasta' => $this->texto($linha['Pasta'], 30),
            'criado_por' => $this->usuarios[$linha['Quem criou']] ?? null,
        ];

        if ($existente instanceof Processo) {
            // Linha fundida (mesmo CNJ de outro registro): não sobrescreve o processo principal numa nova passada.
            if ($this->fundido($linha['Código'])) {
                return $existente;
            }

            $existente->fill($this->soPresentes($dados, [
                'orgao_julgador' => 'Nome da Vara', 'instancia' => 'Instância', 'tipo_acao' => 'Tipo de ação', 'valor_causa' => 'Valor',
                'situacao' => 'Status', 'etapa' => 'Status', 'data_distribuicao' => 'Data de distribuição', 'nivel_acesso' => 'Acesso', 'codigo_pasta' => 'Pasta',
                'criado_por' => 'Quem criou',
            ]))->save();
            $this->contar('processos atualizados');

            return $existente;
        }

        $processo = new Processo($dados);
        $processo->created_at = $this->data($linha['Data de criação']);
        $processo->save();
        $this->registrar('processo', $linha['Código'], $processo);
        $this->contar('processos');
        $this->etiquetar($processo, $linha['Etiquetas']);

        return $processo;
    }

    /**
     * Caso do Astrea vira processo extrajudicial (sem CNJ) na etapa Em andamento. Caso inativo vira Concluído.
     */
    private function caso(array $linha): ?Processo
    {
        $existente = $this->achar('processo', $linha['Código']);
        $inativo = $linha['Status'] === 'Inativo';
        $dados = [
            'tipo' => TipoProcesso::Extrajudicial,
            'objeto' => $this->descricao($linha) ?? '(sem descrição)',
            'situacao' => $inativo ? SituacaoProcesso::Encerrado : SituacaoProcesso::Ativo,
            'etapa' => $inativo ? EtapaProcesso::Concluido : EtapaProcesso::EmAndamento,
            'area_id' => $this->area($linha, null),
            'criado_por' => $this->usuarios[$linha['Quem criou']] ?? null,
        ];

        if ($existente instanceof Processo) {
            $existente->fill($this->soPresentes($dados, ['situacao' => 'Status', 'etapa' => 'Status', 'criado_por' => 'Quem criou']))->save();
            $this->contar('casos atualizados');

            return $existente;
        }

        $processo = new Processo($dados);
        $processo->created_at = $this->data($linha['Data de criação']);
        $processo->save();
        $this->registrar('processo', $linha['Código'], $processo);
        $this->contar('casos (como processos)');

        return $processo;
    }

    private function atendimento(array $linha): ?Atendimento
    {
        $existente = $this->achar('processo', $linha['Código']);

        if ($existente instanceof Atendimento) {
            $this->contar('atendimentos atualizados');

            return $existente;
        }

        $atendimento = new Atendimento([
            'descricao' => $this->descricao($linha) ?? '(sem descrição)',
            'realizado_em' => $this->data($linha['Data de criação']),
            'area_id' => $this->area($linha, null),
        ]);
        $atendimento->created_at = $this->data($linha['Data de criação']);
        $atendimento->save();
        $this->registrar('processo', $linha['Código'], $atendimento);
        $this->contar('atendimentos');

        return $atendimento;
    }

    /**
     * Clientes, partes e usuários de um processo ou atendimento.
     */
    private function pessoasDoRegistro(Model $registro, array $linha): void
    {
        $usuarios = $this->usuariosDe([$linha['Responsável'], ...$this->lista($linha['Usuários'])]);

        if ($usuarios !== []) {
            $registro->responsaveis()->syncWithoutDetaching($usuarios);
        }

        $clientes = $this->lista($linha['Clientes']);
        $qualificacoesClientes = $this->lista($linha['Qualificações dos clientes']);
        $principais = $this->lista($linha['Cliente principal']);

        if ($registro instanceof Atendimento) {
            foreach ($clientes as $posicao => $codigo) {
                $contato = $this->achar('contato', $codigo);

                if ($contato instanceof Contato) {
                    $registro->contatos()->syncWithoutDetaching([$contato->id => ['principal' => $posicao === 0]]);
                }
            }

            return;
        }

        $qualificacaoCliente = $this->qualificacaoCliente();

        foreach ($clientes as $posicao => $codigo) {
            $contato = $this->achar('contato', $codigo);

            if (! $contato instanceof Contato) {
                continue;
            }

            $this->ligarContato($registro, $contato, $qualificacaoCliente, ($principais[$posicao] ?? '') === 'Sim' || $posicao === 0);

            if ($contato->perfil !== PerfilContato::Cliente) {
                $contato->update(['perfil' => PerfilContato::Cliente]);
            }
        }

        $qualificacoesPartes = $this->lista($linha['Qualificações das partes']);
        $partesPrincipais = $this->lista($linha['Parte principal']);

        foreach ($this->lista($linha['Contatos das partes']) as $posicao => $codigo) {
            $contato = $this->achar('contato', $codigo);

            if ($contato instanceof Contato) {
                $qualificacao = $this->qualificacao($qualificacoesPartes[$posicao] ?? null);
                $this->ligarContato($registro, $contato, $qualificacao, ($partesPrincipais[$posicao] ?? '') === 'Sim');
            }
        }
    }

    private function importarTarefas(): void
    {
        $this->informar('Tarefas…');
        $listaPadrao = null;

        foreach ($this->ler('Tarefas.csv') as $linha) {
            $this->protegido('tarefa', $linha['Código'], function () use ($linha, &$listaPadrao): void {
                [$titulo, $detalhes] = $this->tituloEDetalhes($linha['Descrição']);
                $feita = $linha['Realizada'] === 'Sim';
                $responsaveis = $this->usuariosDe([$linha['Responsável'], ...$this->lista($linha['Envolvidos'])]);
                $fim = $this->data($linha['Data fim']);
                $dados = [
                    'descricao' => $titulo,
                    'detalhes' => $detalhes,
                    'data' => ($this->data($linha['Data de vencimento']) ?? $this->data($linha['Data de criação']) ?? now())->toDateString(),
                    'prioridade' => match ($linha['Prioridade']) {
                        'Baixa' => PrioridadeTarefa::Baixa,
                        'Média' => PrioridadeTarefa::Media,
                        default => PrioridadeTarefa::Alta,
                    },
                    'situacao' => $feita ? SituacaoTarefa::Concluida : SituacaoTarefa::Pendente,
                    'concluida_em' => $feita ? ($fim ?? $this->data($linha['Data da última alteração'])) : null,
                    'concluida_por' => $feita ? ($this->usuarios[$linha['Quem alterou o status']] ?? $responsaveis[0] ?? null) : null,
                ];

                $existente = $this->achar('tarefa', $linha['Código']);

                if ($existente instanceof Tarefa) {
                    $existente->fill($this->soPresentes($dados, [
                        'descricao' => 'Descrição', 'detalhes' => 'Descrição', 'data' => 'Data de vencimento', 'prioridade' => 'Prioridade',
                        'situacao' => 'Realizada', 'concluida_em' => 'Realizada', 'concluida_por' => 'Realizada',
                    ]))->save();
                    $existente->responsaveis()->syncWithoutDetaching($responsaveis);
                    $this->contar('tarefas atualizadas');

                    if (isset($this->presentes['Comentários'])) {
                        $this->comentarios($existente, $linha);
                    }

                    return;
                }

                $listaPadrao ??= $this->listaDeTarefas('Astrea');
                $lista = collect($this->lista($linha['Listas de tarefa']))
                    ->map(fn (string $codigo): ?string => $this->listasAstrea[$codigo] ?? null)
                    ->filter()->first();

                $tarefa = new Tarefa([
                    ...$dados,
                    ...$this->vinculoDe($linha['Processo']),
                    'lista_id' => $lista !== null ? $this->listaDeTarefas($lista)->id : $listaPadrao->id,
                    'criado_por' => $this->usuarios[$linha['Quem criou']] ?? null,
                ]);
                $tarefa->created_at = $this->data($linha['Data de criação']);
                $tarefa->save();
                $tarefa->responsaveis()->syncWithoutDetaching($responsaveis);
                $this->registrar('tarefa', $linha['Código'], $tarefa);
                $this->contar('tarefas');
                $this->etiquetar($tarefa, $linha['Etiquetas']);
                $this->comentarios($tarefa, $linha);
            });
        }
    }

    private function importarEventos(): void
    {
        $this->informar('Eventos…');

        foreach ($this->ler('Eventos.csv') as $linha) {
            $this->protegido('evento', $linha['Código'], function () use ($linha): void {
                $inicio = $this->data(trim($linha['Data de início']).' '.trim($linha['Hora de início']));
                $dados = [
                    'titulo' => Str::limit(Str::squish($linha['Descrição']) ?: '(sem título)', 250, '…'),
                    'descricao' => $this->texto($linha['Detalhes']),
                    'inicio' => $inicio ?? now(),
                    'fim' => $this->data(trim($linha['Data de término']).' '.trim($linha['Hora de fim'])),
                    'dia_inteiro' => $linha['Dia inteiro'] === 'Sim',
                    'situacao' => match ($linha['Status']) {
                        'Feito' => SituacaoEvento::Realizado,
                        'Cancelado' => SituacaoEvento::Cancelado,
                        default => SituacaoEvento::Agendado,
                    },
                ];
                $responsaveis = $this->usuariosDe([$linha['Responsável'], ...$this->lista($linha['Envolvidos'])]);
                $existente = $this->achar('evento', $linha['Código']);

                if ($existente instanceof Evento) {
                    $existente->fill($this->soPresentes($dados, [
                        'titulo' => 'Descrição', 'descricao' => 'Detalhes', 'inicio' => 'Data de início', 'fim' => 'Data de término', 'dia_inteiro' => 'Dia inteiro', 'situacao' => 'Status',
                    ]))->save();
                    $this->contar('eventos atualizados');

                    return;
                }

                $evento = Evento::create([...$dados, ...$this->vinculoDe($linha['Processo']), 'criado_por' => $this->usuarios[$linha['Quem criou']] ?? null]);
                $evento->responsaveis()->syncWithoutDetaching($responsaveis);
                $this->registrar('evento', $linha['Código'], $evento);
                $this->contar('eventos');
                $this->etiquetar($evento, $linha['Etiquetas']);
            });
        }
    }

    private function importarAudiencias(): void
    {
        $this->informar('Audiências…');

        foreach ($this->ler('Audiências.csv') as $linha) {
            $this->protegido('audiencia', $linha['Código'], function () use ($linha): void {
                if ($this->achar('audiencia', $linha['Código']) !== null) {
                    return;
                }

                $quando = $this->data(trim($linha['Data de início']).' '.trim($linha['Hora de início'])) ?? $this->data($linha['Data de início']) ?? now();
                $local = collect([$linha['Fórum'], $linha['Endereço'], $linha['Sala do Fórum']])->map(fn (string $parte): string => trim($parte))->filter()->implode(' · ');
                $vinculo = $this->vinculoDe($linha['Processo']);
                $responsaveis = $this->usuariosDe([$linha['Responsável'], ...$this->lista($linha['Envolvidos'])]);
                $nome = Str::squish($linha['Nome']);

                // Audiência sem processo vira evento na agenda.
                if (! isset($vinculo['processo_id'])) {
                    $evento = Evento::create([
                        ...$vinculo,
                        'titulo' => Str::limit('Audiência: '.($nome ?: 'sem nome'), 250, '…'),
                        'descricao' => $this->texto($this->semMarcacao($linha['Comentários'])),
                        'inicio' => $quando,
                        'local' => $this->texto($local, 255),
                        'situacao' => $linha['Status'] === 'Feito' ? SituacaoEvento::Realizado : SituacaoEvento::Agendado,
                    ]);
                    $evento->responsaveis()->syncWithoutDetaching($responsaveis);
                    $this->registrar('audiencia', $linha['Código'], $evento);
                    $this->contar('audiências sem processo (como evento)');

                    return;
                }

                $texto = mb_strtolower(Str::ascii($nome.' '.$local.' '.$linha['Comentários']));
                $audiencia = Audiencia::create([
                    ...array_intersect_key($vinculo, ['processo_id' => true]),
                    'tipo' => match (true) {
                        str_contains($texto, 'concilia') || str_contains($texto, 'mediac') => TipoAudiencia::Conciliacao,
                        str_contains($texto, 'instruc') => TipoAudiencia::Instrucao,
                        str_contains($texto, 'julgamento') => TipoAudiencia::Julgamento,
                        str_contains($texto, 'oitiva') => TipoAudiencia::Oitiva,
                        default => TipoAudiencia::Una,
                    },
                    'data_hora' => $quando,
                    'modalidade' => preg_match('/virtual|videoconf|remot|teams|zoom|meet/', $texto) === 1 ? ModalidadeAudiencia::Remota : ModalidadeAudiencia::Presencial,
                    'local' => $this->texto($local, 255),
                    'situacao' => $linha['Status'] === 'Feito' ? SituacaoAudiencia::Realizada : SituacaoAudiencia::Designada,
                    'observacoes' => collect([$nome, $this->semMarcacao($linha['Comentários'])])->map(fn (string $parte): string => trim($parte))->filter()->implode("\n\n") ?: null,
                    'criado_por' => $this->usuarios[$linha['Quem criou']] ?? null,
                ]);
                $audiencia->responsaveis()->syncWithoutDetaching($responsaveis);
                $this->registrar('audiencia', $linha['Código'], $audiencia);
                $this->contar('audiências');
            });
        }
    }

    private ?IndiceDeHistorico $indiceHistorico = null;

    private function importarPublicacoes(): void
    {
        $this->indiceHistorico = IndiceDeHistorico::carregar();
        $this->informar('Publicações…');
        $limite = ($this->dataDoBackup ?? now())->copy()->subDays(self::DIAS_PUBLICACAO_PENDENTE);

        foreach ($this->ler('Publicações.csv') as $linha) {
            $this->protegido('publicacao', $linha['Código'], function () use ($linha, $limite): void {
                if ($this->achar('publicacao', $linha['Código']) !== null) {
                    return;
                }

                $vinculo = $this->vinculoDe($linha['Processo']);
                $processo = isset($vinculo['processo_id']) ? Processo::query()->find($vinculo['processo_id']) : null;
                preg_match('/\d{7}-?\d{2}\.?\d{4}\.?\d\.?\d{2}\.?\d{4}/', $linha['Matéria'], $cnj);
                $numero = NumeroCnj::normalizar($cnj[0] ?? null);
                $coletada = $this->data($linha['Data de lançamento']) ?? $this->data($linha['Data publicacao']) ?? now();
                $tratada = $linha['Status'] === 'Tratada' || $coletada->lt($limite);
                $dataPublicacao = $this->data($linha['Data divulgacao']) ?? $this->data($linha['Data publicacao']) ?? $coletada;

                if ($processo !== null && $this->indiceHistorico->jaExiste($processo->id, $dataPublicacao, $linha['Matéria'])) {
                    $this->contar('publicações já existentes no histórico (ignoradas)');

                    return;
                }

                try {
                    $publicacao = Publicacao::create([
                        'fonte' => FontePublicacao::Astrea,
                        'id_externo' => $linha['Código'],
                        'tribunal' => $processo?->tribunal ?? ($numero ? $this->tribunal($numero) : null) ?? 'ASTREA',
                        'numero_processo_bruto' => $numero,
                        'processo_id' => $processo?->id,
                        'orgao' => $this->texto(collect([$linha['Orgão'], $linha['Vara']])->map(fn (string $parte): string => trim($parte))->filter()->unique()->implode(' · '), 255),
                        'data_disponibilizacao' => $this->data($linha['Data divulgacao'])?->toDateString(),
                        'data_publicacao' => $this->data($linha['Data publicacao'])?->toDateString(),
                        'conteudo' => $linha['Matéria'],
                        'coletado_em' => $coletada,
                        'situacao' => $tratada ? SituacaoPublicacao::Tratada : SituacaoPublicacao::NaoTratada,
                        'tratada_em' => $tratada ? $coletada : null,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    $this->contar('publicações repetidas (ignoradas)');

                    return;
                }

                if ($processo !== null) {
                    $this->indiceHistorico->registrar($processo->id, $dataPublicacao, $linha['Matéria']);
                }

                $this->registrar('publicacao', $linha['Código'], $publicacao);
                $this->contar($tratada ? 'publicações (tratadas)' : 'publicações (a tratar)');
            });
        }
    }

    /**
     * 215 mil linhas: andamentos em lote, sem auditoria por linha (um registro
     * de auditoria resume a importação). Históricos de caso (agora processo) vão
     * como movimentações do processo; de atendimento, para os registros do atendimento.
     */
    private function importarHistoricos(): void
    {
        $this->indiceHistorico ??= IndiceDeHistorico::carregar();
        $this->informar('Históricos (andamentos)…');
        $lote = [];
        $agora = now()->toDateTimeString();

        foreach ($this->ler('Históricos.csv') as $numero => $linha) {
            $registro = $this->mapa['processo'][$linha['Processo']] ?? null;
            $descricao = trim($linha['Descrição']);

            if ($registro === null || $descricao === '') {
                $this->contar('históricos sem processo (ignorados)');

                continue;
            }

            $data = $this->data($linha['Data']) ?? now();
            [$tipo, $id] = $registro;

            if ($tipo === 'processo') {
                if ($this->indiceHistorico->jaExiste($id, $data, $descricao)) {
                    $this->contar('históricos já existentes no processo (ignorados)');

                    continue;
                }

                $this->indiceHistorico->registrar($id, $data, $descricao);

                $lote[] = [
                    'processo_id' => $id,
                    'data' => $data->toDateTimeString(),
                    'descricao' => $descricao,
                    'fonte' => FontePublicacao::Astrea->value,
                    'codigo_movimento' => null,
                    'id_externo' => $linha['Código'],
                    'dados_estruturados' => json_encode(array_filter(['tipo' => $linha['Tipo'], 'instancia' => $linha['Número da Instância']]), JSON_UNESCAPED_UNICODE),
                    'chave_deduplicacao' => implode('|', [$id, $data->format('Y-m-d H:i:s'), '', hash('sha256', $descricao)]),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];

                if (count($lote) >= 1000) {
                    $this->contar('andamentos', DB::table('andamentos')->insertOrIgnore($lote));
                    $lote = [];
                    $this->informar("  {$numero} linhas lidas…");
                }

                continue;
            }

            if ($this->achar('historico', $linha['Código']) !== null) {
                continue;
            }

            $criado = Atendimento::query()->find($id)?->registros()->create(['texto' => $descricao, 'autor_id' => $this->usuarios[$linha['Responsável']] ?? null]);

            if ($criado !== null) {
                $this->registrar('historico', $linha['Código'], $criado);
                $this->contar('históricos de atendimentos');
            }
        }

        if ($lote !== []) {
            $this->contar('andamentos', DB::table('andamentos')->insertOrIgnore($lote));
        }
    }

    // ---------------------------------------------------------------- apoio

    /**
     * @return Generator<int, array<string, string>>
     */
    private function ler(string $arquivo): Generator
    {
        $caminho = $this->pasta.DIRECTORY_SEPARATOR.$arquivo;

        if (! is_file($caminho) || filesize($caminho) <= 1) {
            return;
        }

        $handle = fopen($caminho, 'r') ?: throw new RuntimeException("Não abriu {$caminho}.");
        $cabecalho = fgetcsv($handle, 0, ',', '"', '');
        $cabecalho[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cabecalho[0]);
        $total = count($cabecalho);
        // O diferencial traz só algumas colunas: as que faltam entram vazias, e
        // na atualização só mudam os campos das colunas presentes (tem()).
        $this->presentes = array_flip($cabecalho);
        $faltantes = array_fill_keys(self::COLUNAS, '');
        $numero = 0;

        while (($valores = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($valores === [null]) {
                continue;
            }

            $numero++;

            yield $numero => array_combine($cabecalho, array_slice(array_pad(array_map(fn (?string $valor): string => (string) $valor, $valores), $total, ''), 0, $total)) + $faltantes;
        }

        fclose($handle);
    }

    private function carregarMapa(): void
    {
        ImportacaoExterna::query()->where('origem', self::ORIGEM)->where('entidade', '!=', 'historico')
            ->each(function (ImportacaoExterna $item): void {
                $this->mapa[$item->entidade][$item->codigo_externo] = [$item->referencia_type, (int) $item->referencia_id];
            });
    }

    /**
     * @param  array<string, mixed>|null  $dados
     */
    private function registrar(string $entidade, string $codigo, Model $registro, ?array $dados = null): void
    {
        ImportacaoExterna::query()->updateOrCreate(
            ['origem' => self::ORIGEM, 'entidade' => $entidade, 'codigo_externo' => $codigo],
            ['referencia_type' => $registro->getMorphClass(), 'referencia_id' => $registro->getKey(), 'dados' => $dados],
        );

        if ($entidade !== 'historico') {
            $this->mapa[$entidade][$codigo] = [$registro->getMorphClass(), (int) $registro->getKey()];
        }
    }

    private function achar(string $entidade, ?string $codigo): ?Model
    {
        if (blank($codigo)) {
            return null;
        }

        if ($entidade === 'historico') {
            return ImportacaoExterna::query()->where('origem', self::ORIGEM)->where('entidade', 'historico')->where('codigo_externo', $codigo)->first();
        }

        [$tipo, $id] = $this->mapa[$entidade][$codigo] ?? [null, null];

        return $tipo === null ? null : Model::getActualClassNameForMorph($tipo)::query()->find($id);
    }

    /**
     * Uma linha com erro não para a importação: vira aviso.
     */
    private function protegido(string $entidade, string $codigo, callable $acao): void
    {
        try {
            DB::transaction($acao);
        } catch (Throwable $erro) {
            $this->contar("{$entidade}: erros");
            $this->avisar("Erro em {$entidade} {$codigo}: ".Str::limit($erro->getMessage(), 300));
        }
    }

    /**
     * Processo ou atendimento do código Astrea, como colunas de vínculo.
     *
     * @return array<string, int>
     */
    private function vinculoDe(?string $codigo): array
    {
        [$tipo, $id] = $this->mapa['processo'][(string) $codigo] ?? [null, null];

        return match ($tipo) {
            'processo' => ['processo_id' => $id],
            'atendimento' => ['atendimento_id' => $id],
            default => [],
        };
    }

    /**
     * @param  list<string>  $codigos
     * @return list<int>
     */
    private function usuariosDe(array $codigos): array
    {
        return array_values(array_unique(array_filter(array_map(fn (string $codigo): ?int => $this->usuarios[trim($codigo)] ?? null, $codigos))));
    }

    private function ligarContato(Model $registro, Contato $contato, Qualificacao $qualificacao, bool $principal): void
    {
        $existe = $registro->contatos()->where('contatos.id', $contato->id)->wherePivot('qualificacao_id', $qualificacao->id)->exists();

        if (! $existe) {
            $registro->contatos()->attach($contato->id, ['qualificacao_id' => $qualificacao->id, 'principal' => $principal]);
        }
    }

    private function qualificacaoCliente(): Qualificacao
    {
        return Qualificacao::query()->where('representa_cliente', true)->orderBy('id')->first()
            ?? Qualificacao::create(['nome' => 'Cliente', 'representa_cliente' => true]);
    }

    /**
     * Qualificação do Holocron pelo nome da do Astrea (Autora → Autor, Ré → Réu).
     * Nome desconhecido vira "Parte contrária" (passivo) ou "Terceiro interessado".
     */
    private function qualificacao(?string $codigo): Qualificacao
    {
        $astrea = $this->qualificacoesAstrea[(string) $codigo] ?? null;
        $nome = NormalizadorBusca::normalizar($astrea['nome'] ?? '');
        $nome = match ($nome) {
            'autora' => 'autor',
            're' => 'reu',
            'parte' => 'parte contraria',
            default => $nome,
        };

        $encontrada = $nome ? Qualificacao::query()->where('nome_busca', $nome)->first() : null;

        if ($encontrada !== null) {
            return $encontrada;
        }

        $generica = ($astrea['tipo'] ?? '') === 'Passivo' ? 'parte contraria' : 'terceiro interessado';

        return Qualificacao::query()->where('nome_busca', $generica)->first()
            ?? Qualificacao::create(['nome' => $generica === 'parte contraria' ? 'Parte contrária' : 'Terceiro interessado']);
    }

    /**
     * Área deduzida: prefixo da pasta (CR, E, ER, EC), justiça do número CNJ e
     * etiquetas. Sem pista, Cível.
     */
    private function area(array $linha, ?string $numero): int
    {
        $prefixo = preg_match('/^([A-Z]+)/', (string) $linha['Pasta'], $partes) === 1 ? $partes[1] : '';
        $etiquetas = collect($this->lista($linha['Etiquetas'] ?? ''))->map(fn (string $codigo): string => NormalizadorBusca::normalizar($this->etiquetasAstrea[$codigo] ?? '') ?? '')->implode(' ');
        $justica = $numero !== null ? substr($numero, 13, 1) : null;

        $nome = match (true) {
            $prefixo === 'CR' || str_contains($etiquetas, 'criminal') => 'Criminal',
            in_array($prefixo, ['E', 'ER', 'EC'], true) || $justica === '6' || str_contains($etiquetas, 'eleit') => 'Eleitoral',
            $justica === '5' || str_contains($etiquetas, 'trabalhista') => 'Trabalhista',
            str_contains($etiquetas, 'familia') => 'Família e Sucessões',
            str_contains($etiquetas, 'publico') => 'Administrativo',
            default => 'Cível',
        };

        return Area::query()->firstOrCreate(['nome_busca' => NormalizadorBusca::normalizar($nome)], ['nome' => $nome])->id;
    }

    /**
     * Sigla do tribunal pelo número CNJ (J.TR).
     */
    private function tribunal(string $numero): ?string
    {
        $ufs = ['01' => 'AC', '02' => 'AL', '03' => 'AP', '04' => 'AM', '05' => 'BA', '06' => 'CE', '07' => 'DF', '08' => 'ES', '09' => 'GO', '10' => 'MA', '11' => 'MT', '12' => 'MS', '13' => 'MG', '14' => 'PA', '15' => 'PB', '16' => 'PR', '17' => 'PE', '18' => 'PI', '19' => 'RJ', '20' => 'RN', '21' => 'RS', '22' => 'RO', '23' => 'RR', '24' => 'SC', '25' => 'SE', '26' => 'SP', '27' => 'TO'];
        $justica = substr($numero, 13, 1);
        $tr = substr($numero, 14, 2);

        return match ($justica) {
            '1' => 'STF',
            '3' => 'STJ',
            '4' => 'TRF'.(int) $tr,
            '5' => $tr === '00' ? 'TST' : 'TRT'.(int) $tr,
            '6' => $tr === '00' ? 'TSE' : (isset($ufs[$tr]) ? 'TRE-'.$ufs[$tr] : null),
            '8' => isset($ufs[$tr]) ? ($tr === '07' ? 'TJDFT' : 'TJ'.$ufs[$tr]) : null,
            default => null,
        };
    }

    private function descricao(array $linha): ?string
    {
        $texto = collect([$linha['Titulo'], $linha['Descrição'], $linha['Observação']])->map(fn (string $parte): string => trim($parte))->filter()->unique()->implode("\n\n");

        return $texto !== '' ? $texto : null;
    }

    /**
     * No Astrea a descrição da tarefa costuma ser "título, linha em branco,
     * detalhe". A primeira linha vira a descrição e o resto, os detalhes, com
     * as quebras de linha. Primeira linha longa demais vai inteira para os detalhes.
     *
     * @return array{0: string, 1: ?string}
     */
    private function tituloEDetalhes(string $texto): array
    {
        $texto = trim(str_replace(["\r\n", "\r"], "\n", $texto));

        if ($texto === '') {
            return ['(sem descrição)', null];
        }

        [$primeira, $resto] = array_pad(explode("\n", $texto, 2), 2, '');
        $primeira = Str::squish($primeira);
        $resto = trim(preg_replace("/\n{3,}/", "\n\n", $resto));

        if (mb_strlen($primeira) > 250) {
            return [Str::limit($primeira, 250, '…'), $texto];
        }

        return [$primeira, $resto !== '' ? $resto : null];
    }

    private function etiquetar(Model $registro, string $codigos): void
    {
        $ids = collect($this->lista($codigos))
            ->map(fn (string $codigo): ?string => $this->etiquetasAstrea[$codigo] ?? null)
            ->filter()
            ->map(fn (string $nome): int => Etiqueta::query()->firstOrCreate(['nome_busca' => NormalizadorBusca::normalizar(Str::limit($nome, 60, ''))], ['nome' => Str::limit($nome, 60, '')])->id)
            ->unique()->values()->all();

        if ($ids !== []) {
            $registro->etiquetas()->syncWithoutDetaching($ids);
        }
    }

    private function listaDeTarefas(string $nome): ListaTarefa
    {
        $nome = Str::limit(trim($nome), 80, '');

        return ListaTarefa::unica();
    }

    private function comentarios(Tarefa $tarefa, array $linha): void
    {
        if (trim($linha['Comentários']) === '') {
            return;
        }

        $textos = explode('; ', $linha['Comentários']);
        $datas = explode('; ', $linha['Data comentário']);
        $autores = explode('; ', $linha['Autor comentário']);

        // Separador ambíguo (o texto pode ter "; "): sem alinhar, vira um comentário só.
        if (count($textos) !== count($datas)) {
            $textos = [$linha['Comentários']];
            $datas = [$datas[0] ?? ''];
        }

        $repeticoes = [];

        foreach ($textos as $posicao => $texto) {
            if (trim($texto) === '') {
                continue;
            }

            // Chave estável: tarefa, data e autor (a posição muda se apagarem um comentário no Astrea).
            // Mesmo autor e mesma hora na mesma tarefa: a ordem entre eles desempata.
            $base = ($datas[$posicao] ?? '').'|'.($autores[$posicao] ?? '');
            $repeticoes[$base] = ($repeticoes[$base] ?? 0) + 1;
            $chave = $linha['Código'].':'.substr(hash('sha256', $base.'|'.$repeticoes[$base]), 0, 16);
            [$texto, $mencionados] = $this->mencoes($texto);
            $comentario = $this->achar('comentario', $chave)
                ?? $this->comentarioDeImportacaoAntiga($tarefa, $autores[$posicao] ?? '', $datas[$posicao] ?? '');
            $novo = ! $comentario instanceof TarefaComentario || ! $comentario->exists;

            if (! $novo && $this->achar('comentario', $chave) === null) {
                $this->registrar('comentario', $chave, $comentario);
            }

            if ($novo) {
                $comentario = $tarefa->comentarios()->make();
            }

            $comentario->fill(['texto' => $texto, 'mencionados' => $mencionados ?: null, 'autor_id' => $this->usuarios[$autores[$posicao] ?? ''] ?? null]);
            $comentario->created_at = $this->dataUtc($datas[$posicao] ?? '') ?? $comentario->created_at;
            $comentario->save();

            if ($novo) {
                $this->registrar('comentario', $chave, $comentario);
                $this->contar('comentários de tarefas');
            } else {
                $this->contar('comentários atualizados');
            }
        }
    }

    /**
     * Menção do Astrea "@[Nome](código do usuário)" vira "@Nome" (o nome do
     * usuário no Holocron, quando achado), com o id em mencionados. Sem aviso:
     * a importação não notifica.
     *
     * @return array{0: string, 1: list<int>}
     */
    private function mencoes(string $texto): array
    {
        $ids = [];
        $nomes = once(fn () => User::query()->pluck('name', 'id')->all());

        $texto = preg_replace_callback('/@\[([^\]]+)\](?:\(([^)\s]+)\))?/u', function (array $achado) use (&$ids, $nomes): string {
            $id = isset($achado[2]) ? ($this->usuariosAchados[$achado[2]] ?? null) : null;

            if ($id !== null) {
                $ids[] = $id;

                return '@'.($nomes[$id] ?? trim($achado[1]));
            }

            return '@'.trim($achado[1]);
        }, trim($texto));

        return [$texto, array_values(array_unique([...$ids, ...Mencoes::extrair($texto)]))];
    }

    /**
     * Comentário gravado por uma importação anterior a esta versão (sem chave
     * própria e com a hora em UTC): achado pela tarefa, autor e hora antiga,
     * para ser corrigido em vez de duplicado.
     */
    private function comentarioDeImportacaoAntiga(Tarefa $tarefa, string $autor, string $data): ?TarefaComentario
    {
        $horaAntiga = $this->data(preg_replace('/ [A-Z]{3,4} (\d{4})$/', ' $1', trim($data)));

        if ($horaAntiga === null) {
            return null;
        }

        return $tarefa->comentarios()
            ->where('autor_id', $this->usuarios[$autor] ?? null)
            ->where('created_at', $horaAntiga->format('Y-m-d H:i:s'))
            ->first();
    }

    /** Texto sem a marcação de menção do Astrea, para campos sem menções. */
    private function semMarcacao(string $texto): string
    {
        return (string) preg_replace('/@\[([^\]]+)\](?:\([^)\s]+\))?/u', '@$1', $texto);
    }

    /**
     * Data dos comentários ("Mon Dec 02 12:49:30 UTC 2024"), em UTC, convertida
     * para o horário de Brasília, que é como o Holocron guarda.
     */
    private function dataUtc(string $valor): ?Carbon
    {
        $valor = trim($valor);

        if (preg_match('/^(\w{3} \w{3} \d{2} \d{2}:\d{2}:\d{2}) (?:UTC|GMT) (\d{4})$/', $valor, $partes)) {
            $data = DateTime::createFromFormat('!D M d H:i:s Y', $partes[1].' '.$partes[2], new DateTimeZone('UTC'));

            if ($data !== false) {
                $data->setTimezone(new DateTimeZone('America/Sao_Paulo'));

                return Carbon::parse($data->format('Y-m-d H:i:s'), (string) config('app.timezone'));
            }
        }

        return $this->data(preg_replace('/ [A-Z]{3,4} (\d{4})$/', ' $1', $valor));
    }

    private function telefones(Contato $contato, array $linha): void
    {
        $tipos = explode('; ', $linha['Tipo dos telefones']);

        foreach (explode('; ', $linha['Número dos telefones']) as $posicao => $numero) {
            $digitos = preg_replace('/\D/', '', $numero);

            if (strlen($digitos) < 8) {
                continue;
            }

            $tipo = trim($tipos[$posicao] ?? '');
            $contato->telefones()->create([
                'numero' => substr($digitos, -20),
                'descricao' => $tipo !== '' ? Str::limit($tipo, 40, '') : null,
                'whatsapp' => str_contains(mb_strtolower($tipo), 'whats'),
                'principal' => $posicao === 0,
            ]);
        }
    }

    private function emails(Contato $contato, array $linha): void
    {
        $tipos = explode('; ', $linha['Tipo dos emails']);

        foreach (explode('; ', $linha['Endereços de email']) as $posicao => $email) {
            $email = trim($email);

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $contato->emails()->create(['email' => $email, 'descricao' => $this->texto($tipos[$posicao] ?? null, 40), 'principal' => $posicao === 0]);
        }
    }

    private function enderecos(Contato $contato, array $linha): void
    {
        $colunas = ['Tipo dos endereços', 'Ruas', 'Números', 'Complementos', 'Bairros', 'Cidades', 'Estados', 'CEP'];
        $partes = array_map(fn (string $coluna): array => explode('; ', $linha[$coluna]), array_combine($colunas, $colunas));

        foreach ($partes['Ruas'] as $posicao => $rua) {
            $valor = fn (string $coluna, int $limite): ?string => $this->texto($partes[$coluna][$posicao] ?? null, $limite);

            if (trim($rua) === '' && $valor('Cidades', 100) === null && $valor('CEP', 20) === null) {
                continue;
            }

            $contato->enderecos()->create([
                'descricao' => $valor('Tipo dos endereços', 40),
                'logradouro' => $valor('Ruas', 255),
                'numero' => $valor('Números', 20),
                'complemento' => $valor('Complementos', 100),
                'bairro' => $valor('Bairros', 100),
                'cidade' => $valor('Cidades', 100),
                'uf' => ($uf = mb_strtoupper((string) $valor('Estados', 2))) !== '' && strlen($uf) === 2 ? $uf : null,
                'cep' => ($cep = preg_replace('/\D/', '', (string) $valor('CEP', 20))) !== '' && strlen($cep) === 8 ? $cep : null,
                'principal' => $posicao === 0,
            ]);
        }
    }

    private function nascimento(array $linha): ?string
    {
        $dia = (int) $linha['Dia de nascimento'];
        $mes = (int) $linha['Mês de nascimento'];
        $ano = (int) $linha['Ano de nascimento'];

        return $dia && $mes && $ano > 1900 && checkdate($mes, $dia, $ano) ? sprintf('%04d-%02d-%02d', $ano, $mes, $dia) : null;
    }

    private function estadoCivil(string $valor): ?EstadoCivil
    {
        $valor = NormalizadorBusca::normalizar($valor) ?? '';

        return match (true) {
            str_starts_with($valor, 'casad') => EstadoCivil::Casado,
            str_starts_with($valor, 'solteir') => EstadoCivil::Solteiro,
            str_starts_with($valor, 'divorciad') => EstadoCivil::Divorciado,
            str_starts_with($valor, 'separad') => EstadoCivil::Separado,
            str_starts_with($valor, 'viuv') => EstadoCivil::Viuvo,
            str_contains($valor, 'uniao') => EstadoCivil::UniaoEstavel,
            default => null,
        };
    }

    /**
     * Data e hora como estão no Astrea (horário de Brasília, gravado como o
     * resto do Holocron grava: hora de parede).
     */
    private function data(?string $valor): ?Carbon
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        foreach (['d/m/Y H:i', 'd/m/Y H:i:s', 'd/m/Y', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d', 'D M d H:i:s Y'] as $formato) {
            $data = DateTime::createFromFormat('!'.$formato, $valor, new DateTimeZone((string) config('app.timezone')));

            if ($data !== false && $data->format($formato) === $valor) {
                return (int) $data->format('Y') > 1900 ? Carbon::instance($data) : null;
            }
        }

        return null;
    }

    private function valor(string $valor): ?string
    {
        $valor = trim($valor);

        if ($valor === '') {
            return null;
        }

        if (str_contains($valor, ',')) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }

        return is_numeric($valor) && (float) $valor > 0 ? number_format((float) $valor, 2, '.', '') : null;
    }

    private function texto(?string $valor, ?int $limite = null): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '' || $valor === 'null') {
            return null;
        }

        return $limite !== null ? Str::limit($valor, $limite, '') : $valor;
    }

    private function digitos(string $valor, int $tamanho): ?string
    {
        $digitos = preg_replace('/\D/', '', $valor);

        return $digitos !== '' && strlen($digitos) <= $tamanho ? $digitos : null;
    }

    /**
     * Campo com vários valores separados por "; ".
     *
     * @return list<string>
     */
    private function lista(?string $valor): array
    {
        $valor = trim((string) $valor);

        return $valor === '' ? [] : array_map('trim', explode(';', $valor));
    }

    private function dataDoBackup(string $pasta): ?Carbon
    {
        return preg_match('/(\d{4}-\d{2}-\d{2})/', basename($pasta), $partes) === 1 ? Carbon::parse($partes[1]) : null;
    }

    /**
     * Só os campos cuja coluna veio no arquivo (o diferencial não apaga o resto).
     *
     * @param  array<string, mixed>  $dados
     * @param  array<string, string>  $colunas  campo => coluna do Astrea
     * @return array<string, mixed>
     */
    private function soPresentes(array $dados, array $colunas): array
    {
        return array_filter(
            array_intersect_key($dados, $colunas),
            fn (string $campo): bool => isset($this->presentes[$colunas[$campo]]),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function contar(string $chave, int $quantidade = 1): void
    {
        $this->contagem[$chave] = ($this->contagem[$chave] ?? 0) + $quantidade;
    }

    private function avisar(string $texto): void
    {
        $this->avisos[] = $texto;
    }

    private function informar(string $texto): void
    {
        if ($this->progresso !== null) {
            ($this->progresso)($texto);
        }
    }
}
