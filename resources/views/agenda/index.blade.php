@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
    $modos = ['lista' => 'Lista', 'dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês', 'ano' => 'Ano'];
    $base = array_filter(['modo' => $modo, 'tipos' => $filtros['tipos'] ?? null, 'status' => $filtros['status'] ?? null, 'pessoa' => $filtros['pessoa'] ?? null, 'q' => $filtros['q'] ?? null, 'etiqueta' => $filtros['etiqueta'] ?? null]);
    $link = fn (array $extra) => route('agenda.index', [...$base, ...$extra]);
    // No período escolhido, anterior e próximo deslocam o intervalo inteiro.
    $duracao = (int) $de->diffInDays($ate);
    $navegar = fn (\Illuminate\Support\Carbon $inicio) => $modo === 'lista'
        ? $link(['de' => $inicio->format('Y-m-d'), 'ate' => $inicio->copy()->addDays($duracao)->format('Y-m-d')])
        : $link(['data' => $inicio->format('Y-m-d')]);
    $diasDaSemana = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
@endphp

<x-layouts.app titulo="Agenda">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <nav class="flex flex-wrap gap-2" aria-label="Exibição">
            @foreach ($modos as $chave => $rotulo)
                <a href="{{ route('agenda.index', [...$base, 'modo' => $chave, 'data' => $data->format('Y-m-d')]) }}" @class(['rounded-pill px-4 py-2 text-sm', 'bg-acento font-medium text-titulo' => $modo === $chave, 'bg-superficie hover:bg-acento-suave' => $modo !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <a href="{{ $navegar($anterior) }}" class="rounded-pill bg-superficie px-3 py-2 text-sm hover:bg-acento-suave" aria-label="Anterior">‹</a>
            <a href="{{ $navegar(today()) }}" class="rounded-pill bg-superficie px-3 py-2 text-sm hover:bg-acento-suave">Hoje</a>
            <a href="{{ $navegar($proxima) }}" class="rounded-pill bg-superficie px-3 py-2 text-sm hover:bg-acento-suave" aria-label="Próximo">›</a>
            <h2 class="ml-2 font-semibold text-titulo first-letter:uppercase">{{ $titulo }}</h2>
        </div>

        @can('agenda.criar')
            <a href="{{ route('eventos.create', ['data' => $data->format('Y-m-d')]) }}" class="ml-auto rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Novo evento</a>
        @endcan
    </div>

    {{-- Assinatura no Google Agenda: endereço secreto por usuário (D57). Só em produção. --}}
    <details class="mb-4 rounded-card bg-superficie p-4 shadow-suave" @if (session('endereco_assinatura')) open @endif>
        <summary class="cursor-pointer text-sm font-medium text-titulo">Ver os meus compromissos no Google Agenda</summary>
        @if (! config('app.agenda_assinatura'))
            <p class="mt-2 text-sm text-texto-secundario">A assinatura funciona só no ambiente de produção. Aqui, use o botão "Adicionar ao Google Agenda" de cada compromisso.</p>
        @else
            @if (session('endereco_assinatura'))
                <p class="mt-3 text-sm">Copie o endereço abaixo. Ele aparece só agora; se perder, gere outro.</p>
                <input readonly value="{{ session('endereco_assinatura') }}" onclick="this.select()" aria-label="Endereço de assinatura" class="mt-2 block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                <p class="mt-2 text-xs text-texto-secundario">No Google Agenda (computador): Outras agendas, "+", "Do URL", cole o endereço e clique em "Adicionar agenda". O Google atualiza sozinho, em algumas horas.</p>
            @endif
            <p class="mt-3 text-xs text-texto-secundario">Mostra os seus eventos, audiências, prazos e tarefas. Quem tiver o endereço vê esses compromissos: não compartilhe.{{ auth()->user()->agenda_chave_gerada_em ? ' Endereço atual gerado em '.auth()->user()->agenda_chave_gerada_em->format('d/m/Y H:i').'.' : '' }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <form method="POST" action="{{ route('agenda.assinatura.gerar') }}">@csrf<button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">{{ auth()->user()->agenda_chave_hash ? 'Gerar endereço novo (o anterior para de funcionar)' : 'Gerar endereço' }}</button></form>
                @if (auth()->user()->agenda_chave_hash)
                    <form method="POST" action="{{ route('agenda.assinatura.revogar') }}">@csrf @method('DELETE')<button type="submit" class="rounded-pill px-4 py-2 text-sm text-red-700 hover:bg-red-50">Desligar</button></form>
                @endif
            </div>
        @endif
    </details>

    {{-- Filtros: tipo, atribuição (pessoa ou equipe) e busca (especificação 8.1). --}}
    <form method="GET" action="{{ route('agenda.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }">
        <input type="hidden" name="modo" value="{{ $modo }}">
        @if ($modo === 'lista')
            {{-- Lista: início e fim escolhidos pelo usuário, até um ano. --}}
            <div>
                <label for="periodo-de" class="mb-1 block text-sm font-medium">De</label>
                <input id="periodo-de" name="de" type="date" value="{{ $de->format('Y-m-d') }}" @change="$root.submit()" class="{{ $seletor }}">
            </div>
            <div>
                <label for="periodo-ate" class="mb-1 block text-sm font-medium">Até</label>
                <input id="periodo-ate" name="ate" type="date" value="{{ $ate->format('Y-m-d') }}" @change="$root.submit()" class="{{ $seletor }}">
            </div>
            @error('ate') <p class="w-full text-sm text-red-700">{{ $message }}</p> @enderror
        @else
            <input type="hidden" name="data" value="{{ $data->format('Y-m-d') }}">
        @endif

        {{-- Filtrar por tipo e por status: listas de seleção com marcação múltipla. --}}
        <div>
            <span class="mb-1 block text-sm font-medium">Filtrar por</span>
            <details class="relative">
                <summary class="{{ $seletor }} cursor-pointer list-none">Tipo: {{ count($tipos) === count(\App\Services\Agenda::TIPOS) ? 'todos' : count($tipos).' selecionado(s)' }}</summary>
                <div class="absolute z-10 mt-2 w-56 space-y-2 rounded-card bg-superficie p-3 text-sm shadow-suave">
                    @foreach (\App\Services\Agenda::TIPOS as $chave => $rotulo)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="tipos[]" value="{{ $chave }}" @checked(in_array($chave, $tipos, true)) @change="$root.submit()" class="accent-acento-forte">
                            {{ $rotulo }}
                        </label>
                    @endforeach
                </div>
            </details>
        </div>

        <div>
            <span class="mb-1 block text-sm font-medium">Status</span>
            <details class="relative">
                <summary class="{{ $seletor }} cursor-pointer list-none">Status: {{ $status === [] ? 'todos' : count($status).' selecionado(s)' }}</summary>
                <div class="absolute z-10 mt-2 w-56 space-y-2 rounded-card bg-superficie p-3 text-sm shadow-suave">
                    @foreach (\App\Services\Agenda::STATUS as $chave => $rotulo)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="status[]" value="{{ $chave }}" @checked(in_array($chave, $status, true)) @change="$root.submit()" class="accent-acento-forte">
                            {{ $rotulo }}
                        </label>
                    @endforeach
                </div>
            </details>
        </div>

        <div>
            <label for="pessoa" class="mb-1 block text-sm font-medium">De quem</label>
            <select id="pessoa" name="pessoa" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @if ($equipes->isNotEmpty())
                    <optgroup label="Equipes">
                        @foreach ($equipes as $equipe)
                            <option value="equipe-{{ $equipe->id }}" @selected(($filtros['pessoa'] ?? '') === 'equipe-'.$equipe->id)>{{ $equipe->nome }}</option>
                        @endforeach
                    </optgroup>
                @endif
                <optgroup label="Pessoas">
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected(($filtros['pessoa'] ?? '') === (string) $usuario->id)>{{ $usuario->name }}</option>
                    @endforeach
                </optgroup>
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <div class="min-w-48 flex-1">
            <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
            <input id="q" name="q" x-ref="termo" value="{{ $filtros['q'] ?? '' }}" placeholder="Título, descrição ou local" autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto">
        </div>
        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold">Filtrar</button></noscript>
    </form>

    @if ($modo === 'ano')
        {{-- Ano: doze meses, com a quantidade de compromissos em cada dia. --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @for ($mes = 1; $mes <= 12; $mes++)
                @php
                    $primeiro = $data->copy()->setDate($data->year, $mes, 1);
                    $inicioGrade = $primeiro->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
                    $fimGrade = $primeiro->copy()->endOfMonth()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY);
                    $doMes = $itens->filter(fn ($item) => $item['inicio']->month === $mes)->count();
                @endphp
                <section class="rounded-card bg-superficie p-3 shadow-suave">
                    <a href="{{ $link(['modo' => 'mes', 'data' => $primeiro->format('Y-m-d')]) }}" class="mb-2 flex items-center justify-between text-sm font-semibold text-titulo hover:underline">
                        <span class="first-letter:uppercase">{{ $primeiro->translatedFormat('F') }}</span>
                        <span class="text-xs font-normal text-texto-secundario">{{ $doMes }}</span>
                    </a>
                    <div class="grid grid-cols-7 gap-1 text-center text-xs">
                        @foreach ($diasDaSemana as $rotuloDia)
                            <span class="text-texto-suave">{{ mb_substr($rotuloDia, 0, 1) }}</span>
                        @endforeach
                        @for ($dia = $inicioGrade->copy(); $dia->lte($fimGrade); $dia->addDay())
                            @php $quantos = $dia->month === $mes ? $porDia->get($dia->format('Y-m-d'), collect())->count() : 0; @endphp
                            @if ($dia->month !== $mes)
                                <span></span>
                            @else
                                <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}"
                                    title="{{ $quantos }} {{ $quantos === 1 ? 'compromisso' : 'compromissos' }}"
                                    @class([
                                        'rounded-pill py-0.5 hover:ring-2 hover:ring-acento-texto',
                                        'bg-acento font-semibold text-titulo' => $quantos > 0,
                                        'text-texto' => $quantos === 0,
                                        'ring-2 ring-acento-texto' => $dia->isToday(),
                                    ])>{{ $dia->day }}</a>
                            @endif
                        @endfor
                    </div>
                </section>
            @endfor
        </div>
    @elseif ($modo === 'mes')
        <div class="grid grid-cols-7 gap-2">
            @foreach ($diasDaSemana as $dia)
                <p class="px-2 text-xs font-medium text-texto-secundario">{{ $dia }}</p>
            @endforeach
            @for ($dia = $de->copy(); $dia->lte($ate); $dia->addDay())
                @php $doDia = $porDia->get($dia->format('Y-m-d'), collect()); @endphp
                <section @class(['min-h-28 rounded-card p-2', 'bg-superficie shadow-suave' => $dia->month === $data->month, 'bg-areia-clara opacity-70' => $dia->month !== $data->month, 'ring-2 ring-acento-texto' => $dia->isToday()])>
                    <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}" class="mb-1 block text-xs font-semibold text-titulo hover:underline">{{ $dia->day }}</a>
                    <div class="space-y-1">
                        @foreach ($doDia->take(4) as $item)
                            @include('agenda.partes.item', ['compacto' => true])
                        @endforeach
                        @if ($doDia->count() > 4)
                            <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}" class="block px-2 text-xs text-acento-forte hover:underline">+ {{ $doDia->count() - 4 }}</a>
                        @endif
                    </div>
                </section>
            @endfor
        </div>
    @elseif ($modo === 'semana')
        <div class="grid gap-2 lg:grid-cols-7">
            @for ($dia = $de->copy(); $dia->lte($ate); $dia->addDay())
                @php $doDia = $porDia->get($dia->format('Y-m-d'), collect()); @endphp
                <section @class(['min-h-48 rounded-card bg-superficie p-3 shadow-suave', 'ring-2 ring-acento-texto' => $dia->isToday()])>
                    <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}" class="mb-2 block text-sm font-semibold text-titulo hover:underline">{{ $diasDaSemana[$dia->dayOfWeekIso - 1] }} {{ $dia->format('d/m') }}</a>
                    <div class="space-y-1">
                        @forelse ($doDia as $item)
                            @include('agenda.partes.item', ['compacto' => true])
                        @empty
                            <p class="text-xs text-texto-suave">—</p>
                        @endforelse
                    </div>
                </section>
            @endfor
        </div>
    @else
        {{-- Dia ou lista: agrupado por dia, com os atrasados no topo da lista de hoje. --}}
        @if ($atrasados->isNotEmpty())
            <section class="mb-6 rounded-card bg-red-50 p-4">
                <h3 class="mb-2 text-sm font-semibold text-red-800">Atrasados</h3>
                <div class="space-y-1">
                    @foreach ($atrasados as $item)
                        <div class="flex items-center gap-3">
                            <span class="w-20 text-xs text-red-800">{{ $item['inicio']->format('d/m/Y') }}</span>
                            <div class="flex-1">@include('agenda.partes.item')</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="space-y-4">
            @forelse ($porDia as $diaChave => $doDia)
                @php $dia = \Illuminate\Support\Carbon::parse($diaChave); @endphp
                <div class="rounded-card bg-superficie p-4 shadow-suave">
                    <h3 @class(['mb-2 text-sm font-semibold first-letter:uppercase', 'text-acento-forte' => $dia->isToday(), 'text-titulo' => ! $dia->isToday()])>
                        {{ $dia->translatedFormat('l, d/m/Y') }}{{ $dia->isToday() ? ' · hoje' : '' }}
                    </h3>
                    <div class="space-y-1">
                        @foreach ($doDia as $item)
                            @include('agenda.partes.item')
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nada na agenda neste período.</p>
            @endforelse
        </section>
    @endif
</x-layouts.app>
