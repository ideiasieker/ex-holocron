{{-- Gráfico de barras horizontais: um grupo por indicador (tarefas, eventos, prazos, audiências) e uma barra por status. --}}
@php
    $periodo = $indicadores['periodo'];
    $maximo = $indicadores['maximo'];
    $parametrosDaPagina = \Illuminate\Support\Arr::except(request()->query(), ['indicadores_modo', 'indicadores_data', 'indicadores_usuario']);
    $linkIndicadores = fn (array $extra) => route('inicio', [...$parametrosDaPagina, 'indicadores_modo' => $indicadores['modo'], 'indicadores_data' => $indicadores['data']->format('Y-m-d'), 'indicadores_usuario' => $indicadores['escolhido'], ...$extra]);
    $linkPeriodo = fn (\Illuminate\Support\Carbon $data) => $linkIndicadores(['indicadores_data' => $data->format('Y-m-d')]);
@endphp

{{-- Sem título. Só administrador e advogado principal têm o seletor de usuário, equipe ou escritório. --}}
<section class="rounded-card bg-acento-suave p-6 shadow-suave" aria-label="Indicadores">
    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        @if ($indicadores['opcoes'] !== [])
            <label class="sr-only" for="escopo-indicadores">Mostrar</label>
            <select id="escopo-indicadores" class="rounded-pill bg-superficie px-4 py-2 text-titulo outline-none" onchange="window.location = this.value">
                @foreach ($indicadores['opcoes'] as $valor => $rotuloOpcao)
                    <option value="{{ $linkIndicadores(['indicadores_usuario' => $valor]) }}" @selected($indicadores['escolhido'] === (string) $valor)>{{ $rotuloOpcao }}</option>
                @endforeach
            </select>
        @endif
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
            <li class="flex items-center gap-4 text-base">
                <span class="w-28 shrink-0 font-medium text-titulo">{{ $linha['rotulo'] }}</span>

                {{-- Trilha da linha; a barra empilhada ocupa a fração do total em relação ao maior indicador. --}}
                <div class="relative h-6 min-w-0 flex-1 rounded-[4px] bg-areia-clara">
                    <div class="absolute inset-y-0 left-0 flex gap-[2px]" style="width: {{ $linha['total'] > 0 ? round($linha['total'] / $maximo * 100, 2) : 0 }}%" role="img" aria-label="{{ $linha['rotulo'] }}: {{ $linha['total'] }}">
                        @foreach (\App\Http\Controllers\InicioController::STATUS_INDICADORES as $chave => $status)
                            @if ($linha['contagens'][$chave] > 0)
                                <div class="h-full rounded-[4px]" style="flex: {{ $linha['contagens'][$chave] }} 0 0; background-color: {{ $status['cor'] }}" title="{{ $status['rotulo'] }}: {{ $linha['contagens'][$chave] }}"></div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <span class="w-10 shrink-0 text-right font-medium text-titulo">{{ $linha['total'] }}</span>
            </li>
        @endforeach
    </ul>

    <ul class="mt-6 flex flex-wrap gap-5 text-base text-texto-secundario">
        @foreach (\App\Http\Controllers\InicioController::STATUS_INDICADORES as $status)
            <li class="flex items-center gap-2"><span class="inline-block size-3 rounded-[3px]" style="background-color: {{ $status['cor'] }}" aria-hidden="true"></span>{{ $status['rotulo'] }}</li>
        @endforeach
    </ul>
</section>
