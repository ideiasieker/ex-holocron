<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Limpa o HTML dos e-mails: só cabeçalhos, parágrafos, listas, separador, negrito, itálico,
 * links e imagens (https). Qualquer outra tag vira só o texto; scripts e estilos são removidos.
 */
final class HtmlEmail
{
    private const TAGS_PERMITIDAS = ['p', 'br', 'h1', 'h2', 'h3', 'strong', 'em', 'b', 'i', 'ul', 'ol', 'li', 'hr', 'a', 'img', 'blockquote'];

    private const ATRIBUTOS_PERMITIDOS = ['a' => ['href'], 'img' => ['src', 'alt']];

    public static function sanitizar(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $documento = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $documento->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $raiz = (new DOMXPath($documento))->query('//div')->item(0);

        if (! $raiz instanceof DOMElement) {
            return '';
        }

        self::limpar($raiz);

        $saida = '';
        foreach ($raiz->childNodes as $filho) {
            $saida .= $documento->saveHTML($filho);
        }

        return trim($saida);
    }

    private static function limpar(DOMNode $no): void
    {
        foreach (iterator_to_array($no->childNodes) as $filho) {
            if (! $filho instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($filho->tagName);

            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form'], true)) {
                $no->removeChild($filho);

                continue;
            }

            self::limpar($filho);

            if (! in_array($tag, self::TAGS_PERMITIDAS, true)) {
                while ($filho->firstChild !== null) {
                    $no->insertBefore($filho->firstChild, $filho);
                }
                $no->removeChild($filho);

                continue;
            }

            self::limparAtributos($filho, $tag);
        }
    }

    private static function limparAtributos(DOMElement $elemento, string $tag): void
    {
        $permitidos = self::ATRIBUTOS_PERMITIDOS[$tag] ?? [];

        foreach (iterator_to_array($elemento->attributes) as $atributo) {
            if (! in_array($atributo->name, $permitidos, true)) {
                $elemento->removeAttribute($atributo->name);
            }
        }

        if ($tag === 'a' && $elemento->hasAttribute('href') && ! preg_match('#^(https?:|mailto:)#i', $elemento->getAttribute('href'))) {
            $elemento->removeAttribute('href');
        }

        if ($tag === 'img' && ! preg_match('#^https://#i', (string) $elemento->getAttribute('src'))) {
            $elemento->parentNode?->removeChild($elemento);
        }
    }
}
