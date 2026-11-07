<?php

namespace App\Services;

use App\Support\NormalizadorBusca;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Índice em memória dos andamentos e publicações já gravados, por processo e dia.
 * Usado na importação do Astrea para não duplicar um histórico que já veio do DataJud ou do DJEN.
 * Dois textos são o mesmo evento quando um contém o começo do outro (40 caracteres, sem acento e sem caixa).
 */
class IndiceDeHistorico
{
    private const TAMANHO_COMPARACAO = 40;

    /** @var array<string, list<string>> */
    private array $textos = [];

    public static function carregar(): self
    {
        $indice = new self;

        DB::table('andamentos')->select(['processo_id', 'data', 'descricao'])->orderBy('id')->chunk(5000, function ($linhas) use ($indice): void {
            foreach ($linhas as $linha) {
                $indice->registrarTexto((int) $linha->processo_id, Carbon::parse($linha->data), (string) $linha->descricao);
            }
        });

        DB::table('publicacoes')->whereNotNull('processo_id')->select(['processo_id', 'data_disponibilizacao', 'data_publicacao', 'conteudo'])->orderBy('id')->chunk(5000, function ($linhas) use ($indice): void {
            foreach ($linhas as $linha) {
                $data = $linha->data_disponibilizacao ?? $linha->data_publicacao;

                if ($data !== null) {
                    $indice->registrarTexto((int) $linha->processo_id, Carbon::parse($data), (string) $linha->conteudo);
                }
            }
        });

        return $indice;
    }

    public function jaExiste(int $processoId, CarbonInterface $data, string $texto): bool
    {
        $candidato = $this->normalizar($texto);

        if ($candidato === '') {
            return false;
        }

        foreach ($this->textos[$this->chave($processoId, $data)] ?? [] as $existente) {
            if ($this->coincidem($candidato, $existente)) {
                return true;
            }
        }

        return false;
    }

    public function registrar(int $processoId, CarbonInterface $data, string $texto): void
    {
        $this->registrarTexto($processoId, $data, $texto);
    }

    private function registrarTexto(int $processoId, CarbonInterface $data, string $texto): void
    {
        $normalizado = $this->normalizar($texto);

        if ($normalizado !== '') {
            $this->textos[$this->chave($processoId, $data)][] = $normalizado;
        }
    }

    private function chave(int $processoId, CarbonInterface $data): string
    {
        return $processoId.'|'.$data->format('Y-m-d');
    }

    private function normalizar(string $texto): string
    {
        return (string) NormalizadorBusca::normalizar(trim($texto));
    }

    private function coincidem(string $a, string $b): bool
    {
        $inicioA = mb_substr($a, 0, self::TAMANHO_COMPARACAO);
        $inicioB = mb_substr($b, 0, self::TAMANHO_COMPARACAO);

        return str_contains($b, $inicioA) || str_contains($a, $inicioB);
    }
}
