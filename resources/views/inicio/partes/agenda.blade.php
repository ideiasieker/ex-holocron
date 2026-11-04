{{-- Lista dos eventos da agenda no mesmo período e usuário do gráfico. Mostra até 15 itens. --}}
@php
    $itens = $indicadores['itens'];
@endphp

<section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-eventos">
    <div class="mb-4 flex items-center">
        <h2 id="titulo-eventos" class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Eventos da agenda</h2>
        <a href="{{ route('agenda.index') }}" class="text-base text-acento-forte hover:underline">Agenda</a>
    </div>

    <p class="mb-3 text-base text-texto-secundario first-letter:uppercase">{{ $indicadores['periodo']['titulo'] }}</p>

    <ul class="space-y-1 text-base">
        @forelse ($itens->take(15) as $item)
            <li class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                <span class="w-28 shrink-0 text-texto-secundario">{{ $item['inicio']->format('d/m') }}{{ $item['dia_inteiro'] ? '' : ' '.$item['inicio']->format('H:i') }}</span>
                <a href="{{ $item['url'] }}" @if (in_array($item['tipo'], ['evento', 'tarefa'], true)) data-lightbox @endif class="flex-1 truncate hover:underline">{{ $item['titulo'] }}</a>
                <span class="shrink-0 text-texto-secundario">{{ $item['situacao'] }}</span>
            </li>
        @empty
            <li class="px-3 py-2 text-texto-suave">Nenhum evento neste período.</li>
        @endforelse
    </ul>

    @if ($itens->count() > 15)
        <p class="mt-3 text-base text-texto-secundario">Mostrando 15 de {{ $itens->count() }} eventos.</p>
    @endif
</section>
