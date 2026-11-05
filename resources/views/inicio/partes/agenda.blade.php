{{-- Agenda do usuário logado, agrupada por dia, com período próprio (dia, semana ou mês; padrão: mês). Independe do gráfico.
     Cada tipo tem uma cor de fundo (legenda) e um ícone. Horário só para evento e audiência. Clicar abre em lightbox. --}}
@php
    $itens = $agenda['itens'];
    $limite = 100;
    $porDia = $itens->take($limite)->groupBy(fn (array $item): string => $item['inicio']->format('Y-m-d'));
    $periodo = $agenda['periodo'];
    $parametrosDaPagina = \Illuminate\Support\Arr::except(request()->query(), ['agenda_modo', 'agenda_data']);
    $linkAgenda = fn (array $extra) => route('inicio', [...$parametrosDaPagina, 'agenda_modo' => $agenda['modo'], 'agenda_data' => $agenda['data']->format('Y-m-d'), ...$extra]);
    $linkDataAgenda = fn (\Illuminate\Support\Carbon $data) => $linkAgenda(['agenda_data' => $data->format('Y-m-d')]);
    $cores = \App\Http\Controllers\InicioController::CORES_TIPOS_AGENDA;
    $icones = ['evento' => 'calendario', 'audiencia' => 'juridico', 'prazo' => 'prazos', 'tarefa' => 'tarefa'];
    $mostraHorario = fn (string $tipo): bool => in_array($tipo, ['evento', 'audiencia'], true);
@endphp

<section data-personalizavel="inicio.agenda" class="rounded-card bg-areia p-6 shadow-suave" aria-label="Agenda">
    {{-- Título do período no lugar do nome do bloco, centralizado na linha. --}}
    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="text-left text-base font-semibold text-titulo first-letter:uppercase">{{ $periodo['titulo'] }}</p>
        <a href="{{ route('agenda.index') }}" class="shrink-0 text-base text-acento-forte hover:underline">Ver agenda</a>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-center gap-2 text-base">
        <nav class="flex gap-2" aria-label="Período da agenda">
            {{-- "Próximos 7 dias" é o padrão da agenda, não um filtro: não aparece entre as opções. --}}
            @foreach (\App\Http\Controllers\InicioController::MODOS_AGENDA as $chave => $rotulo)
                @continue($chave === 'proximos')
                <a href="{{ $linkAgenda(['agenda_modo' => $chave]) }}" data-personalizavel="inicio.agenda.botao_modo" @if ($agenda['modo'] === $chave) aria-current="true" @endif @class(['rounded-pill px-3 py-1', 'bg-acento font-medium text-titulo' => $agenda['modo'] === $chave, 'bg-superficie hover:bg-acento-suave' => $agenda['modo'] !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ $linkDataAgenda($periodo['anterior']) }}" class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave" aria-label="Anterior">‹</a>
            <a href="{{ $linkDataAgenda(today()) }}" class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave">Hoje</a>
            <a href="{{ $linkDataAgenda($periodo['proxima']) }}" class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave" aria-label="Próximo">›</a>
        </div>
    </div>

    {{-- Legenda em uma linha só. Tamanho: padrão menos 2px (referência 1rem, que segue o padrão do site). --}}
    <ul class="mb-5 flex flex-nowrap items-center justify-center gap-4 whitespace-nowrap text-[calc(1rem_-_2px)] text-texto-secundario" aria-label="Legenda por tipo">
        @foreach (\App\Services\Agenda::TIPOS as $tipo => $rotulo)
            <li class="flex items-center gap-2"><span class="inline-block size-4 rounded-[4px]" style="background-color: {{ $cores[$tipo] }}" aria-hidden="true"></span>{{ $rotulo }}</li>
        @endforeach
    </ul>

    <div class="divide-y divide-acento">
    @forelse ($porDia as $data => $doDia)
            <div class="py-4 first:pt-0 last:pb-0">
                <p class="mb-2 flex items-baseline gap-3 text-base">
                    <span class="font-medium text-titulo first-letter:uppercase">{{ \Illuminate\Support\Carbon::parse($data)->translatedFormat('l') }}</span>
                    <span class="text-texto-secundario">{{ \Illuminate\Support\Carbon::parse($data)->format('d/m') }}</span>
                    @if (\Illuminate\Support\Carbon::parse($data)->isToday())
                        <span class="rounded-pill bg-acento-suave px-2 text-acento-forte">Hoje</span>
                    @endif
                </p>

                <ul class="space-y-1 text-base">
                    @foreach ($doDia as $item)
                        <li class="flex items-center gap-3 rounded-[9px] px-3 py-2" style="background-color: {{ $cores[$item['tipo']] }}">
                            @if ($mostraHorario($item['tipo']))
                                <span class="w-16 shrink-0 tabular-nums text-titulo">{{ $item['dia_inteiro'] ? 'Dia' : $item['inicio']->format('H:i') }}</span>
                            @endif
                            <x-icone :nome="$icones[$item['tipo']]" pequeno class="shrink-0 text-titulo" />
                            <a href="{{ $item['url'] }}" data-lightbox class="min-w-0 flex-1 truncate text-titulo hover:underline">{{ $item['titulo'] }}</a>
                            <span class="shrink-0 text-titulo">{{ $item['situacao'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
    @empty
        <p class="px-3 py-2 text-base text-texto-suave">Nenhum evento neste período.</p>
    @endforelse
    </div>

    @if ($itens->count() > $limite)
        <p class="mt-4 text-base text-texto-secundario">Mostrando {{ $limite }} de {{ $itens->count() }} itens.</p>
    @endif
</section>
