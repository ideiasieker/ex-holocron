<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Conteúdo das publicações: o texto que vem dos tribunais traz HTML misturado (br, entidades como &ccedil;).
 * Aqui ele é validado: só a formatação segura fica (negrito, itálico, parágrafos, listas e tabelas);
 * scripts e atributos saem. A lista mostra texto puro; a ficha mostra a formatação.
 */
final class ConteudoPublicacao
{
    /** @var list<string> */
    private const PERMITIDAS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'td', 'th'];

    /**
     * Versão segura do HTML, pronta para exibir com formatação.
     */
    public static function limpar(?string $bruto): string
    {
        $texto = self::normalizarEntidades((string) $bruto);

        if (trim(strip_tags($texto)) === '' && ! str_contains($texto, '<')) {
            return '';
        }

        $documento = new DOMDocument('1.0', 'UTF-8');
        $anterior = libxml_use_internal_errors(true);
        $documento->loadHTML('<?xml encoding="UTF-8"?><body>'.$texto.'</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        $corpo = (new DOMXPath($documento))->query('//body')->item(0);

        if (! $corpo instanceof DOMElement) {
            return e(strip_tags($texto));
        }

        self::sanear($corpo);

        $html = '';
        foreach ($corpo->childNodes as $filho) {
            $html .= $documento->saveHTML($filho);
        }

        return trim($html);
    }

    /**
     * Texto puro, com quebras de linha onde havia br e parágrafos (para lista, busca e CSV).
     */
    public static function texto(?string $bruto): string
    {
        $texto = self::normalizarEntidades((string) $bruto);
        $texto = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $texto) ?? $texto;
        $texto = preg_replace('/<\/(p|li|tr)>/i', "\n", $texto) ?? $texto;
        $texto = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n{3,}/", "\n\n", $texto)) ?? $texto);
    }

    /**
     * Nomes das partes ("Parte: NOME"), na ordem em que aparecem.
     *
     * @return list<string>
     */
    public static function partes(?string $bruto): array
    {
        preg_match_all('/^\s*Parte:\s*(.+)$/mu', self::texto($bruto), $encontrados);

        return array_values(array_unique(array_map('trim', $encontrados[1] ?? [])));
    }

    /**
     * Converte entidades HTML (&ccedil;, &nbsp;) e tags de quebra antes de validar.
     */
    private static function normalizarEntidades(string $texto): string
    {
        $texto = str_replace(['&nbsp;', "\u{00A0}"], ' ', $texto);

        return html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Remove o que não é permitido: tags desconhecidas viram só o texto, e atributos somem.
     */
    private static function sanear(DOMNode $no): void
    {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if ($filho instanceof DOMElement) {
                self::sanear($filho);

                $nome = strtolower($filho->nodeName);
                if (! in_array($nome, self::PERMITIDAS, true)) {
                    if (in_array($nome, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                        $no->removeChild($filho);
                    } else {
                        while ($filho->firstChild !== null) {
                            $no->insertBefore($filho->firstChild, $filho);
                        }
                        $no->removeChild($filho);
                    }

                    continue;
                }

                while ($filho->attributes !== null && $filho->attributes->length > 0) {
                    $filho->removeAttributeNode($filho->attributes->item(0));
                }
            }
        }
    }
}
