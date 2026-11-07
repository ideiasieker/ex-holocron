<?php

namespace App\Services;

use App\Enums\FontePublicacao;
use App\Models\Andamento;
use App\Models\Publicacao;

/**
 * Texto completo de um andamento. Quando há uma comunicação do DJEN no mesmo processo e no mesmo dia,
 * usa o texto dela (que vem em HTML, sanitizado antes de exibir). Senão, a descrição do andamento.
 */
class TextoDoAndamento
{
    private const TAGS_PERMITIDAS = '<p><br><b><strong><i><em><u><ul><ol><li><table><thead><tbody><tfoot><tr><td><th><h1><h2><h3><h4><h5><h6><div><span><blockquote>';

    public static function para(Andamento $andamento): ?string
    {
        $publicacao = Publicacao::query()
            ->where('processo_id', $andamento->processo_id)
            ->where('fonte', FontePublicacao::Djen)
            ->whereDate('data_disponibilizacao', $andamento->data->toDateString())
            ->orderBy('id')
            ->first();

        return $publicacao?->conteudo;
    }

    /**
     * Remove scripts, estilos e atributos; mantém só as tags de formatação de texto.
     * Texto sem nenhuma tag vira parágrafos com quebra de linha.
     */
    public static function sanitizar(string $texto): string
    {
        if ($texto === strip_tags($texto)) {
            return nl2br(e($texto));
        }

        $semBlocos = preg_replace('#<(script|style|iframe|object|embed|form|head)\b[^>]*>.*?</\1\s*>#is', '', $texto) ?? '';
        $semBlocos = preg_replace('#<(script|style|iframe|object|embed|form|head)\b[^>]*/?>#is', '', $semBlocos) ?? '';
        $permitido = strip_tags($semBlocos, self::TAGS_PERMITIDAS);

        return preg_replace('/\s(on\w+|style|class|id|href|src)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $permitido) ?? '';
    }
}
