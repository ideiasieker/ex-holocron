{{-- Gráfico de barras: um grupo por indicador (tarefas, eventos, prazos, audiências) e uma barra por status. --}}
@php
    $periodo = $indicadores['periodo'];
    $maximo = $indicadores['maximo'];
    $parametrosDaPagina = \Illuminate\Support\Arr::except(request()->query(), ['indicadores_modo', 'indicadores_data', 'indicadores_usuario']);
    $linkIndicadores = fn (array $extra) => route('inicio', [...$parametrosDaPagina, 'indicadores_modo' => $indicadores['modo'], 'indicadores_data' => $indicadores['data']->format('Y-m-d'), 'indicadores_usuario' => $indicadores['escolhido'], ...$extra]);
    $linkPeriodo = fn (\Illuminate\Support\Carbon $data) => $linkIndicadores(['indicadores_data' => $data->format('Y-m-d')]);
@endphp

<section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-indicadores">
    <div class="mb-4 flex items-center">
        <h2 id="titulo-indicadores" class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Indicadores</h2>
    </div>

    <form method="GET" action="{{ route('inicio') }}" class="mb-4 flex flex-wrap items-center gap-2 text-base">
        @include('inicio.partes.parametros-ocultos', ['excecoes' => ['indicadores_modo', 'indicadores_data', 'indicadores_usuario']])
        <input type="hidden" name="indicadores_modo" value="{{ $indicadores['modo'] }}">
        <input type="hidden" name="indicadores_data" value="{{ $indicadores['data']->format('Y-m-d') }}">
        <label class="sr-only" for="indicadores-usuario">Usuário</label>
        <select id="indicadores-usuario" name="indicadores_usuario" class="rounded-pill bg-areia-clara px-4 py-2 text-titulo outline-none">
            <option value="todos" @selected($indicadores['escolhido'] === 'todos')>Todos os usuários</option>
            @foreach ($usuarios as $pessoa)
                <option value="{{ $pessoa->id }}" @selected($indicadores['escolhido'] === (string) $pessoa->id)>{{ $pessoa->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-pill bg-gray-200 px-4 py-2 font-medium text-titulo hover:bg-gray-300">Aplicar</button>
    </form>

    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        <nav class="flex gap-2" aria-label="Período do gráfico">
            @foreach (\App\Http\Controllers\InicioController::MODOS_INDICADORES as $chave => $rotulo)
                <a href="{{ $linkIndicadores(['indicadores_modo' => $chave, 'indicadores_data' => $indicadores['data']->format('Y-m-d')]) }}" @class(['rounded-pill px-3 py-1', 'bg-acento-suave font-medium text-acento-forte' => $indicadores['modo'] === $chave, 'bg-superficie hover:bg-acento-suave' => $indicadores['modo'] !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ $linkPeriodo($periodo['anterior']) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Anterior">‹</a>
            <a href="{{ $linkPeriodo(today()) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave">Hoje</a>
            <a href="{{ $linkPeriodo($periodo['proxima']) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Próximo">›</a>
        </div>
    </div>

    <p class="mb-4 text-base font-semibold text-titulo first-letter:uppercase">{{ $periodo['titulo'] }}</p>

    <figure aria-label="Indicadores por status">
        <div class="flex h-64 items-end gap-4 border-b border-borda px-2">
            @foreach ($indicadores['linhas'] as $linha)
                <div class="flex h-full flex-1 flex-col items-center gap-2">
                    <div class="flex h-full w-full items-end justify-center gap-2">
                        @foreach ($linha['contagens'] as $status => $total)
                            @php
                                $altura = (int) round($total / $maximo * 85);
                                $rotuloStatus = \App\Http\Controllers\InicioController::STATUS_INDICADORES[$status]['rotulo'];
                            @endphp
                            <div class="flex h-full w-8 flex-col justify-end" title="{{ $linha['rotulo'] }} · {{ $rotuloStatus }}: {{ $total }}">
                                <span class="text-center text-base text-titulo">{{ $total }}</span>
                                <div class="w-full rounded-t-md {{ \App\Http\Controllers\InicioController::STATUS_INDICADORES[$status]['cor'] }}" style="height: {{ $altura }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <figcaption class="text-base text-texto-secundario">{{ $linha['rotulo'] }}</figcaption>
                </div>
            @endforeach
        </div>
    </figure>

    <ul class="mt-4 flex flex-wrap gap-4 text-base text-texto-secundario">
        @foreach (\App\Http\Controllers\InicioController::STATUS_INDICADORES as $status)
            <li class="flex items-center gap-2"><span class="inline-block size-4 rounded-sm {{ $status['cor'] }}" aria-hidden="true"></span>{{ $status['rotulo'] }}</li>
        @endforeach
    </ul>
</section>
