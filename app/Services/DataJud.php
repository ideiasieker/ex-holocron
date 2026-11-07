<?php

namespace App\Services;

use App\Exceptions\DataJudBloqueado;
use App\Support\AliasDataJud;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Consulta de metadados e movimentações de um processo na API Pública do DataJud (CNJ).
 * Autenticação por chave pública (variável de ambiente DATAJUD_API_KEY).
 */
class DataJud
{
    /**
     * Dados do processo (capa e movimentações) pelo número CNJ. Null se o processo não existir na base.
     *
     * @return array<string, mixed>|null
     */
    public function processo(string $numeroCnj): ?array
    {
        $chave = (string) config('services.datajud.chave');

        if ($chave === '') {
            throw new RuntimeException('A chave do DataJud não está configurada (DATAJUD_API_KEY).');
        }

        $alias = AliasDataJud::para($numeroCnj);

        if ($alias === null) {
            throw new RuntimeException('Não sei qual índice do DataJud corresponde a este número CNJ.');
        }

        try {
            $resposta = Http::withHeaders(['Authorization' => 'APIKey '.$chave])
                ->acceptJson()
                ->timeout(90)
                ->post(rtrim((string) config('services.datajud.url'), '/')."/api_publica_{$alias}/_search", [
                    'query' => ['match' => ['numeroProcesso' => preg_replace('/\D/', '', $numeroCnj)]],
                ]);
        } catch (ConnectionException $erro) {
            throw new RuntimeException('Não consegui falar com o DataJud: '.$erro->getMessage());
        }

        if ($resposta->status() === 429) {
            throw new DataJudBloqueado('O DataJud pediu para diminuir o ritmo de consultas (erro 429). A rodada parou.');
        }

        if ($resposta->status() === 401 || $resposta->status() === 403) {
            throw new DataJudBloqueado('O DataJud recusou a chave de acesso. Verifique DATAJUD_API_KEY.');
        }

        if ($resposta->failed()) {
            throw new RuntimeException('O DataJud respondeu com erro '.$resposta->status().'.');
        }

        $primeiro = $resposta->json('hits.hits.0._source');

        return is_array($primeiro) ? $primeiro : null;
    }
}
