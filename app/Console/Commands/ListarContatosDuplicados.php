<?php

namespace App\Console\Commands;

use App\Models\Contato;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Lista clientes cadastrados mais de uma vez (mesmo nome). Só lê: não altera nada.
 * Cada cadastro tem a sua própria pasta no OneDrive, então o duplicado aparece lá também.
 */
#[Signature('contatos:duplicados')]
#[Description('Lista clientes cadastrados mais de uma vez, com a pasta de cada um. Não altera nada.')]
class ListarContatosDuplicados extends Command
{
    public function handle(): int
    {
        $nomes = Contato::query()
            ->whereNotNull('nome_busca')
            ->groupBy('nome_busca')
            ->havingRaw('count(*) > 1')
            ->orderBy('nome_busca')
            ->pluck('nome_busca');

        if ($nomes->isEmpty()) {
            $this->info('Nenhum cliente cadastrado mais de uma vez.');

            return self::SUCCESS;
        }

        foreach ($nomes as $nome) {
            $this->line('');
            $this->line("Cliente: {$nome}");

            $this->table(
                ['ID', 'Nome', 'Pasta', 'Cadastrado em'],
                Contato::query()->where('nome_busca', $nome)->orderBy('id')->get()
                    ->map(fn (Contato $contato): array => [$contato->id, $contato->nome, $contato->codigo_pasta ?: '—', $contato->created_at?->format('d/m/Y H:i')])
                    ->all(),
            );
        }

        $this->info($nomes->count().' cliente(s) com cadastro repetido. Nada foi alterado.');

        return self::SUCCESS;
    }
}
