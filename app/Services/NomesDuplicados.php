<?php

namespace App\Services;

use App\Models\Contato;
use App\Models\Processo;
use App\Support\NormalizadorBusca;
use Illuminate\Support\Collection;

/**
 * Encontra cadastros com nome parecido. A comparação ignora acento, maiúsculas, preposições
 * (de, da, do, dos, das, e) e a ordem das palavras: "Maria de Souza" e "Souza Maria" são o mesmo nome.
 * CPF e CNPJ já são únicos no banco; aqui se confere o que não tem documento e os títulos de processo.
 */
class NomesDuplicados
{
    private const PREPOSICOES = ['de', 'da', 'do', 'dos', 'das', 'e'];

    /**
     * @return Collection<int, array{chave: string, contatos: Collection<int, Contato>}>
     */
    public function contatos(): Collection
    {
        return Contato::query()->orderBy('nome')->get()
            ->groupBy(fn (Contato $contato): string => self::chaveDeNome($contato->nome))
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
            ->groupBy(fn (Processo $processo): string => self::chaveDeNome($processo->titulo))
            ->filter(fn (Collection $grupo, string $chave): bool => $chave !== '' && $grupo->count() > 1)
            ->map(fn (Collection $grupo, string $chave): array => ['chave' => $chave, 'processos' => $grupo->values()])
            ->values();
    }

    public function contatoTemHomonimo(Contato $contato): bool
    {
        $chave = self::chaveDeNome($contato->nome);

        return $chave !== '' && Contato::query()->where('id', '!=', $contato->id)->get(['id', 'nome'])
            ->contains(fn (Contato $outro): bool => self::chaveDeNome($outro->nome) === $chave);
    }

    public function processoTemHomonimo(Processo $processo): bool
    {
        $chave = self::chaveDeNome($processo->titulo);

        return $chave !== '' && Processo::query()->where('id', '!=', $processo->id)->whereNotNull('titulo')->get(['id', 'titulo'])
            ->contains(fn (Processo $outro): bool => self::chaveDeNome($outro->titulo) === $chave);
    }

    /**
     * Chave de comparação: palavras sem acento, sem preposições, em ordem alfabética.
     */
    public static function chaveDeNome(?string $nome): string
    {
        $normalizado = (string) NormalizadorBusca::normalizar($nome ?? '');
        $palavras = array_filter(preg_split('/[^a-z0-9]+/', $normalizado) ?: [], fn (string $palavra): bool => $palavra !== '' && ! in_array($palavra, self::PREPOSICOES, true));
        sort($palavras);

        return implode(' ', $palavras);
    }
}
