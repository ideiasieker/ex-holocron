<?php

namespace App\Support;

/**
 * Campo "Local" de eventos e audiências. Se o local for um link do Google Maps, mostra o local com link
 * para navegar e, quando possível, o mapa incorporado. Links encurtados (maps.app.goo.gl) ficam só com o link.
 */
final class MapaLocal
{
    /**
     * Bloco de rótulo e valor (HTML seguro), no mesmo formato dos demais campos da tela de detalhe.
     */
    public static function bloco(string $rotulo, ?string $local): string
    {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.self::html($local).'</dd></div>';
    }

    /**
     * Valor do campo: texto escapado, ou link e mapa quando o local for um link do Google Maps.
     */
    public static function html(?string $local): string
    {
        if (blank($local)) {
            return '<span class="text-texto-suave">—</span>';
        }

        $mapa = self::de(trim($local));

        if ($mapa === null) {
            return e($local);
        }

        $html = '<a href="'.e($mapa['link']).'" target="_blank" rel="noopener" class="text-acento-forte hover:underline">'.e($local).'</a>';

        if ($mapa['embed'] !== null) {
            $html .= '<iframe src="'.e($mapa['embed']).'" title="Mapa do local" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="mt-2 h-56 w-full rounded-card border-0"></iframe>';
        }

        return $html;
    }

    /**
     * @return array{link: string, embed: ?string}|null null quando o texto não é um link do Google Maps
     */
    public static function de(string $local): ?array
    {
        if (! preg_match('#^https?://#i', $local)) {
            return null;
        }

        $host = strtolower((string) parse_url($local, PHP_URL_HOST));
        $caminho = (string) parse_url($local, PHP_URL_PATH);

        $doGoogle = str_ends_with($host, 'google.com') || $host === 'maps.app.goo.gl' || $host === 'goo.gl';
        if (! $doGoogle || ! (str_contains($caminho, '/maps') || str_contains($host, 'maps') || str_contains($host, 'goo.gl'))) {
            return null;
        }

        $busca = null;

        // Coordenadas no link (@-22.9068,-43.1729): o mapa centraliza no ponto exato.
        if (preg_match('#@(-?\d+\.\d+),(-?\d+\.\d+)#', $local, $coordenadas) === 1) {
            $busca = $coordenadas[1].','.$coordenadas[2];
        } elseif (preg_match('#/place/([^/]+)#', $caminho, $nome) === 1) {
            $busca = str_replace('+', ' ', urldecode($nome[1]));
        }

        $embed = $busca === null ? null : 'https://www.google.com/maps?q='.rawurlencode($busca).'&output=embed';

        return ['link' => $local, 'embed' => $embed];
    }
}
