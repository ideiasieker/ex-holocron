<?php

namespace App\Support;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\EscritorioDados;
use App\Models\User;
use App\Services\PalavrasSeguranca;
use Illuminate\Support\Facades\Storage;

/**
 * Catálogo de campos (tags) dos modelos de documento, com o valor de cada um para um contrato.
 * Nos modelos, cada campo aparece entre chaves, como ${cliente.nome}.
 */
final class TagsDocumento
{
    /**
     * @return array<string, string> tag => descrição (para a tela de modelos)
     */
    public static function catalogo(): array
    {
        return [
            'cliente.nome' => 'Nome do cliente',
            'cliente.documento' => 'CPF ou CNPJ do cliente',
            'cliente.pasta' => 'Pasta do cliente',
            'processo.numero' => 'Número CNJ do primeiro processo',
            'processo.objeto' => 'Objeto do primeiro processo',
            'processo.tribunal' => 'Tribunal do primeiro processo',
            'contrato.valor_inicial' => 'Valor da inicial',
            'contrato.quantidade_parcelas' => 'Quantidade de parcelas',
            'contrato.valor_parcela' => 'Valor de cada parcela',
            'escritorio.nome' => 'Nome do escritório',
            'escritorio.endereco' => 'Endereço do escritório',
            'escritorio.telefone' => 'Telefone do escritório',
            'escritorio.email' => 'E-mail do escritório',
            'escritorio.oab' => 'OAB do escritório',
            'escritorio.advogado_responsavel' => 'Advogado responsável',
            'escritorio.banco' => 'Banco do escritório',
            'escritorio.pix' => 'Chave Pix do escritório',
            'data.hoje' => 'Data de hoje',
            'contrato.palavra_seguranca' => 'Palavra de segurança do cliente (usada uma única vez)',
            'atendimento.poderes' => 'Poderes para a procuração (texto do atendimento)',
            'atendimento.clausulas' => 'Cláusulas do contrato (texto do atendimento)',
            'advogado.nome' => 'Nome do responsável pelo atendimento',
            'advogado.oab' => 'OAB do responsável pelo atendimento (número/UF)',
            'testemunha1.nome' => 'Nome da 1ª testemunha padrão',
            'testemunha1.cpf' => 'CPF da 1ª testemunha padrão',
            'testemunha2.nome' => 'Nome da 2ª testemunha padrão',
            'testemunha2.cpf' => 'CPF da 2ª testemunha padrão',
        ];
    }

    /**
     * @return array<string, string> valores das tags para o contrato
     */
    public static function valores(Contrato $contrato): array
    {
        $contrato->loadMissing(['contato', 'processos.contatos', 'atendimento.responsaveis']);
        $contato = $contrato->contato;
        $processo = $contrato->processos->first();
        $responsavel = $contrato->atendimento?->responsaveis->first();
        $testemunhas = self::testemunhasPadrao();

        return [
            'cliente.nome' => (string) $contato?->nome,
            'cliente.documento' => (string) $contato?->cpfCnpjFormatado(),
            'cliente.pasta' => (string) $contato?->codigo_pasta,
            'processo.numero' => (string) $processo?->numeroCnjFormatado(),
            'processo.objeto' => (string) $processo?->objeto,
            'processo.tribunal' => (string) $processo?->tribunal,
            'contrato.valor_inicial' => self::dinheiro($contrato->valor_inicial),
            'contrato.quantidade_parcelas' => (string) $contrato->quantidade_parcelas,
            'contrato.valor_parcela' => self::dinheiro($contrato->valor_parcela),
            'escritorio.nome' => (string) EscritorioDados::atual()->nome,
            'escritorio.endereco' => (string) EscritorioDados::atual()->endereco,
            'escritorio.telefone' => (string) EscritorioDados::atual()->telefone,
            'escritorio.email' => (string) EscritorioDados::atual()->email,
            'escritorio.oab' => (string) EscritorioDados::atual()->oab,
            'escritorio.advogado_responsavel' => (string) EscritorioDados::atual()->advogado_responsavel,
            'escritorio.banco' => (string) EscritorioDados::atual()->banco,
            'escritorio.pix' => (string) EscritorioDados::atual()->pix,
            'data.hoje' => now()->format('d/m/Y'),
            'contrato.palavra_seguranca' => ($contato !== null ? PalavrasSeguranca::paraContato($contato)?->palavra : null) ?? '',
            'atendimento.poderes' => (string) $contrato->atendimento?->poderes_procuracao,
            'atendimento.clausulas' => (string) $contrato->atendimento?->clausulas_contrato,
            'advogado.nome' => (string) $responsavel?->name,
            'advogado.oab' => $responsavel?->oab_numero ? trim($responsavel->oab_numero.'/'.$responsavel->oab_uf, '/') : '',
            'testemunha1.nome' => (string) ($testemunhas[0] ?? null)?->name,
            'testemunha1.cpf' => (string) ($testemunhas[0] ?? null)?->contato?->cpfCnpjFormatado(),
            'testemunha2.nome' => (string) ($testemunhas[1] ?? null)?->name,
            'testemunha2.cpf' => (string) ($testemunhas[1] ?? null)?->contato?->cpfCnpjFormatado(),
        ];
    }

    /**
     * Linhas da tabela de pagamento: inicial e parcelas. As datas dependem da assinatura, então
     * o documento mostra "mês n após a assinatura" até o contrato ser assinado.
     *
     * @return list<array{parc_numero: string, parc_descricao: string, parc_valor: string}>
     */
    public static function linhasDePagamento(Contrato $contrato): array
    {
        $linhas = [];

        if ((float) $contrato->valor_inicial > 0) {
            $linhas[] = ['parc_numero' => 'Inicial', 'parc_descricao' => 'Na assinatura', 'parc_valor' => self::dinheiro($contrato->valor_inicial)];
        }

        for ($parcela = 1; $parcela <= $contrato->quantidade_parcelas; $parcela++) {
            $linhas[] = [
                'parc_numero' => "Parcela {$parcela}/{$contrato->quantidade_parcelas}",
                'parc_descricao' => "Mês {$parcela} após a assinatura",
                'parc_valor' => self::dinheiro($contrato->valor_parcela),
            ];
        }

        return $linhas;
    }

    private static function dinheiro(?string $valor): string
    {
        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }

    /**
     * Catálogo de tags agrupado por módulo (o prefixo antes do ponto), para a tela de cada modelo.
     *
     * @return array<string, array<string, string>> módulo => [tag => descrição]
     */
    public static function catalogoPorModulo(): array
    {
        $grupos = [];

        foreach (self::catalogo() as $tag => $descricao) {
            $modulo = explode('.', $tag)[0];
            $grupos[$modulo][$tag] = $descricao;
        }

        return $grupos;
    }

    /**
     * Duas testemunhas padrão do escritório, na ordem em que foram escolhidas.
     *
     * @return list<User>
     */
    public static function testemunhasPadrao(): array
    {
        $ids = EscritorioDados::atual()->testemunhas_padrao ?? [];

        return User::query()->whereIn('id', $ids)->get()
            ->sortBy(fn (User $usuario): int => array_search($usuario->id, $ids, true))
            ->values()->all();
    }

    /**
     * Imagens de assinatura (PNG, disco privado) para as etiquetas do modelo: advogado responsável e as duas testemunhas.
     * Quem não tem assinatura cadastrada fica sem imagem (o modelo mostra só o texto).
     *
     * @return array<string, string> etiqueta => caminho absoluto do arquivo
     */
    public static function imagensDoContrato(Contrato $contrato): array
    {
        $contrato->loadMissing('atendimento.responsaveis');
        $imagens = [];

        $responsavel = $contrato->atendimento?->responsaveis->first(fn ($usuario): bool => filled($usuario->assinatura_caminho));
        $testemunhas = self::testemunhasPadrao();

        $pares = [
            'assinatura.advogado' => $responsavel,
            'assinatura.testemunha1' => $testemunhas[0] ?? null,
            'assinatura.testemunha2' => $testemunhas[1] ?? null,
        ];

        foreach ($pares as $etiqueta => $usuario) {
            if ($usuario !== null && filled($usuario->assinatura_caminho)) {
                $imagens[$etiqueta] = Storage::disk('local')->path($usuario->assinatura_caminho);
            }
        }

        return $imagens;
    }

    /**
     * Valores para documentos avulsos do cliente (declarações): só dados do cliente e do escritório, sem contrato.
     *
     * @return array<string, string>
     */
    public static function valoresDoCliente(Contato $contato): array
    {
        $escritorio = EscritorioDados::atual();

        return [
            'cliente.nome' => (string) $contato->nome,
            'cliente.documento' => (string) $contato->cpfCnpjFormatado(),
            'cliente.pasta' => (string) $contato->codigo_pasta,
            'escritorio.nome' => (string) $escritorio->nome,
            'escritorio.endereco' => (string) $escritorio->endereco,
            'escritorio.telefone' => (string) $escritorio->telefone,
            'escritorio.email' => (string) $escritorio->email,
            'escritorio.oab' => (string) $escritorio->oab,
            'escritorio.advogado_responsavel' => (string) $escritorio->advogado_responsavel,
            'data.hoje' => now()->format('d/m/Y'),
        ];
    }
}
