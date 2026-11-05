<?php

namespace App\Services;

use App\Enums\FontePublicacao;
use App\Models\OabMonitorada;
use App\Models\Publicacao;
use Illuminate\Support\Carbon;

/**
 * Grava uma comunicação do Comunica PJe como publicação. Não repete o que já foi importado
 * (pelo id do Comunica) e atualiza o cancelamento de quem já está gravado, sem apagar nada.
 */
class ImportadorComunica
{
    /**
     * @param  array<string, mixed>  $item  comunicação como vem da API
     */
    public function importar(array $item, ?OabMonitorada $oab = null): Publicacao
    {
        $idExterno = (string) ($item['id'] ?? '');
        $dadosEstruturados = $this->dadosEstruturados($item);

        $publicacao = Publicacao::query()
            ->where('fonte', FontePublicacao::Djen)
            ->where('id_externo', $idExterno)
            ->first();

        if ($publicacao !== null) {
            $publicacao->update(['dados_estruturados' => $dadosEstruturados]);
        } else {
            $publicacao = Publicacao::query()->create([
                'fonte' => FontePublicacao::Djen,
                'id_externo' => $idExterno,
                'tribunal' => $item['siglaTribunal'] ?? null,
                'numero_processo_bruto' => $this->numeroDoProcesso($item),
                'orgao' => $item['nomeOrgao'] ?? null,
                'tipo_ato' => $item['tipoComunicacao'] ?? null,
                'data_disponibilizacao' => $this->dataDisponibilizacao($item),
                // A data de publicação e o início do prazo saem do cálculo do art. 224 do CPC, não daqui.
                'data_publicacao' => null,
                'conteudo' => (string) ($item['texto'] ?? ''),
                'dados_estruturados' => $dadosEstruturados,
                'coletado_em' => now(),
            ]);
        }

        // Sem OAB (coleta por processo), a publicação fica ligada só ao processo.
        if ($oab !== null) {
            $publicacao->oabs()->syncWithoutDetaching([$oab->id]);
        }

        return $publicacao;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function dadosEstruturados(array $item): array
    {
        return [
            'classe' => $item['nomeClasse'] ?? null,
            'codigo_classe' => $item['codigoClasse'] ?? null,
            'tipo_documento' => $item['tipoDocumento'] ?? null,
            'numero_comunicacao' => $item['numeroComunicacao'] ?? null,
            'hash' => $item['hash'] ?? null,
            'meio' => $item['meiocompleto'] ?? null,
            'ativo' => (bool) ($item['ativo'] ?? true),
            'status' => $item['status'] ?? null,
            // Todas as partes da publicação, com o polo (A ativo, P passivo, T terceiro interessado).
            'partes' => collect($item['destinatarios'] ?? [])
                ->map(fn ($parte): array => ['nome' => trim((string) ($parte['nome'] ?? '')), 'polo' => (string) ($parte['polo'] ?? '')])
                ->filter(fn (array $parte): bool => $parte['nome'] !== '')
                ->values()
                ->all(),
            'motivo_cancelamento' => $item['motivo_cancelamento'] ?? null,
            'data_cancelamento' => $item['data_cancelamento'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function numeroDoProcesso(array $item): string
    {
        return preg_replace('/\D/', '', (string) ($item['numero_processo'] ?? $item['numeroprocessocommascara'] ?? ''));
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function dataDisponibilizacao(array $item): Carbon
    {
        return Carbon::parse((string) $item['data_disponibilizacao'], 'America/Sao_Paulo')->startOfDay();
    }
}
