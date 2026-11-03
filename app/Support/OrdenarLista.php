<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/**
 * Ordenação das listas em tabela. A tela pede ?ordem=campo&direcao=asc|desc. Só são aceitos os campos
 * da lista de cada tela (a coluna SQL vem do código, nunca da URL), e sem pedido vale a ordem padrão.
 */
final class OrdenarLista
{
    /**
     * Aplica a ordenação pedida na consulta.
     *
     * @param  array<string, string>  $colunas  campo da URL => expressão SQL da coluna (vinda do código)
     */
    public static function aplicar(Builder|Relation $consulta, Request $request, array $colunas, string $padraoCampo, string $padraoDirecao = 'asc'): Builder|Relation
    {
        [$campo, $direcao] = self::pedido($request, $padraoCampo, $padraoDirecao);

        if (! isset($colunas[$campo])) {
            [$campo, $direcao] = [$padraoCampo, $padraoDirecao];
        }

        $modelo = $consulta instanceof Relation ? $consulta->getRelated() : $consulta->getModel();

        return $consulta->reorder()->orderByRaw($colunas[$campo].' '.$direcao)->orderBy($modelo->getQualifiedKeyName());
    }

    /**
     * Campo e direção válidos: o pedido da URL se for permitido, senão o padrão.
     *
     * @return array{0: string, 1: string}
     */
    public static function pedido(Request $request, string $padraoCampo, string $padraoDirecao = 'asc'): array
    {
        $campo = (string) $request->query('ordem', '');
        $direcao = strtolower((string) $request->query('direcao', ''));

        return [
            $campo !== '' ? $campo : $padraoCampo,
            in_array($direcao, ['asc', 'desc'], true) ? $direcao : $padraoDirecao,
        ];
    }
}
