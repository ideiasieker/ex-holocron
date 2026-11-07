<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Consulta pública das comunicações do DJEN (Comunica PJe). Sem chave.
 * Pagina respeitando o limite da API, espaça as chamadas e tenta de novo em falhas transitórias.
 */
class ComunicaPje
{
    public const ITENS_POR_PAGINA = 50;

    /** Intervalo entre páginas, em microssegundos (500 ms). */
    private const ESPACAMENTO_US = 500_000;

    private const MAX_PAGINAS = 200;

    /**
     * Todas as comunicações de uma OAB na janela de disponibilização. Devolve os itens como vieram da API.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function comunicacoesDaOab(string $numeroOab, string $uf, CarbonInterface $inicio, CarbonInterface $fim, ?string $siglaTribunal = null): Collection
    {
        return $this->coletar(array_filter([
            'numeroOab' => preg_replace('/\D/', '', $numeroOab),
            'ufOab' => mb_strtoupper($uf),
            'siglaTribunal' => $siglaTribunal !== null ? mb_strtoupper($siglaTribunal) : null,
            'dataDisponibilizacaoInicio' => $inicio->format('Y-m-d'),
            'dataDisponibilizacaoFim' => $fim->format('Y-m-d'),
        ], fn ($valor): bool => $valor !== null));
    }

    /**
     * Todas as comunicações de um número CNJ, em qualquer tribunal, sem janela de datas.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function comunicacoesDoProcesso(string $numeroCnj): Collection
    {
        return $this->coletar(['numeroProcesso' => preg_replace('/\D/', '', $numeroCnj)]);
    }

    /**
     * @param  array<string, string>  $filtros
     * @return Collection<int, array<string, mixed>>
     */
    private function coletar(array $filtros): Collection
    {
        $itens = collect();
        $pagina = 1;

        do {
            $dados = $this->pagina($filtros, $pagina);
            $lote = collect($dados['items'] ?? []);
            $itens = $itens->concat($lote);
            $total = (int) ($dados['count'] ?? 0);
            $pagina++;

            if ($lote->isEmpty() || $pagina > self::MAX_PAGINAS) {
                break;
            }

            usleep(self::ESPACAMENTO_US);
        } while ($itens->count() < $total);

        return $itens;
    }

    /**
     * @param  array<string, string>  $filtros
     * @return array<string, mixed>
     */
    private function pagina(array $filtros, int $pagina): array
    {
        try {
            $resposta = Http::acceptJson()
                ->timeout(30)
                ->retry(3, 2000, fn (\Throwable $erro): bool => $erro instanceof ConnectionException || ($erro instanceof RequestException && $erro->response->serverError()), throw: false)
                ->get(config('services.comunica.url').'/comunicacao', [
                    ...$filtros,
                    'pagina' => $pagina,
                    'itensPorPagina' => self::ITENS_POR_PAGINA,
                ]);
        } catch (ConnectionException $erro) {
            throw new RuntimeException('Não consegui falar com o Comunica PJe: '.$erro->getMessage());
        }

        if ($resposta->status() === 403) {
            throw new RuntimeException('O Comunica PJe recusou a consulta (403). Verifique se o servidor está no Brasil.');
        }

        if ($resposta->failed()) {
            throw new RuntimeException('O Comunica PJe respondeu com erro '.$resposta->status().'.');
        }

        return (array) $resposta->json();
    }
}
