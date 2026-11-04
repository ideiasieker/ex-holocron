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
            <li class="flex items-center gap-5 text-base">
                <span class="w-28 shrink-0 font-medium text-titulo">{{ $linha['rotulo'] }}</span>

                <div class="h-3 min-w-0 flex-1 overflow-hidden rounded-[4px] bg-areia-clara" role="img" aria-label="{{ $linha['rotulo'] }}: {{ $linha['total'] }} no total">
                    <div class="h-full rounded-r-[4px] bg-acento transition-[width] duration-500" style="width: {{ $linha['total'] > 0 ? max(4, (int) round($linha['total'] / $maximo * 100)) : 0 }}%"></div>
                </div>

                <span class="flex shrink-0 gap-x-5 whitespace-nowrap text-texto-secundario">
                    @foreach (\App\Http\Controllers\InicioController::STATUS_INDICADORES as $chave => $rotuloStatus)
                        <span>{{ $rotuloStatus }} <span class="font-medium text-titulo">{{ $linha['contagens'][$chave] }}</span></span>
                    @endforeach
                </span>
            </li>
        @endforeach
    </ul>
</section>
