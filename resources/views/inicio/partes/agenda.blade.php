{{-- Agenda do usuário logado, agrupada por dia, com período próprio (dia, semana ou mês; padrão: mês). Independe do gráfico. --}}
@php
    $itens = $agenda['itens'];
    $limite = 100;
    $porDia = $itens->take($limite)->groupBy(fn (array $item): string => $item['inicio']->format('Y-m-d'));
    $periodo = $agenda['periodo'];
    $parametrosDaPagina = \Illuminate\Support\Arr::except(request()->query(), ['agenda_modo', 'agenda_data']);
    $linkAgenda = fn (array $extra) => route('inicio', [...$parametrosDaPagina, 'agenda_modo' => $agenda['modo'], 'agenda_data' => $agenda['data']->format('Y-m-d'), ...$extra]);
    $linkDataAgenda = fn (\Illuminate\Support\Carbon $data) => $linkAgenda(['agenda_data' => $data->format('Y-m-d')]);
@endphp

<section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-agenda">
    <div class="mb-4 flex items-center">
        <h2 id="titulo-agenda" class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Agenda</h2>
        <a href="{{ route('agenda.index') }}" class="text-base text-acento-forte hover:underline">Ver agenda</a>
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        <nav class="flex gap-2" aria-label="Período da agenda">
            @foreach (\App\Http\Controllers\InicioController::MODOS_AGENDA as $chave => $rotulo)
                <a href="{{ $linkAgenda(['agenda_modo' => $chave]) }}" @class(['rounded-pill px-3 py-1', 'bg-acento-suave font-medium text-acento-forte' => $agenda['modo'] === $chave, 'bg-superficie hover:bg-acento-suave' => $agenda['modo'] !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ $linkDataAgenda($periodo['anterior']) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Anterior">‹</a>
            <a href="{{ $linkDataAgenda(today()) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave">Hoje</a>
            <a href="{{ $linkDataAgenda($periodo['proxima']) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Próximo">›</a>
        </div>
    </div>

    <p class="mb-4 text-base font-semibold text-titulo first-letter:uppercase">{{ $periodo['titulo'] }}</p>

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
