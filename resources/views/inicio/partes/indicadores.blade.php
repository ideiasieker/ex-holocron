{{-- Gráfico de barras horizontais: um grupo por indicador (tarefas, eventos, prazos, audiências) e uma barra por status. --}}
@php
    $periodo = $indicadores['periodo'];
    $maximo = $indicadores['maximo'];
    $parametrosDaPagina = \Illuminate\Support\Arr::except(request()->query(), ['indicadores_modo', 'indicadores_data', 'indicadores_usuario']);
    $linkIndicadores = fn (array $extra) => route('inicio', [...$parametrosDaPagina, 'indicadores_modo' => $indicadores['modo'], 'indicadores_data' => $indicadores['data']->format('Y-m-d'), 'indicadores_usuario' => $indicadores['escolhido'], ...$extra]);
    $linkPeriodo = fn (\Illuminate\Support\Carbon $data) => $linkIndicadores(['indicadores_data' => $data->format('Y-m-d')]);
    $escopos = ['meu' => 'Meus dados', 'escritorio' => 'Escritório'];
@endphp

<section class="rounded-card bg-superficie p-6 shadow-suave" aria-label="Indicadores por status">
    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        <nav class="flex gap-2" aria-label="Escopo do gráfico">
            @foreach ($escopos as $chave => $rotulo)
                <a href="{{ $linkIndicadores(['indicadores_usuario' => $chave]) }}" @class(['rounded-pill px-3 py-1', 'bg-acento-suave font-medium text-acento-forte' => $indicadores['escolhido'] === $chave, 'bg-superficie hover:bg-acento-suave' => $indicadores['escolhido'] !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>
        <nav class="flex gap-2" aria-label="Período do gráfico">
            @foreach (\App\Http\Controllers\InicioController::MODOS_INDICADORES as $chave => $rotulo)
                <a href="{{ $linkIndicadores(['indicadores_modo' => $chave]) }}" @class(['rounded-pill px-3 py-1', 'bg-acento-suave font-medium text-acento-forte' => $indicadores['modo'] === $chave, 'bg-superficie hover:bg-acento-suave' => $indicadores['modo'] !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ $linkPeriodo($periodo['anterior']) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Anterior">‹</a>
            <a href="{{ $linkPeriodo(today()) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave">Hoje</a>
            <a href="{{ $linkPeriodo($periodo['proxima']) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Próximo">›</a>
        </div>
    </div>

    <p class="mb-4 text-base font-semibold text-titulo first-letter:uppercase">{{ $periodo['titulo'] }}</p>

    <ul class="space-y-5">
        @foreach ($indicadores['linhas'] as $linha)
            <li class="space-y-2">
                <p class="text-base font-medium text-titulo">{{ $linha['rotulo'] }}</p>
                @foreach ($linha['contagens'] as $status => $total)
                    <div class="flex items-center gap-3 text-base" title="{{ $linha['rotulo'] }} · {{ \App\Http\Controllers\InicioController::STATUS_INDICADORES[$status]['rotulo'] }}: {{ $total }}">
                        <span class="w-32 shrink-0 text-texto-secundario">{{ \App\Http\Controllers\InicioController::STATUS_INDICADORES[$status]['rotulo'] }}</span>
                        <div class="h-6 flex-1 rounded-r-md bg-areia-clara">
                            <div class="h-full rounded-r-md {{ \App\Http\Controllers\InicioController::STATUS_INDICADORES[$status]['cor'] }}" style="width: {{ (int) round($total / $maximo * 100) }}%"></div>
                        </div>
                        <span class="w-10 shrink-0 text-right font-medium text-titulo">{{ $total }}</span>
                    </div>
                @endforeach
            </li>
        @endforeach
    </ul>

    <ul class="mt-6 flex flex-wrap gap-4 text-base text-texto-secundario">
        @foreach (\App\Http\Controllers\InicioController::STATUS_INDICADORES as $status)
            <li class="flex items-center gap-2"><span class="inline-block size-4 rounded-sm {{ $status['cor'] }}" aria-hidden="true"></span>{{ $status['rotulo'] }}</li>
        @endforeach
    </ul>
</section>
