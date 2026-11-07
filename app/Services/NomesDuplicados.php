<?php

namespace App\Services;

use App\Models\Contato;
use App\Models\Processo;
use App\Support\NormalizadorBusca;
use Illuminate\Support\Collection;

/**
 * Encontra cadastros com nome igual (sem acento e sem diferença de maiúsculas).
 * CPF e CNPJ já são únicos no banco; aqui se checa o que não tem documento e os títulos de processo.
 */
class NomesDuplicados
{
    /**
     * @return Collection<int, array{chave: string, contatos: Collection<int, Contato>}>
     */
    public function contatos(): Collection
    {
        return Contato::query()->orderBy('nome')->get()
            ->groupBy(fn (Contato $contato): string => (string) NormalizadorBusca::normalizar($contato->nome))
            ->filter(fn (Collection $grupo, string $chave): bool => $chave !== '' && $grupo->count() > 1)
            ->map(fn (Collection $grupo, string $chave): array => ['chave' => $chave, 'contatos' => $grupo->values()])
            ->values();
    }

    /**
     * @return Collection<int, array{chave: string, processos: Collection<int, Processo>}>
     */
    public function processos(): Collection
    {
        return Processo::query()->whereNotNull('titulo')->orderBy('titulo')->get()
            ->groupBy(fn (Processo $processo): string => (string) NormalizadorBusca::normalizar($processo->titulo))
            ->filter(fn (Collection $grupo, string $chave): bool => $chave !== '' && $grupo->count() > 1)
            ->map(fn (Collection $grupo, string $chave): array => ['chave' => $chave, 'processos' => $grupo->values()])
            ->values();
    }

    public function contatoTemHomonimo(Contato $contato): bool
    {
        $chave = NormalizadorBusca::normalizar($contato->nome);

        return $chave !== null && Contato::query()->where('id', '!=', $contato->id)->get(['id', 'nome'])
            ->contains(fn (Contato $outro): bool => NormalizadorBusca::normalizar($outro->nome) === $chave);
    }

    public function processoTemHomonimo(Processo $processo): bool
    {
        $chave = NormalizadorBusca::normalizar($processo->titulo);

        return $chave !== null && Processo::query()->where('id', '!=', $processo->id)->whereNotNull('titulo')->get(['id', 'titulo'])
            ->contains(fn (Processo $outro): bool => NormalizadorBusca::normalizar($outro->titulo) === $chave);
    }
}
