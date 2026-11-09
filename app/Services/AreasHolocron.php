<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

/**
 * Áreas de dados do Holocron: cada tabela de dados pertence a uma área. Exportar,
 * limpar e importar funcionam por área. Usuários e configurações ficam fora.
 */
class AreasHolocron
{
    private const LOTE_IMPORTACAO = 500;

    /**
     * @var array<string, array{0: string, 1: list<string>}>
     */
    public const AREAS = [
        'processos' => ['Processos', [
            'processos', 'processo_contato', 'processo_usuario', 'processo_favorito', 'processo_importante',
            'processo_vinculos', 'processo_linha_tempo', 'processos_monitorados', 'advogados_vinculados', 'andamentos', 'andamento_leituras', 'consulta_processual_registros', 'estados_prazo',
            'prazos', 'prazo_responsaveis', 'prazo_historico', 'solicitacoes_remarcacao', 'pastas_liberadas', 'pastas_onedrive', 'sequencias_pasta',
        ]],
        'contatos' => ['Contatos', ['contatos', 'contato_responsaveis', 'contato_emails', 'contato_empresa', 'contato_enderecos', 'contato_telefones', 'tipos_telefone', 'tipos_email', 'tipos_endereco']],
        'atendimentos' => ['Atendimentos', ['atendimentos', 'atendimento_contato', 'atendimento_documentos', 'atendimento_propostas', 'atendimento_registros', 'atendimento_usuario']],
        'agenda' => ['Agenda e equipes', [
            'tarefas', 'tarefa_comentarios', 'tarefa_usuario', 'listas_tarefas', 'eventos', 'evento_usuario',
            'audiencias', 'audiencia_usuario', 'lembretes_enviados', 'equipes', 'equipe_usuario',
        ]],
        'publicacoes' => ['Publicações', ['publicacoes', 'publicacao_oab', 'oabs_monitoradas', 'oab_monitorada_usuario', 'usuario_oabs']],
        'financeiro' => ['Financeiro', [
            'caixas', 'caixa_usuario', 'lancamentos', 'lancamento_rateio', 'regras_rateio', 'regras_rateio_itens', 'regras_retencao',
            'transferencias_caixa', 'valores_retidos', 'bloqueios_honorario', 'contratos', 'contrato_processo', 'formas_pagamento', 'meios_pagamento',
        ]],
        'email' => ['E-mail', ['usuario_emails', 'emails_sincronizados', 'mensagem_anexos', 'mensagem_destinatario', 'mensagens_internas', 'modelos_mensagem']],
        'documentos' => ['Documentos', ['documentos_gerados']],
        'sistema' => ['Sistema e importações', [
            'importacoes_externas', 'revisoes_importacao', 'registros_acesso', 'notifications', 'workflow_acoes',
            'workflow_execucoes', 'workflow_regras', 'sugestoes_ia', 'solicitacoes_exclusao', 'etiquetas', 'etiquetaveis',
            'cofre_totp_contas', 'cofre_totp_conta_usuario',
        ]],
    ];

    /**
     * @return list<string>
     */
    public static function chaves(): array
    {
        return array_keys(self::AREAS);
    }

    public static function existe(string $area): bool
    {
        return array_key_exists($area, self::AREAS);
    }

    public static function rotulo(string $area): string
    {
        return self::AREAS[$area][0] ?? throw new InvalidArgumentException("Área desconhecida: {$area}");
    }

    /**
     * @return list<string>
     */
    public static function tabelasDaArea(string $area): array
    {
        return self::AREAS[$area][1] ?? throw new InvalidArgumentException("Área desconhecida: {$area}");
    }

    /**
     * Quantidade de registros da área.
     */
    public function registros(string $area): int
    {
        return collect(self::tabelasDaArea($area))->sum(fn (string $tabela): int => BancoHolocron::consultaDeDados($tabela)->count());
    }

    /**
     * Apaga os registros da área. Registros de outras áreas que apontam para ela
     * são desligados (campo anulado) ou removidos (chave em cascata, sem dependentes).
     * Recusa a limpeza se alguma ligação obrigatória sem cascata impedir.
     *
     * @return array<string, int> registros apagados por tabela
     */
    public function limpar(string $area): array
    {
        $tabelas = self::tabelasDaArea($area);
        $todas = $this->todasAsLigacoes();
        $ligacoes = $this->ligacoesDeFora($todas, $tabelas);

        $anular = [];
        $cascata = [];
        $bloqueios = [];

        foreach ($ligacoes as $ligacao) {
            if ($ligacao['anulavel']) {
                $anular[] = $ligacao;
            } elseif ($ligacao['cascata'] && ! $this->temDependentesDeFora($ligacao['filho'], $tabelas, $todas)) {
                $cascata[] = $ligacao;
            } else {
                $bloqueios[] = $ligacao['filho'].'.'.$ligacao['coluna'];
            }
        }

        if ($bloqueios !== []) {
            throw new RuntimeException('Não dá para limpar '.self::rotulo($area).' agora: as ligações '.implode(', ', array_unique($bloqueios)).' impedem. Limpe primeiro a área que depende delas.');
        }

        $contagens = [];
        foreach ($tabelas as $tabela) {
            $contagens[$tabela] = BancoHolocron::consultaDeDados($tabela)->count();
        }

        DB::transaction(function () use ($anular, $cascata): void {
            foreach ($anular as $ligacao) {
                DB::table($ligacao['filho'])
                    ->whereIn($ligacao['coluna'], DB::table($ligacao['pai'])->select($ligacao['colunaPai']))
                    ->update([$ligacao['coluna'] => null]);
            }

            foreach ($cascata as $ligacao) {
                DB::table($ligacao['filho'])
                    ->whereIn($ligacao['coluna'], DB::table($ligacao['pai'])->select($ligacao['colunaPai']))
                    ->delete();
            }
        });

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tabelas as $tabela) {
                BancoHolocron::esvaziar($tabela);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        BancoHolocron::restaurarDadosDoSistema();

        return $contagens;
    }

    /**
     * Importa um zip de área (gerado pela exportação). A área precisa estar vazia.
     * Tudo entra numa transação: se alguma ligação apontar para um registro que
     * não existe neste banco, nada é gravado.
     *
     * @return int quantidade de registros importados
     */
    public function importar(string $area, string $caminhoZip): int
    {
        $tabelas = self::tabelasDaArea($area);
        $zip = new ZipArchive;

        if ($zip->open($caminhoZip) !== true) {
            throw new RuntimeException('Não consegui abrir o arquivo.');
        }

        try {
            $manifesto = json_decode((string) $zip->getFromName('manifesto.json'), true);

            if (! is_array($manifesto) || ($manifesto['area'] ?? null) !== $area) {
                throw new RuntimeException('Este arquivo não é da área '.self::rotulo($area).'.');
            }

            $presentes = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nome = $zip->getNameIndex($i);
                if (str_ends_with($nome, '.jsonl')) {
                    $tabela = substr($nome, 0, -strlen('.jsonl'));
                    if (! in_array($tabela, $tabelas, true)) {
                        throw new RuntimeException("O arquivo traz a tabela {$tabela}, que não pertence a esta área.");
                    }
                    $presentes[$tabela] = $nome;
                }
            }

            if ($this->registros($area) > 0) {
                throw new RuntimeException('A área '.self::rotulo($area).' ainda tem registros. Limpe a área antes de importar.');
            }

            $total = 0;

            Schema::disableForeignKeyConstraints();
            try {
                DB::transaction(function () use ($zip, $presentes, $tabelas, &$total): void {
                    foreach ($presentes as $tabela => $nome) {
                        $total += $this->inserirTabela($zip, $nome, $tabela);
                    }

                    $this->conferirLigacoes($tabelas);
                });
            } finally {
                Schema::enableForeignKeyConstraints();
            }

            return $total;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return int registros inseridos
     */
    private function inserirTabela(ZipArchive $zip, string $nome, string $tabela): int
    {
        $fluxo = $zip->getStream($nome);
        if ($fluxo === false) {
            throw new RuntimeException("Não consegui ler {$nome}.");
        }

        $lote = [];
        $total = 0;

        while (($linha = fgets($fluxo)) !== false) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }

            $lote[] = json_decode($linha, true, 512, JSON_THROW_ON_ERROR);
            if (count($lote) === self::LOTE_IMPORTACAO) {
                DB::table($tabela)->insert($lote);
                $total += count($lote);
                $lote = [];
            }
        }

        if ($lote !== []) {
            DB::table($tabela)->insert($lote);
            $total += count($lote);
        }

        fclose($fluxo);

        return $total;
    }

    /**
     * Confere se toda chave estrangeira das tabelas da área aponta para um registro existente.
     *
     * @param  list<string>  $tabelas
     */
    private function conferirLigacoes(array $tabelas): void
    {
        foreach ($tabelas as $tabela) {
            foreach (Schema::getForeignKeys($tabela) as $chave) {
                if (count($chave['columns']) !== 1) {
                    continue;
                }

                $coluna = $chave['columns'][0];
                $pai = $chave['foreign_table'];
                $colunaPai = $chave['foreign_columns'][0];

                $orfao = DB::table($tabela)
                    ->whereNotNull($tabela.'.'.$coluna)
                    ->whereNotExists(fn ($consulta) => $consulta->selectRaw('1')->from($pai)->whereColumn($pai.'.'.$colunaPai, $tabela.'.'.$coluna))
                    ->exists();

                if ($orfao) {
                    throw new RuntimeException("Ligação quebrada em {$tabela}.{$coluna}: o registro referenciado não existe neste banco. Nada foi importado.");
                }
            }
        }
    }

    /**
     * Chaves estrangeiras de tabelas fora da área que apontam para tabelas da área.
     *
     * @param  list<array{filho: string, coluna: string, pai: string, colunaPai: string, anulavel: bool, cascata: bool}>  $todas
     * @param  list<string>  $tabelas
     * @return list<array{filho: string, coluna: string, pai: string, colunaPai: string, anulavel: bool, cascata: bool}>
     */
    private function ligacoesDeFora(array $todas, array $tabelas): array
    {
        $ligacoes = [];

        foreach ($todas as $ligacao) {
            if (in_array($ligacao['filho'], $tabelas, true) || ! in_array($ligacao['pai'], $tabelas, true)) {
                continue;
            }
            $ligacoes[] = $ligacao;
        }

        return $ligacoes;
    }

    /**
     * Quem depende de tabelas que estão fora da área além da própria área.
     *
     * @param  list<string>  $tabelas
     * @param  list<array{filho: string, coluna: string, pai: string, colunaPai: string, anulavel: bool, cascata: bool}>  $todas
     */
    private function temDependentesDeFora(string $tabela, array $tabelas, array $todas): bool
    {
        foreach ($todas as $ligacao) {
            if ($ligacao['pai'] === $tabela && ! in_array($ligacao['filho'], $tabelas, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{filho: string, coluna: string, pai: string, colunaPai: string, anulavel: bool, cascata: bool}>
     */
    private function todasAsLigacoes(): array
    {
        $ligacoes = [];

        foreach (Schema::getTableListing() as $tabela) {
            $tabela = collect(explode('.', $tabela))->last();
            $colunas = collect(Schema::getColumns($tabela))->keyBy('name');

            foreach (Schema::getForeignKeys($tabela) as $chave) {
                if (count($chave['columns']) !== 1) {
                    continue;
                }

                $coluna = $chave['columns'][0];

                $ligacoes[] = [
                    'filho' => $tabela,
                    'coluna' => $coluna,
                    'pai' => $chave['foreign_table'],
                    'colunaPai' => $chave['foreign_columns'][0],
                    'anulavel' => (bool) ($colunas[$coluna]['nullable'] ?? false),
                    'cascata' => strtolower((string) $chave['on_delete']) === 'cascade',
                ];
            }
        }

        return $ligacoes;
    }
}
