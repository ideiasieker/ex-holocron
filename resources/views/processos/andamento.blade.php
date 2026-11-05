<x-layouts.app titulo="Andamento">
    <article class="rounded-card bg-superficie p-6 shadow-suave">
        <p class="mb-3 text-base text-texto-secundario">
            {{ $andamento->data->format('d/m/Y H:i') }} · {{ $andamento->fonte === \App\Enums\FontePublicacao::Manual ? 'Manual' : $andamento->fonte->rotulo() }}
            · {{ $andamento->criador?->name ?? ($andamento->fonte === \App\Enums\FontePublicacao::Manual ? '—' : $andamento->fonte->rotulo()) }}
        </p>
        <p class="whitespace-pre-line text-base text-texto">{{ $andamento->descricao }}</p>
    </article>
</x-layouts.app>
