{{-- Agenda do período e do escopo do gráfico, agrupada por dia. Mostra até 30 itens e avisa quando há mais. --}}
@php
    $itens = $indicadores['itens'];
    $limite = 30;
    $porDia = $itens->take($limite)->groupBy(fn (array $item): string => $item['inicio']->format('Y-m-d'));
@endphp

<section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-agenda">
    <div class="mb-4 flex items-center">
        <h2 id="titulo-agenda" class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Agenda</h2>
        <a href="{{ route('agenda.index') }}" class="text-base text-acento-forte hover:underline">Ver agenda</a>
    </div>

    <p class="mb-4 text-base text-texto-secundario first-letter:uppercase">{{ $indicadores['periodo']['titulo'] }}</p>

    @forelse ($porDia as $data => $doDia)
        <div class="mb-5 last:mb-0">
            <p class="mb-2 flex items-baseline gap-3 text-base">
                <span class="font-medium text-titulo first-letter:uppercase">{{ \Illuminate\Support\Carbon::parse($data)->translatedFormat('l') }}</span>
                <span class="text-texto-secundario">{{ \Illuminate\Support\Carbon::parse($data)->format('d/m') }}</span>
                @if (\Illuminate\Support\Carbon::parse($data)->isToday())
                    <span class="rounded-pill bg-acento-suave px-2 text-acento-forte">Hoje</span>
                @endif
            </p>

            <ul class="space-y-1 text-base">
                @foreach ($doDia as $item)
                    <li class="flex gap-3 rounded-pill px-3 py-1.5 hover:bg-areia-clara">
                        <span class="w-16 shrink-0 tabular-nums text-texto-secundario">{{ $item['dia_inteiro'] ? 'Dia' : $item['inicio']->format('H:i') }}</span>
                        <a href="{{ $item['url'] }}" @if (in_array($item['tipo'], ['evento', 'tarefa'], true)) data-lightbox @endif class="min-w-0 flex-1 truncate hover:underline">{{ $item['titulo'] }}</a>
                        <span class="shrink-0 text-texto-secundario">{{ $item['situacao'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p class="px-3 py-2 text-base text-texto-suave">Nenhum evento neste período.</p>
    @endforelse

    @if ($itens->count() > $limite)
        <p class="mt-4 text-base text-texto-secundario">Mostrando {{ $limite }} de {{ $itens->count() }} itens.</p>
    @endif
</section>
