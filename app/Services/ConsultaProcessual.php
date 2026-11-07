<?php

namespace App\Services;

use App\Exceptions\DataJudBloqueado;
use App\Support\NumeroCnj;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Consulta de processos em todos os tribunais. Só lê: nada é gravado aqui.
 *
 * - Por OAB e por número: DJEN (Comunica PJe). Traz as comunicações (intimações e publicações),
 *   então só encontra processo que teve publicação no período.
 * - Por número: também a capa do DataJud, quando a chave está configurada. O DataJud não aceita
 *   busca por OAB nem por parte.
 */
class ConsultaProcessual
{
    public function __construct(
        private ComunicaPje $comunica,
        private DataJud $dataJud,
    ) {}

    /**
     * @return array{numero_cnj: string, numero_formatado: ?string, resumo: ?array<string, mixed>, capa: ?array<string, mixed>, erro_capa: ?string}
     */
    public function porNumero(string $numeroCnj, bool $pararEm429 = false): array
    {
        $numero = NumeroCnj::normalizar($numeroCnj) ?? preg_replace('/\D/', '', $numeroCnj);
        $resumo = $this->agrupar($this->comunica->comunicacoesDoProcesso($numero))->first();

        $capa = null;
        $erroCapa = null;

        try {
            $capa = NumeroCnj::valido($numero) ? $this->dataJud->processo($numero) : null;
        } catch (DataJudBloqueado $erro) {
            if ($pararEm429) {
                throw $erro;
            }

            $erroCapa = $erro->getMessage();
        } catch (RuntimeException $erro) {
            $erroCapa = $erro->getMessage();
        }

        return [
            'numero_cnj' => $numero,
            'numero_formatado' => NumeroCnj::formatar($numero),
            'resumo' => $resumo,
            'capa' => $capa,
            'erro_capa' => $erroCapa,
        ];
    }

    /**
     * Processos com comunicação para a OAB no período, um por linha (agrupado pelo número CNJ).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function porOab(string $numeroOab, string $uf, CarbonInterface $inicio, CarbonInterface $fim, ?string $siglaTribunal = null): Collection
    {
        return $this->agrupar($this->comunica->comunicacoesDaOab($numeroOab, $uf, $inicio, $fim, $siglaTribunal))
            ->sortByDesc('ultima_disponibilizacao')
            ->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $comunicacoes
     * @return Collection<int, array<string, mixed>>
     */
    private function agrupar(Collection $comunicacoes): Collection
    {
        return $comunicacoes
            ->filter(fn (array $item): bool => filled($item['numero_processo'] ?? null))
            ->groupBy(fn (array $item): string => (string) $item['numero_processo'])
            ->map(function (Collection $grupo, string $numero): array {
                $recente = $grupo->sortByDesc('data_disponibilizacao')->first();

                return [
                    'numero_cnj' => $numero,
                    'numero_formatado' => NumeroCnj::formatar($numero) ?? ($recente['numeroprocessocommascara'] ?? $numero),
                    'tribunal' => $recente['siglaTribunal'] ?? null,
                    'orgao_julgador' => $recente['nomeOrgao'] ?? null,
                    'classe' => $recente['nomeClasse'] ?? null,
                    'ultima_disponibilizacao' => $grupo->max('data_disponibilizacao'),
                    'comunicacoes' => $grupo->count(),
                    'tipos' => $grupo->pluck('tipoComunicacao')->filter()->unique()->values()->all(),
                ];
            })
            ->values();
    }
}
