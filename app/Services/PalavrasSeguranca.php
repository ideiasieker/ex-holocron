<?php

namespace App\Services;

use App\Models\Contato;
use App\Models\Contrato;
use App\Models\PalavraSeguranca;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Palavras de segurança dos contratos. Cada contrato gerado reserva uma palavra, que nunca se repete.
 * O tema muda todo mês até 01/01/2027, e depois a cada trimestre. Quando restam 10 palavras do tema,
 * um novo lote é gerado (50 palavras do tema, nunca repetidas).
 */
class PalavrasSeguranca
{
    public const LIMITE_REPOSICAO = 10;

    public const TAMANHO_LOTE = 50;

    public const MUDANCA_TRIMESTRAL = '2027-01-01';

    /**
     * Tema do período da data: mensal até 01/01/2027, depois trimestral.
     */
    public static function temaDoPeriodo(?Carbon $data = null): string
    {
        $data ??= now();
        $temas = array_keys(config('palavras_seguranca'));

        if ($data->lt(Carbon::parse(self::MUDANCA_TRIMESTRAL))) {
            $indice = ($data->year * 12 + $data->month) % count($temas);
        } else {
            $indice = ($data->year * 4 + $data->quarter) % count($temas);
        }

        return $temas[$indice];
    }

    /**
     * Reserva uma palavra para o destino (contrato). Devolve null se não houver palavra disponível em nenhum tema.
     */
    public static function reservar(Model $destino): ?PalavraSeguranca
    {
        return DB::transaction(function () use ($destino): ?PalavraSeguranca {
            $tema = self::temaDoPeriodo();

            if (self::disponiveis($tema) <= self::LIMITE_REPOSICAO) {
                self::gerarLote($tema);
            }

            $palavra = self::proximaDisponivel($tema) ?? self::proximaDeOutroTema($tema);

            if ($palavra === null) {
                return null;
            }

            $palavra->forceFill([
                'usada_para_tipo' => $destino->getMorphClass(),
                'usada_para_id' => $destino->getKey(),
                'usada_em' => now(),
            ])->save();

            return $palavra;
        });
    }

    /**
     * Palavra reservada para o contrato, se já houver.
     */
    public static function doContrato(Contrato $contrato): ?PalavraSeguranca
    {
        return PalavraSeguranca::query()
            ->where('usada_para_tipo', $contrato->getMorphClass())
            ->where('usada_para_id', $contrato->getKey())
            ->first();
    }

    /**
     * Palavra do cliente: a do contrato mais recente que a tenha.
     */
    public static function doContato(Contato $contato): ?PalavraSeguranca
    {
        $contratoId = Contrato::query()->where('contato_id', $contato->id)->latest('id')->value('id');

        if ($contratoId === null) {
            return null;
        }

        return PalavraSeguranca::query()
            ->where('usada_para_tipo', (new Contrato)->getMorphClass())
            ->where('usada_para_id', $contratoId)
            ->first();
    }

    public static function disponiveis(string $tema): int
    {
        return PalavraSeguranca::query()->where('categoria', $tema)->whereNull('usada_em')->count();
    }

    /**
     * Gera o próximo lote do tema: palavras da lista que ainda não estão no banco.
     */
    public static function gerarLote(string $tema): int
    {
        $lista = config('palavras_seguranca.'.$tema, []);
        $existentes = PalavraSeguranca::query()->pluck('palavra')->map(fn ($p) => mb_strtolower((string) $p))->all();
        $lote = (int) PalavraSeguranca::query()->max('lote') + 1;

        $novas = collect($lista)
            ->reject(fn (string $p) => in_array(mb_strtolower($p), $existentes, true))
            ->take(self::TAMANHO_LOTE)
            ->values();

        foreach ($novas as $palavra) {
            PalavraSeguranca::query()->create(['palavra' => $palavra, 'categoria' => $tema, 'lote' => $lote]);
        }

        return $novas->count();
    }

    private static function proximaDisponivel(string $tema): ?PalavraSeguranca
    {
        return PalavraSeguranca::query()->where('categoria', $tema)->whereNull('usada_em')->orderBy('id')->lockForUpdate()->first();
    }

    private static function proximaDeOutroTema(string $temaAtual): ?PalavraSeguranca
    {
        foreach (array_keys(config('palavras_seguranca')) as $tema) {
            if ($tema === $temaAtual) {
                continue;
            }

            $palavra = self::proximaDisponivel($tema);

            if ($palavra !== null) {
                return $palavra;
            }
        }

        return null;
    }
}
