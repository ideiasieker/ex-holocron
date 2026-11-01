<?php

namespace App\Console\Commands;

use App\Models\Contrato;
use App\Models\PalavraSeguranca;
use App\Services\PalavrasSeguranca;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Passa as palavras que estavam reservadas por contrato para o cliente do contrato.
 * Sem --confirmar, só mostra o que mudaria. Um cliente fica com a primeira palavra; as outras continuam
 * reservadas (nunca se repetem), mas deixam de aparecer.
 */
#[Signature('palavras:migrar-clientes {--confirmar : Grava a mudança (sem isto, só mostra)}')]
#[Description('Move as palavras de segurança reservadas por contrato para o cliente')]
class MigrarPalavrasParaClientes extends Command
{
    public function handle(): int
    {
        $confirmar = (bool) $this->option('confirmar');
        $migradas = 0;
        $puladas = 0;
        $clientesComPalavra = [];

        PalavraSeguranca::query()
            ->where('usada_para_tipo', (new Contrato)->getMorphClass())
            ->orderBy('id')
            ->get()
            ->each(function (PalavraSeguranca $palavra) use ($confirmar, &$migradas, &$puladas, &$clientesComPalavra): void {
                $contrato = Contrato::withTrashed()->find($palavra->usada_para_id);
                $contato = $contrato?->contato;

                if ($contato === null || in_array($contato->getKey(), $clientesComPalavra, true) || PalavrasSeguranca::doContato($contato) !== null) {
                    $puladas++;

                    return;
                }

                $migradas++;
                $clientesComPalavra[] = $contato->getKey();

                if ($confirmar) {
                    $palavra->forceFill([
                        'usada_para_tipo' => $contato->getMorphClass(),
                        'usada_para_id' => $contato->getKey(),
                    ])->save();
                }
            });

        $this->info(($confirmar ? 'Migradas: ' : 'Seriam migradas: ').$migradas.' · Puladas (cliente já tem palavra ou sem cliente): '.$puladas);

        if (! $confirmar) {
            $this->comment('Rode com --confirmar para gravar.');
        }

        return self::SUCCESS;
    }
}
