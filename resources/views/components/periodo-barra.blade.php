{{--
    Barra de período: Todas (opcional), Lista, Dia, Semana, Mês, Ano, navegação e,
    na Lista, início e fim. Usa os parâmetros atuais da página.
--}}
@props(['rota', 'modo', 'periodo' => null, 'comTodas' => false])

@php
    $parametros = request()->except(['modo', 'data', 'de', 'ate', 'page']);
    $link = fn (array $extra) => route($rota, [...$parametros, ...$extra]);
    $modos = $comTodas ? ['todas' => 'Todas as datas', ...\App\Support\Periodo::MODOS] : \App\Support\Periodo::MODOS;
    $navegar = function (\Illuminate\Support\Carbon $inicio) use ($link, $modo, $periodo) {
        if ($modo === 'lista') {
            return $link(['modo' => 'lista', 'de' => $inicio->format('Y-m-d'), 'ate' => $inicio->copy()->addDays((int) $periodo['de']->diffInDays($periodo['ate']))->format('Y-m-d')]);
        }

        return $link(['modo' => $modo, 'data' => $inicio->format('Y-m-d')]);
    };
@endphp

<div class="mb-4 flex flex-wrap items-center gap-3">
    <nav class="flex flex-wrap gap-2" aria-label="Período">
        @foreach ($modos as $chave => $rotulo)
            <a href="{{ $link(['modo' => $chave]) }}" @class(['rounded-pill px-3 py-1 text-base', 'bg-acento-suave font-medium text-acento-forte' => $modo === $chave, 'bg-superficie hover:bg-acento-suave' => $modo !== $chave])>{{ $rotulo }}</a>
        @endforeach
    </nav>

    @if ($periodo)
        <div class="flex items-center gap-2">
            <a href="{{ $navegar($periodo['anterior']) }}" class="rounded-pill bg-superficie px-3 py-1 text-base hover:bg-acento-suave" aria-label="Anterior">‹</a>
            <a href="{{ $navegar(today()) }}" class="rounded-pill bg-superficie px-3 py-1 text-base hover:bg-acento-suave">Hoje</a>
            <a href="{{ $navegar($periodo['proxima']) }}" class="rounded-pill bg-superficie px-3 py-1 text-base hover:bg-acento-suave" aria-label="Próximo">›</a>
            <span class="ml-1 text-base font-semibold text-titulo first-letter:uppercase">{{ $periodo['titulo'] }}</span>
        </div>

        @if ($modo === 'lista')
            <form method="GET" action="{{ route($rota) }}" class="flex flex-wrap items-center gap-2">
                @foreach (\Illuminate\Support\Arr::dot($parametros) as $nome => $valor)
                    @php $partes = explode('.', $nome); $campo = array_shift($partes).collect($partes)->map(fn ($p) => is_numeric($p) ? '[]' : "[{$p}]")->implode(''); @endphp
                    <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
                @endforeach
                <input type="hidden" name="modo" value="lista">
                <label class="text-base" for="periodo-de">De</label>
                <input id="periodo-de" name="de" type="date" value="{{ $periodo['de']->format('Y-m-d') }}" onchange="this.form.submit()" class="rounded-pill bg-superficie px-3 py-1 text-base outline-none">
                <label class="text-base" for="periodo-ate">até</label>
                <input id="periodo-ate" name="ate" type="date" value="{{ $periodo['ate']->format('Y-m-d') }}" onchange="this.form.submit()" class="rounded-pill bg-superficie px-3 py-1 text-base outline-none">
            </form>
        @endif
    @endif
</div>

@error('ate')
    <p class="mb-4 rounded-pill bg-red-50 px-4 py-2 text-base text-red-700">{{ $message }}</p>
@enderror
