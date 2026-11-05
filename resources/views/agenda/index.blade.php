@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $modos = ['lista' => 'Lista', 'dia' => 'Dia', 'semana' => 'Semana', 'mes' => 'Mês', 'ano' => 'Ano'];
    $base = array_filter(['modo' => $modo, 'tipos' => $filtros['tipos'] ?? null, 'status' => $filtros['status'] ?? null, 'pessoas' => $filtros['pessoas'] ?? null, 'pessoas_aplicado' => $filtros['pessoas_aplicado'] ?? null, 'q' => $filtros['q'] ?? null, 'etiqueta' => $filtros['etiqueta'] ?? null, 'criado_por' => $filtros['criado_por'] ?? null]);
    $link = fn (array $extra) => route('agenda.index', [...$base, ...$extra]);
    // No período escolhido, anterior e próximo deslocam o intervalo inteiro.
    $duracao = (int) $de->diffInDays($ate);
    $navegar = fn (\Illuminate\Support\Carbon $inicio) => $modo === 'lista'
        ? $link(['de' => $inicio->format('Y-m-d'), 'ate' => $inicio->copy()->addDays($duracao)->format('Y-m-d')])
        : $link(['data' => $inicio->format('Y-m-d')]);
    $diasDaSemana = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];
@endphp

<x-layouts.app titulo="Agenda" sem-titulo>
    {{-- Filtros: tipo, atribuição (pessoa ou equipe) e busca (especificação 8.1). --}}
    <form method="GET" action="{{ route('agenda.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }">
        <input type="hidden" name="modo" value="{{ $modo }}">
        <input type="hidden" name="pessoas_aplicado" value="1">
        @if ($modo === 'lista')
            {{-- Lista: período rápido ou, em "Definir período", início e fim escolhidos pelo usuário (até um ano). --}}
            <div>
                <label for="periodo_rapido" class="mb-1 block text-base font-medium">Período</label>
                <select id="periodo_rapido" name="periodo_rapido" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="" @selected(blank($filtros['periodo_rapido'] ?? null))>Ano vigente ({{ now()->year }})</option>
                    <optgroup label="Próximos">
                        @foreach (['hoje', 'amanha', 'esta_semana', 'este_mes', 'proximos_3_dias', 'proxima_semana', 'proximo_mes'] as $chave)
                            <option value="{{ $chave }}" @selected(($filtros['periodo_rapido'] ?? '') === $chave)>{{ \App\Services\Agenda::PERIODOS_RAPIDOS[$chave] }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Anteriores">
                        @foreach (['ontem', 'ultimos_7_dias', 'ultimos_30_dias'] as $chave)
                            <option value="{{ $chave }}" @selected(($filtros['periodo_rapido'] ?? '') === $chave)>{{ \App\Services\Agenda::PERIODOS_RAPIDOS[$chave] }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Outro">
                        <option value="definir" @selected(($filtros['periodo_rapido'] ?? '') === 'definir')>Definir período</option>
                    </optgroup>
                </select>
            </div>
            <div>
                <label for="periodo-de" class="mb-1 block text-base font-medium">De</label>
                <input id="periodo-de" name="de" type="date" value="{{ $de->format('Y-m-d') }}" @change="$root.submit()" class="{{ $seletor }}">
            </div>
            <div>
                <label for="periodo-ate" class="mb-1 block text-base font-medium">Até</label>
                <input id="periodo-ate" name="ate" type="date" value="{{ $ate->format('Y-m-d') }}" @change="$root.submit()" class="{{ $seletor }}">
            </div>
            @error('ate') <p class="w-full text-base text-red-700">{{ $message }}</p> @enderror
        @else
            <input type="hidden" name="data" value="{{ $data->format('Y-m-d') }}">
        @endif

        {{-- Filtrar por tipo e por status: listas de seleção com marcação múltipla. --}}
        <div>
            <span class="mb-1 block text-base font-medium">Filtrar por</span>
            <details class="relative">
                <summary class="{{ $seletor }} cursor-pointer list-none">Tipo: {{ count($tipos) === count(\App\Services\Agenda::TIPOS) ? 'todos' : count($tipos).' selecionado(s)' }}</summary>
                <div class="absolute z-10 mt-2 w-56 space-y-2 rounded-card bg-superficie p-3 text-base shadow-suave">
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
            <span class="mb-1 block text-base font-medium">Status</span>
            <details class="relative">
                <summary class="{{ $seletor }} cursor-pointer list-none">Status: {{ count($status) === count(\App\Services\Agenda::STATUS) ? 'todos' : count($status).' selecionado(s)' }}</summary>
                <div class="absolute z-10 mt-2 w-56 space-y-2 rounded-card bg-superficie p-3 text-base shadow-suave">
                    @foreach (\App\Services\Agenda::STATUS as $chave => $rotulo)
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="status[]" value="{{ $chave }}" @checked(in_array($chave, $status, true)) @change="$root.submit()" class="accent-acento-forte">
                            {{ $rotulo }}
                        </label>
                    @endforeach
                </div>
            </details>
        </div>

        {{-- De quem: marcar várias equipes e pessoas. Só envia com o botão Aplicar. --}}
        <div>
            <span class="mb-1 block text-base font-medium">De quem</span>
            <details class="relative">
                <summary class="{{ $seletor }} cursor-pointer list-none">De quem: {{ $pessoasTodas ? 'todos' : (count($pessoasMarcadas) === 0 ? 'ninguém' : count($pessoasMarcadas).' selecionado(s)') }}</summary>
                <div class="absolute z-10 mt-2 max-h-96 w-64 overflow-y-auto space-y-1 rounded-card bg-superficie p-3 text-base shadow-suave ring-1 ring-borda">
                    <label class="flex items-center gap-3 rounded-pill px-3 py-2 font-medium text-titulo hover:bg-areia-clara">
                        <input
                            type="checkbox"
                            @checked($pessoasTodas)
                            @change="$el.closest('details').querySelectorAll('input[data-item]').forEach(item => item.checked = $el.checked)"
                            class="accent-acento-forte"
                        >
                        {{ $pessoasTodas ? 'Desmarcar todos' : 'Marcar todos' }}
                    </label>

                    <hr class="my-1 border-borda">

                    @foreach ($equipes as $equipe)
                        <label class="flex items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                            <input type="checkbox" name="pessoas[]" value="equipe-{{ $equipe->id }}" data-item @checked(in_array('equipe-'.$equipe->id, $pessoasMarcadas, true)) class="accent-acento-forte">
                            <span class="text-texto-secundario">Equipe:</span> {{ $equipe->nome }}
                        </label>
                    @endforeach

                    @if ($equipes->isNotEmpty())
                        <hr class="my-1 border-borda">
                    @endif

                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                            <input type="checkbox" name="pessoas[]" value="{{ $usuario->id }}" data-item @checked(in_array((string) $usuario->id, $pessoasMarcadas, true)) class="accent-acento-forte">
                            {{ $usuario->name }}
                        </label>
                    @endforeach

                    <hr class="my-1 border-borda">
                    <button type="submit" class="block w-full rounded-pill bg-gray-200 px-4 py-2 text-left font-medium text-titulo hover:bg-gray-300">Aplicar</button>
                </div>
            </details>
        </div>

        <div>
            <label for="criado_por" class="mb-1 block text-base font-medium">Criado por</label>
            <select id="criado_por" name="criado_por" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todos</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['criado_por'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="min-w-48 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <x-busca-sugestoes modulo="agenda" :valor="$filtros['q'] ?? ''" id="q" name="q" placeholder="Título, descrição ou local" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto" />
        </div>
        <noscript><button data-personalizavel="agenda.lista.botao_filtrar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="filtrar" pequeno class="inline align-[-0.15em]" /> Filtrar</button></noscript>

        {{-- Etiqueta: só o ícone, último item do bloco de filtros. --}}
        <x-filtro-etiqueta :etiquetas="$etiquetas" :atuais="$filtros['etiquetas'] ?? []" icone />
    </form>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2">
            {{-- Anterior, Hoje e Próximo num só grupo com uma borda. --}}
            <div class="inline-flex items-center overflow-hidden rounded-pill bg-superficie text-base ring-1 ring-inset ring-acento-forte">
                <a href="{{ $navegar($anterior) }}" class="px-3 py-2 hover:bg-acento-suave" aria-label="Anterior">‹</a>
                <a href="{{ $navegar(today()) }}" class="px-3 py-2 hover:bg-acento-suave">Hoje</a>
                <a href="{{ $navegar($proxima) }}" class="px-3 py-2 hover:bg-acento-suave" aria-label="Próximo">›</a>
            </div>
            <h2 class="ml-2 font-semibold text-titulo first-letter:uppercase">{{ $titulo }}</h2>
        </div>

        <div class="basis-full"></div>
        <nav class="flex flex-wrap gap-2" aria-label="Exibição">
            @foreach ($modos as $chave => $rotulo)
                <a href="{{ route('agenda.index', [...$base, 'modo' => $chave, 'data' => $data->format('Y-m-d')]) }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento font-medium text-titulo' => $modo === $chave, 'bg-superficie ring-1 ring-inset ring-acento-forte hover:bg-acento-suave' => $modo !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2">
            {{-- Exportação da lista atual, ao lado do endereço do Google Agenda. São links. --}}
            <x-exportar />

            {{-- Google Agenda (.ics), com endereço secreto por usuário (D57). Só em produção. --}}
            @if (config('app.agenda_assinatura'))
                @if (session('endereco_assinatura'))
                    <button type="button" x-data="{ copiado: false }"
                        @click="navigator.clipboard.writeText(@js(session('endereco_assinatura'))); copiado = true; setTimeout(() => copiado = false, 2000)"
                        title="Copiar endereço .ics do Google Agenda" aria-label="Copiar endereço .ics"
                        class="relative flex size-9 items-center justify-center rounded-pill bg-areia-clara text-acento-forte hover:bg-acento-suave">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>
                        <span x-cloak x-show="copiado" class="absolute -bottom-6 whitespace-nowrap text-base text-texto-secundario">Copiado</span>
                    </button>
                @else
                    <form method="POST" action="{{ route('agenda.assinatura.gerar') }}">
                        @csrf
                        <button type="submit" title="Gerar endereço .ics do Google Agenda" aria-label="Gerar endereço .ics"
                            class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-acento-forte hover:bg-acento-suave">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>
                        </button>
                    </form>
                @endif

                @if (auth()->user()->agenda_chave_hash)
                    <form method="POST" action="{{ route('agenda.assinatura.revogar') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" title="Desligar endereço .ics (o Google Agenda para de receber)" aria-label="Desligar endereço .ics"
                            class="flex size-9 items-center justify-center rounded-pill text-red-700 hover:bg-red-50">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </form>
                @endif
            @endif

            @can('agenda.criar')
                <a data-lightbox data-personalizavel="agenda.botao_novo" href="{{ route('eventos.create', ['data' => $data->format('Y-m-d')]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Novo evento</a>
            @endcan
        </div>
    </div>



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
                    <a href="{{ $link(['modo' => 'mes', 'data' => $primeiro->format('Y-m-d')]) }}" class="mb-2 flex items-center justify-between text-base font-semibold text-titulo hover:underline">
                        <span class="first-letter:uppercase">{{ $primeiro->translatedFormat('F') }}</span>
                        <span class="text-base font-normal text-texto-secundario">{{ $doMes }}</span>
                    </a>
                    <div class="grid grid-cols-7 gap-1 text-center text-base">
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
                <p class="px-2 text-base font-medium text-texto-secundario">{{ $dia }}</p>
            @endforeach
            @for ($dia = $de->copy(); $dia->lte($ate); $dia->addDay())
                @php $doDia = $porDia->get($dia->format('Y-m-d'), collect()); @endphp
                <section @class(['min-h-28 rounded-card p-2', 'bg-superficie shadow-suave' => $dia->month === $data->month, 'bg-areia-clara opacity-70' => $dia->month !== $data->month, 'ring-2 ring-acento-texto' => $dia->isToday()])>
                    <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}" class="mb-1 block text-base font-semibold text-titulo hover:underline">{{ $dia->day }}</a>
                    <div class="space-y-1">
                        @foreach ($doDia->take(4) as $item)
                            @include('agenda.partes.item', ['compacto' => true])
                        @endforeach
                        @if ($doDia->count() > 4)
                            <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}" class="block px-2 text-base text-acento-forte hover:underline">+ {{ $doDia->count() - 4 }}</a>
                        @endif
                    </div>
                </section>
            @endfor
        </div>
    @elseif ($modo === 'semana')
        {{-- Semana: sete colunas lado a lado, separadas por linhas verticais. Dia inteiro no topo e uma linha a cada 30 minutos. --}}
        @php
            $dias = collect();
            for ($dia = $de->copy(); $dia->lte($ate); $dia->addDay()) {
                $dias->push($dia->copy());
            }
            $porDiaHora = $dias->mapWithKeys(fn ($dia) => [$dia->format('Y-m-d') => ($porDia->get($dia->format('Y-m-d'), collect()))
                ->reject(fn (array $item): bool => $item['dia_inteiro'])
                ->groupBy(fn (array $item): string => $item['inicio']->format('H').':'.($item['inicio']->minute >= 30 ? '30' : '00'))]);
            $inteirosPorDia = $dias->mapWithKeys(fn ($dia) => [$dia->format('Y-m-d') => ($porDia->get($dia->format('Y-m-d'), collect()))->filter(fn (array $item): bool => $item['dia_inteiro'])]);
            $criarEm = fn ($dia, ?string $horario) => route('eventos.create', ['data' => $horario ? $dia->format('Y-m-d').' '.$horario : $dia->format('Y-m-d')]);
        @endphp

        <div class="hidden overflow-x-auto rounded-card bg-superficie shadow-suave md:block">
            <div class="grid min-w-[56rem]" style="grid-template-columns: 3.5rem repeat({{ $dias->count() }}, minmax(0, 1fr));">
                {{-- Cabeçalho com o dia: abre a visualização do dia --}}
                <div class="border-b border-borda bg-areia-clara"></div>
                @foreach ($dias as $dia)
                    <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}"
                       @class(['border-b border-l border-borda bg-areia-clara px-2 py-2 text-center text-base font-semibold hover:underline', 'text-acento-forte' => $dia->isToday(), 'text-titulo' => ! $dia->isToday()])>
                        {{ $diasDaSemana[$dia->dayOfWeekIso - 1] }} {{ $dia->format('d/m') }}
                    </a>
                @endforeach

                {{-- Dia inteiro --}}
                <div class="border-b border-borda px-2 py-2 text-base text-texto-secundario">Dia</div>
                @foreach ($dias as $dia)
                    <div class="space-y-1 border-b border-l border-borda px-2 py-2 hover:bg-areia-clara" data-agenda-slot="{{ $criarEm($dia, null) }}" title="Criar evento de dia inteiro">
                        @foreach ($inteirosPorDia->get($dia->format('Y-m-d'), collect()) as $item)
                            @include('agenda.partes.item', ['compacto' => true])
                        @endforeach
                    </div>
                @endforeach

                {{-- Grade de 30 em 30 minutos --}}
                @for ($minutos = 0; $minutos < 24 * 60; $minutos += 30)
                    @php $chave = sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60); @endphp
                    <div class="border-t border-borda px-2 py-1 font-mono text-base text-texto-secundario">{{ $chave }}</div>
                    @foreach ($dias as $dia)
                        <div class="min-h-8 space-y-1 border-l border-t border-borda px-1 py-1 hover:bg-areia-clara" data-agenda-slot="{{ $criarEm($dia, $chave) }}" title="Criar evento às {{ $chave }}">
                            @foreach ($porDiaHora->get($dia->format('Y-m-d'), collect())->get($chave, collect()) as $item)
                                @include('agenda.partes.item', ['compacto' => true])
                            @endforeach
                        </div>
                    @endforeach
                @endfor
            </div>
        </div>
        {{-- Celular: a semana vira uma lista dia a dia, sem rolagem lateral. --}}
        <div class="space-y-4 md:hidden">
            @foreach ($dias as $dia)
                <section class="rounded-card bg-superficie p-3 shadow-suave">
                    <a href="{{ $link(['modo' => 'dia', 'data' => $dia->format('Y-m-d')]) }}" @class(['mb-2 block text-base font-semibold hover:underline', 'text-acento-forte' => $dia->isToday(), 'text-titulo' => ! $dia->isToday()])>{{ $diasDaSemana[$dia->dayOfWeekIso - 1] }} {{ $dia->format('d/m') }}</a>
                    <div class="space-y-1">
                        @forelse ($porDia->get($dia->format('Y-m-d'), collect())->sortBy(fn (array $item): int => $item['inicio']->timestamp) as $item)
                            @include('agenda.partes.item')
                        @empty
                            <p class="text-base text-texto-secundario">Sem compromissos.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @else
        @if ($modo === 'dia')
            @include('agenda.partes.grade-dia', ['dia' => $de, 'itens' => collect($porDia)->flatten(1)])
        @else
        {{-- Lista tabelada, ordenada pela data de cada item (do mais antigo para o mais recente). --}}
        <div data-personalizavel="agenda.tabela" class="overflow-x-auto rounded-card bg-superficie shadow-suave">
            <table class="lista-cartoes w-full min-w-[48rem] text-left text-base">
                <thead class="bg-areia-clara text-texto-secundario">
                    <tr class="border-b border-borda">
                        <x-coluna-ordenavel campo="data" rotulo="Data" />
                        <x-coluna-ordenavel campo="hora" rotulo="Hora" />
                        <x-coluna-ordenavel campo="tipo" rotulo="Tipo" />
                        <x-coluna-ordenavel campo="titulo" rotulo="Título" />
                        <x-coluna-ordenavel campo="detalhe" rotulo="Detalhe" />
                        <x-coluna-ordenavel campo="situacao" rotulo="Situação" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-borda">
                    @forelse ($itens as $item)
                        <tr @class(["cursor-pointer hover:bg-areia-clara", "line-through text-texto-secundario" => ($item["status"] ?? "aberto") !== "aberto" || ($item["cancelado"] ?? false)]) data-href="{{ $item["url"] }}" onclick="if (! event.target.closest('a')) { this.querySelector('a').click(); }">
                            <td class="px-4 py-2 tabular-nums">{{ $item['inicio']->format('d/m/Y') }}</td>
                            <td class="px-4 py-2 tabular-nums">{{ $item['dia_inteiro'] ? 'Dia inteiro' : $item['inicio']->format('H:i') }}</td>
                            <td class="px-4 py-2">{{ \App\Services\Agenda::TIPOS[$item['tipo']] ?? $item['tipo'] }}</td>
                            <td class="px-4 py-2">
                                <a href="{{ $item['url'] }}" style="color: {{ \App\Support\CoresAgenda::corDoTextoDoItem($item) ?? '#595956' }}" class="font-medium hover:underline @if (($item['status'] ?? 'aberto') !== 'aberto' || ($item['cancelado'] ?? false)) line-through @endif">{{ $item['titulo'] }}</a>
                            </td>
                            <td class="px-4 py-2 text-texto-secundario">{{ $item['detalhe'] ?? '—' }}</td>
                            <td class="px-4 py-2">
                                {{ $item['situacao'] ?? '—' }}
                                @if ($item['alerta'])
                                    <span class="ml-1 rounded-pill bg-amber-100 px-2 text-base text-amber-900">{{ $item['alerta'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">Nada na agenda neste período.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endif
    @endif
</x-layouts.app>
