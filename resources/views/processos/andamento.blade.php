<x-layouts.app titulo="Andamento">
    <article class="rounded-card bg-superficie p-6 shadow-suave">
        <p class="mb-3 text-base text-texto-secundario">
            {{ $andamento->data->format('d/m/Y H:i') }} · {{ $andamento->fonte === \App\Enums\FontePublicacao::Manual ? 'Manual' : $andamento->fonte->rotulo() }}
            · {{ $andamento->criador?->name ?? ($andamento->fonte === \App\Enums\FontePublicacao::Manual ? '—' : $andamento->fonte->rotulo()) }}
        </p>
        @if ($textoHtml !== null)
            <div class="texto-comunicacao text-base text-texto">{!! $textoHtml !!}</div>
        @else
            <p class="whitespace-pre-line text-base text-texto">{{ $andamento->descricao }}</p>
        @endif
    </article>
</x-layouts.app>

<style>
    .texto-comunicacao p { margin-bottom: .6rem; }
    .texto-comunicacao table { border-collapse: collapse; width: 100%; margin: .5rem 0; }
    .texto-comunicacao td, .texto-comunicacao th { border: 1px solid #E5E5DF; padding: .25rem .5rem; text-align: left; }
    .texto-comunicacao h1, .texto-comunicacao h2, .texto-comunicacao h3, .texto-comunicacao h4 { font-weight: 600; margin: .75rem 0 .4rem; }
    .texto-comunicacao ul { list-style: disc; padding-left: 1.25rem; margin-bottom: .6rem; }
    .texto-comunicacao ol { list-style: decimal; padding-left: 1.25rem; margin-bottom: .6rem; }
</style>
