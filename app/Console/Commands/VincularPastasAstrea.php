<?php

namespace App\Console\Commands;

use App\Exceptions\OneDriveException;
use App\Models\Contato;
use App\Models\Processo;
use App\Models\Qualificacao;
use App\Services\PastasOneDrive;
use App\Support\NormalizadorBusca;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Pasta raiz do cliente no OneDrive ("N100 - LUCAS DIAS RODRIGUES"). A ligação é por cliente:
 * a pasta vai para o contato cujo nome é o nome da pasta (empresas que usam o mesmo código não
 * recebem a pasta; chegam por código). O processo mantém a pasta gravada (ex.: N100.27).
 * Nada é criado no OneDrive.
 */
#[Signature('astrea:vincular-pastas {--simular : Mostra o que seria ligado, sem gravar}')]
#[Description('Liga a pasta raiz de cada cliente do Astrea no OneDrive, pelo nome da pasta')]
class VincularPastasAstrea extends Command
{
    /**
     * Pasta raiz do código do processo: N100.27 vira N100.
     */
    public static function raizDoCodigo(string $codigo): string
    {
        return preg_replace('/\.\d+$/', '', $codigo);
    }

    public function handle(PastasOneDrive $pastas): int
    {
        if (! $pastas->pronto()) {
            $this->error('O OneDrive não está conectado neste ambiente.');

            return self::FAILURE;
        }

        $porCodigo = $pastas->pastasComCodigo(true);

        // Clientes de cada raiz (um processo com cliente define a raiz desse cliente).
        $clientesDaRaiz = [];
        $idsDeCliente = Qualificacao::withTrashed()->where('representa_cliente', true)->pluck('id')->all();
        Processo::query()->whereNotNull('codigo_pasta')->orderBy('id')->each(function (Processo $processo) use (&$clientesDaRaiz, $idsDeCliente): void {
            foreach ($processo->contatos()->wherePivotIn('qualificacao_id', $idsDeCliente)->get() as $cliente) {
                $clientesDaRaiz[self::raizDoCodigo($processo->codigo_pasta)][$cliente->id] = true;
            }
        });

        $ligados = 0;
        $jaLigados = 0;
        $semPasta = [];
        $duplicadas = [];
        $semNomeCorrespondente = [];

        foreach ($clientesDaRaiz as $codigo => $clientes) {
            $candidatas = $porCodigo[mb_strtoupper($codigo)] ?? [];

            if ($candidatas === []) {
                $semPasta[] = $codigo;

                continue;
            }

            if (count($candidatas) > 1) {
                $duplicadas[] = $codigo;

                continue;
            }

            $pasta = $candidatas[0];
            $nomeDaPasta = NormalizadorBusca::normalizar(trim(explode(' - ', $pasta['nome'], 2)[1] ?? ''));
            $cliente = Contato::query()->whereIn('id', array_keys($clientes))->get()
                ->first(fn (Contato $contato): bool => NormalizadorBusca::normalizar($contato->nome) === $nomeDaPasta);

            if ($cliente === null) {
                $semNomeCorrespondente[] = $codigo;

                continue;
            }

            if ($pastas->pastaDe($cliente) !== null) {
                $jaLigados++;

                continue;
            }

            if ($this->option('simular')) {
                $ligados++;

                continue;
            }

            try {
                $pastas->associar($cliente, $pasta['id'], true);
                if (blank($cliente->codigo_pasta)) {
                    $cliente->forceFill(['codigo_pasta' => $codigo])->saveQuietly();
                }
                $ligados++;
            } catch (OneDriveException $erro) {
                $semPasta[] = $codigo.' ('.$erro->getMessage().')';
            }
        }

        $this->info(($this->option('simular') ? 'Seriam ligados: ' : 'Ligados: ').$ligados.' · já ligados: '.$jaLigados.' · sem pasta: '.count($semPasta).' · sem cliente de mesmo nome: '.count($semNomeCorrespondente).' · pasta duplicada: '.count($duplicadas));

        if ($semPasta !== []) {
            $this->warn('Sem pasta ou pasta em conflito: '.implode(', ', array_slice(array_unique($semPasta), 0, 50)));
        }

        if ($semNomeCorrespondente !== []) {
            $this->warn('Pasta sem cliente de mesmo nome (ligar à mão): '.implode(', ', array_slice(array_unique($semNomeCorrespondente), 0, 50)));
        }

        if ($duplicadas !== []) {
            $this->warn('Mais de uma pasta com o mesmo código (conferir antes): '.implode(', ', array_unique($duplicadas)));
        }

        return self::SUCCESS;
    }
}
