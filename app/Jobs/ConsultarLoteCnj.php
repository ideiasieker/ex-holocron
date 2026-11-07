<?php

namespace App\Jobs;

use App\Exceptions\DataJudBloqueado;
use App\Models\ConsultaProcessualRegistro;
use App\Services\ConsultaAgendadaDataJud;
use App\Services\ConsultaProcessual;
use App\Support\AliasDataJud;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

/**
 * Consulta os números CNJ de um registro (DJEN e capa do DataJud) em segundo plano. O andamento de
 * cada número é gravado no próprio registro. Nada é gravado em processos.
 */
class ConsultarLoteCnj implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 0;

    public function __construct(public int $registroId) {}

    public function handle(ConsultaProcessual $consulta): void
    {
        $registro = ConsultaProcessualRegistro::query()->find($this->registroId);

        if ($registro === null) {
            return;
        }

        $registro->update(['status' => 'consultando']);

        if (in_array('oab', $registro->tipos ?? [], true)) {
            $this->consultarOab($consulta, $registro);
        }

        $tribunal = $registro->parametros['tribunal'] ?? null;

        $primeiraConsultaAoDataJud = true;

        $numeros = array_values(array_filter(array_keys($registro->itens), fn (string $chave): bool => $chave !== '__oab'));

        foreach ($numeros as $numero) {
            if ($tribunal !== null && ! AliasDataJud::pertenceAoTribunal($numero, $tribunal)) {
                $this->atualizarItem($numero, ['status' => 'fora_do_filtro']);

                continue;
            }

            if (! $primeiraConsultaAoDataJud) {
                usleep(ConsultaAgendadaDataJud::PAUSA_ENTRE_CONSULTAS_US);
            }

            $primeiraConsultaAoDataJud = false;
            $this->atualizarItem($numero, ['status' => 'consultando']);

            try {
                $resultado = $consulta->porNumero($numero, pararEm429: true);

                $this->atualizarItem($numero, [
                    'status' => 'pronto',
                    'resumo' => $this->resumir($resultado),
                    'erro_capa' => $resultado['erro_capa'],
                ]);
            } catch (DataJudBloqueado $erro) {
                $this->atualizarItem($numero, ['status' => 'erro', 'erro' => $erro->getMessage()]);
                $this->pausarRestantes($numero);
                $registro->refresh()->update(['status' => 'interrompida', 'concluida_em' => now()]);

                return;
            } catch (Throwable $erro) {
                $this->atualizarItem($numero, [
                    'status' => 'erro',
                    'erro' => $erro instanceof RuntimeException ? $erro->getMessage() : 'Erro inesperado na consulta.',
                ]);
            }
        }

        $registro->refresh()->update(['status' => 'concluida', 'concluida_em' => now()]);
    }

    /**
     * Consulta as comunicações da OAB no DJEN (sem DataJud) e grava os processos encontrados no item da OAB.
     */
    private function consultarOab(ConsultaProcessual $consulta, ConsultaProcessualRegistro $registro): void
    {
        $this->atualizarItem('__oab', ['status' => 'consultando']);
        $parametros = $registro->parametros;

        try {
            $processos = $consulta->porOab(
                $parametros['oab'],
                $parametros['uf'],
                Carbon::parse($parametros['inicio'])->startOfDay(),
                Carbon::parse($parametros['fim'])->startOfDay(),
                $parametros['tribunal'] ?? null,
            )->values()->all();

            $this->atualizarItem('__oab', ['status' => 'pronto', 'processos' => $processos]);
        } catch (Throwable $erro) {
            $this->atualizarItem('__oab', ['status' => 'erro', 'erro' => $erro instanceof RuntimeException ? $erro->getMessage() : 'Erro inesperado na consulta da OAB.']);
        }
    }

    /**
     * Marca como pausados os números que ainda não foram consultados depois do que bateu no limite do DataJud.
     */
    private function pausarRestantes(string $numeroAtual): void
    {
        $registro = ConsultaProcessualRegistro::query()->find($this->registroId);

        if ($registro === null) {
            return;
        }

        $depois = false;
        $itens = $registro->itens;

        foreach (array_keys($itens) as $numero) {
            if ($depois && ($itens[$numero]['status'] ?? null) === 'na_fila') {
                $itens[$numero]['status'] = 'pausado';
            }

            $depois = $depois || $numero === $numeroAtual;
        }

        $registro->update(['itens' => $itens]);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function atualizarItem(string $numero, array $dados): void
    {
        $registro = ConsultaProcessualRegistro::query()->find($this->registroId);

        if ($registro === null) {
            return;
        }

        $itens = $registro->itens;
        $itens[$numero] = array_merge($itens[$numero] ?? ['numero_cnj' => $numero], $dados);
        $registro->update(['itens' => $itens]);
    }

    /**
     * @param  array<string, mixed>  $resultado
     * @return array{tribunal: ?string, orgao_julgador: ?string, classe: ?string, ultima_comunicacao: ?string}
     */
    private function resumir(array $resultado): array
    {
        $resumo = $resultado['resumo'] ?? null;
        $capa = $resultado['capa'] ?? null;

        return [
            'tribunal' => $capa['tribunal'] ?? $resumo['tribunal'] ?? null,
            'orgao_julgador' => $capa['orgaoJulgador']['nome'] ?? $resumo['orgao_julgador'] ?? null,
            'classe' => $capa['classe']['nome'] ?? $resumo['classe'] ?? null,
            'ultima_comunicacao' => $resumo['ultima_disponibilizacao'] ?? null,
        ];
    }
}
