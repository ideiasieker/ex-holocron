<?php

namespace App\Services;

use App\Exceptions\OneDriveException;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Support\NormalizadorBusca;

/**
 * Liga a pasta raiz de cada cliente do Astrea no OneDrive, pelo nome da pasta. A ligação é por cliente:
 * a pasta vai para o contato cujo nome é o nome da pasta (empresas que usam o mesmo código não recebem
 * a pasta; chegam por código). O processo mantém a pasta gravada (ex.: N100.27). Nada é criado no OneDrive.
 *
 * Usado pelo comando astrea:vincular-pastas e, ao fim de cada importação, pelo importador.
 */
class VinculoPastasAstrea
{
    public function __construct(private PastasOneDrive $pastas) {}

    /**
     * Pasta raiz do código do processo: N100.27 vira N100.
     */
    public static function raizDoCodigo(string $codigo): string
    {
        return preg_replace('/\.\d+$/', '', $codigo);
    }

    /**
     * @return array{ligados: int, jaLigados: int, semPasta: list<string>, semNomeCorrespondente: list<string>, duplicadas: list<string>}|null null quando o OneDrive não está conectado
     */
    public function vincular(bool $simular = false): ?array
    {
        if (! $this->pastas->pronto()) {
            return null;
        }

        $porCodigo = $this->pastas->pastasComCodigo(true);

        // Clientes de cada raiz (um processo com cliente define a raiz desse cliente).
        $clientesDaRaiz = [];
        $idsDeCliente = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();
        Processo::query()->whereNotNull('codigo_pasta')->orderBy('id')->each(function (Processo $processo) use (&$clientesDaRaiz, $idsDeCliente): void {
            foreach ($processo->contatos()->wherePivotIn('qualificacao_id', $idsDeCliente)->get() as $cliente) {
                $clientesDaRaiz[self::raizDoCodigo($processo->codigo_pasta)][$cliente->id] = true;
            }
        });

        $resultado = ['ligados' => 0, 'jaLigados' => 0, 'semPasta' => [], 'semNomeCorrespondente' => [], 'duplicadas' => []];

        foreach ($clientesDaRaiz as $codigo => $clientes) {
            $candidatas = $porCodigo[mb_strtoupper($codigo)] ?? [];

            if ($candidatas === []) {
                $resultado['semPasta'][] = $codigo;

                continue;
            }

            if (count($candidatas) > 1) {
                $resultado['duplicadas'][] = $codigo;

                continue;
            }

            $pasta = $candidatas[0];
            $nomeDaPasta = NormalizadorBusca::normalizar(trim(explode(' - ', $pasta['nome'], 2)[1] ?? ''));
            $cliente = Contato::query()->whereIn('id', array_keys($clientes))->get()
                ->first(fn (Contato $contato): bool => NormalizadorBusca::normalizar($contato->nome) === $nomeDaPasta);

            if ($cliente === null) {
                $resultado['semNomeCorrespondente'][] = $codigo;

                continue;
            }

            if ($this->pastas->pastaDe($cliente) !== null) {
                $resultado['jaLigados']++;

                continue;
            }

            if ($simular) {
                $resultado['ligados']++;

                continue;
            }

            try {
                $this->pastas->associar($cliente, $pasta['id'], true);
                if (blank($cliente->codigo_pasta)) {
                    $cliente->forceFill(['codigo_pasta' => $codigo])->saveQuietly();
                }
                $resultado['ligados']++;
            } catch (OneDriveException $erro) {
                $resultado['semPasta'][] = $codigo.' ('.$erro->getMessage().')';
            }
        }

        // Depois da ligação por nome, a mesma regra por código de pasta (arquivos:associar-pastas) corrige
        // as pastas quebradas e liga os clientes que têm código e ainda não têm pasta válida.
        if (! $simular) {
            $porCodigoResultado = $this->pastas->vincularTodosPorCodigo(true)['contagem'];
            $resultado['ligados'] += $porCodigoResultado['associar'];
        }

        return $resultado;
    }
}
