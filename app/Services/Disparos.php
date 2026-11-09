<?php

namespace App\Services;

use App\Models\DisparoConfiguracao;
use App\Models\DisparoModelo;

/**
 * Catálogo dos e-mails automáticos e leitura da configuração de cada tipo.
 * Sem configuração salva, vale o padrão do catálogo.
 */
class Disparos
{
    public const LEMBRETE_AUDIENCIA = 'lembrete_audiencia';

    public const LEMBRETE_EVENTO = 'lembrete_evento';

    public const LEMBRETE_ATENDIMENTO = 'lembrete_atendimento';

    public const RESUMO_MANHA = 'resumo_manha';

    public const RESUMO_FIM_DO_DIA = 'resumo_fim_do_dia';

    public const AVISO_FALHA_LEMBRETE = 'aviso_falha_lembrete';

    public const VARIAVEIS = [
        '{nome}' => 'Nome do cliente ou do usuário',
        '{tipo}' => 'Tipo do compromisso (audiência, evento, atendimento)',
        '{data}' => 'Data do compromisso',
        '{hora}' => 'Hora do compromisso',
        '{detalhe}' => 'Processo, local e demais dados do compromisso',
        '{motivo}' => 'Motivo da falha de envio',
        '{valor}' => 'Valor do lançamento em aberto (cobrança)',
        '{vencimento}' => 'Data de vencimento do lançamento (cobrança)',
        '{descricao}' => 'Descrição do lançamento (cobrança)',
    ];

    public const PREFIXO_MODELO = 'modelo:';

    /**
     * @return array<string, array{rotulo: string, descricao: string, grupo: string, editavel_destinatarios: bool, destinatarios: list<string>, antecedencia_horas: ?int, ativo_padrao: bool, assunto: string, corpo: string}>
     */
    public static function catalogo(): array
    {
        $lembrete = fn (string $rotulo, string $tipo): array => [
            'rotulo' => $rotulo,
            'descricao' => 'Enviado ao cliente com e-mail cadastrado, antes do compromisso.',
            'grupo' => 'Clientes',
            'editavel_destinatarios' => false,
            'destinatarios' => ['cliente'],
            'antecedencia_horas' => 24,
            'ativo_padrao' => false,
            'assunto' => 'Lembrete: {tipo} em {data} às {hora}',
            'corpo' => "Olá, {nome}.\n\nLembramos que você tem {tipo} marcado para {data} às {hora}. {detalhe}\n\nEm caso de dúvida, responda ao escritório.",
        ];

        return [
            self::LEMBRETE_AUDIENCIA => $lembrete('Lembrete de audiência', 'audiencia'),
            self::LEMBRETE_EVENTO => $lembrete('Lembrete de evento', 'evento'),
            self::LEMBRETE_ATENDIMENTO => $lembrete('Lembrete de atendimento', 'atendimento'),
            self::RESUMO_MANHA => [
                'rotulo' => 'Resumo da manhã (07h)',
                'descricao' => 'Tarefas designadas e publicações do dia, para cada usuário com e-mail de cópia.',
                'grupo' => 'Usuários',
                'editavel_destinatarios' => false,
                'destinatarios' => ['usuario'],
                'antecedencia_horas' => null,
                'ativo_padrao' => true,
                'assunto' => 'Resumo da manhã',
                'corpo' => '',
            ],
            self::RESUMO_FIM_DO_DIA => [
                'rotulo' => 'Resumo do fim do dia (18h)',
                'descricao' => 'Agenda e audiências de amanhã, e tarefas designadas, para cada usuário com e-mail de cópia.',
                'grupo' => 'Usuários',
                'editavel_destinatarios' => false,
                'destinatarios' => ['usuario'],
                'antecedencia_horas' => null,
                'ativo_padrao' => true,
                'assunto' => 'Resumo de amanhã',
                'corpo' => '',
            ],
            self::AVISO_FALHA_LEMBRETE => [
                'rotulo' => 'Aviso de lembrete não enviado',
                'descricao' => 'Aviso interno quando um lembrete não sai (cliente sem e-mail ou erro no envio).',
                'grupo' => 'Interno',
                'editavel_destinatarios' => true,
                'destinatarios' => ['responsavel', 'administrador'],
                'antecedencia_horas' => null,
                'ativo_padrao' => true,
                'assunto' => 'Lembrete não enviado a {nome}',
                'corpo' => 'O lembrete de {tipo} em {data} às {hora} não foi enviado. {motivo}',
            ],
        ];
    }

    /**
     * Configuração efetiva de um tipo: o que está salvo, com o padrão do catálogo onde não há valor.
     *
     * @return array{ativo: bool, destinatarios: list<string>, antecedencia_horas: ?int, assunto: string, corpo: string}
     */
    public static function configuracao(string $tipo): array
    {
        if (self::ehModelo($tipo)) {
            $modelo = DisparoModelo::query()->find(self::idDoModelo($tipo));

            return [
                'ativo' => (bool) $modelo?->ativo,
                'destinatarios' => ['cliente'],
                'antecedencia_horas' => $modelo?->antecedencia_horas ?? 24,
                'assunto' => $modelo?->assunto ?? '',
                'corpo' => $modelo?->corpo ?? '',
            ];
        }

        $padrao = self::catalogo()[$tipo] ?? throw new \InvalidArgumentException("Tipo de disparo desconhecido: {$tipo}");
        $salva = DisparoConfiguracao::query()->where('tipo', $tipo)->first();

        return [
            'ativo' => $salva ? (bool) $salva->ativo : $padrao['ativo_padrao'],
            'destinatarios' => $salva?->destinatarios ?? $padrao['destinatarios'],
            'antecedencia_horas' => $salva?->antecedencia_horas ?? $padrao['antecedencia_horas'],
            'assunto' => $salva?->assunto ?? $padrao['assunto'],
            'corpo' => $salva?->corpo ?? $padrao['corpo'],
        ];
    }

    public static function ehModelo(string $tipo): bool
    {
        return str_starts_with($tipo, self::PREFIXO_MODELO);
    }

    public static function idDoModelo(string $tipo): int
    {
        return (int) substr($tipo, strlen(self::PREFIXO_MODELO));
    }

    public static function ativo(string $tipo): bool
    {
        return self::configuracao($tipo)['ativo'];
    }

    /**
     * Troca {variavel} pelos valores informados. Variáveis sem valor viram texto vazio.
     *
     * @param  array<string, string>  $valores
     */
    public static function renderizar(string $modelo, array $valores): string
    {
        $trocas = [];

        foreach (array_keys(self::VARIAVEIS) as $variavel) {
            $trocas[$variavel] = $valores[trim($variavel, '{}')] ?? '';
        }

        return trim(preg_replace('/ {2,}/', ' ', strtr($modelo, $trocas)));
    }

    /**
     * Corpo em HTML com as variáveis trocadas. Os valores são escapados; texto antigo (sem tags) vira parágrafos.
     *
     * @param  array<string, mixed>  $valores
     */
    public static function renderizarHtml(string $modelo, array $valores): string
    {
        if ($modelo === strip_tags($modelo)) {
            return nl2br(e(self::renderizar($modelo, $valores)));
        }

        $trocas = [];

        foreach (array_keys(self::VARIAVEIS) as $variavel) {
            $trocas[$variavel] = e((string) ($valores[trim($variavel, '{}')] ?? ''));
        }

        return strtr($modelo, $trocas);
    }
}
