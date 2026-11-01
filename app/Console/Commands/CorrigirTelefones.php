<?php

namespace App\Console\Commands;

use App\Models\ContatoTelefone;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Corrige os telefones já gravados (ex.: os importados do Astrea com 0 e 55 à frente do DDD).
 * Com --simular, só mostra quantos mudariam.
 */
#[Signature('contatos:corrigir-telefones {--simular : Só conta, sem gravar}')]
#[Description('Normaliza os telefones dos contatos (DDD + número, sem zero de tronco nem 55 do país)')]
class CorrigirTelefones extends Command
{
    public function handle(): int
    {
        $alterados = 0;

        ContatoTelefone::query()->orderBy('id')->chunkById(500, function ($telefones) use (&$alterados): void {
            foreach ($telefones as $telefone) {
                $novo = ContatoTelefone::normalizarNumero((string) $telefone->getRawOriginal('numero'));

                if ($novo !== (string) $telefone->getRawOriginal('numero')) {
                    $alterados++;

                    if (! $this->option('simular')) {
                        ContatoTelefone::query()->whereKey($telefone->id)->update(['numero' => $novo]);
                    }
                }
            }
        });

        $this->info(($this->option('simular') ? 'Telefones que seriam corrigidos: ' : 'Telefones corrigidos: ').$alterados.'.');

        return self::SUCCESS;
    }
}
