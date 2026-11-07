<?php

namespace App\Jobs;

use App\Services\ConsultaProcessual;
use App\Support\AliasDataJud;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

/**
 * Consulta um lote de números CNJ (DJEN e capa do DataJud) em segundo plano. O progresso fica no
 * cache, sob a chave do lote. Nada é gravado em processos: o cadastro continua sendo ação da pessoa.
 */
class ConsultarLoteCnj implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 0;

    /**
     * @param  array<int, string>  $numeros
     */
    public function __construct(public string $loteId, public array $numeros, public ?string $tribunal = null) {}

    public static function chave(string $loteId): string
    {
        return 'consulta-lote-cnj:'.$loteId;
    }

    public function handle(ConsultaProcessual $consulta): void
    {
        foreach ($this->numeros as $numero) {
            if ($this->tribunal !== null && ! AliasDataJud::pertenceAoTribunal($numero, $this->tribunal)) {
                $this->atualizar($numero, ['status' => 'fora_do_filtro']);

                continue;
            }

            $this->atualizar($numero, ['status' => 'consultando']);

            try {
                $resultado = $consulta->porNumero($numero);

                $this->atualizar($numero, [
                    'status' => 'pronto',
                    'resumo' => $this->resumir($resultado),
                    'erro_capa' => $resultado['erro_capa'],
                ]);
            } catch (Throwable $erro) {
                $this->atualizar($numero, ['status' => 'erro', 'erro' => $erro instanceof RuntimeException ? $erro->getMessage() : 'Erro inesperado na consulta.']);
            }
        }

        $estado = Cache::get(self::chave($this->loteId), []);
        $estado['concluido'] = true;
        Cache::put(self::chave($this->loteId), $estado, now()->addDay());
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function atualizar(string $numero, array $dados): void
    {
        $estado = Cache::get(self::chave($this->loteId), ['concluido' => false, 'itens' => []]);
        $estado['itens'][$numero] = array_merge($estado['itens'][$numero] ?? ['numero_cnj' => $numero], $dados);
        Cache::put(self::chave($this->loteId), $estado, now()->addDay());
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
