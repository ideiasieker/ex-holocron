@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $grupos = ['a_concluir' => 'A concluir', 'concluidas' => 'Concluídas', 'todas' => 'Todas'];
    $colunas = [
        'pendente' => 'Pendente',
        'feita' => 'Feita, aguardando conferência',
        'concluida' => 'Concluída',
    ];
@endphp

<x-layouts.app titulo="Tarefas">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        {{-- Grupos de situação (núcleo D-51) --}}
        <nav class="flex flex-wrap gap-2" aria-label="Situação">
            @foreach ($grupos as $chave => $rotulo)
                <a
                    href="{{ route('tarefas.index', [...request()->except(['grupo', 'page']), 'grupo' => $chave]) }}"
                    @class(['rounded-pill px-4 py-2 text-base', 'bg-acento font-medium text-titulo' => $grupo === $chave, 'bg-superficie hover:bg-acento-suave' => $grupo !== $chave])
                >{{ $rotulo }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex flex-wrap gap-2">
            <a href="{{ route('tarefas.index', [...request()->except(['exibir', 'page']), 'exibir' => 'lista']) }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento-suave font-medium text-acento-forte' => $exibir === 'lista', 'bg-superficie hover:bg-acento-suave' => $exibir !== 'lista'])>Lista</a>
            <a href="{{ route('tarefas.index', [...request()->except(['exibir', 'page']), 'exibir' => 'kanban']) }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento-suave font-medium text-acento-forte' => $exibir === 'kanban', 'bg-superficie hover:bg-acento-suave' => $exibir !== 'kanban'])>Quadro</a>
            @can('tarefas.criar')
                <a data-lightbox href="{{ route('tarefas.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Nova tarefa</a>
            @endcan
        </div>
    </div>

    {{-- Período pela data da tarefa (pedido do administrador, 31/10/2026). --}}
    <x-periodo-barra rota="tarefas.index" :modo="$modo" :periodo="$periodo" com-todas />

    {{-- Busca contínua (especificação 8.8): por texto, processo ou parte. --}}
    <form
        method="GET"
        action="{{ route('tarefas.index') }}"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
    >
        <input type="hidden" name="grupo" value="{{ $grupo }}">
        <input type="hidden" name="exibir" value="{{ $exibir }}">
        @foreach (['modo', 'data', 'de', 'ate'] as $campoPeriodo)
            @if (filled($filtros[$campoPeriodo] ?? null))
                <input type="hidden" name="{{ $campoPeriodo }}" value="{{ $filtros[$campoPeriodo] }}">
            @endif
        @endforeach

        {{-- Ordem: Status, Quem criou, Responsável e campo de busca. Os três primeiros aceitam mais de um usuário. --}}
        <x-filtro-multiplo rotulo="Status" nome="status" :opcoes="$statusOpcoes" :selecionadas="$filtros['status'] ?? []" />
        <x-filtro-multiplo rotulo="Quem criou" nome="criado_por" :opcoes="$usuarios->mapWithKeys(fn ($u) => [(string) $u->id => $u->name])->all()" :selecionadas="array_map('strval', (array) ($filtros['criado_por'] ?? []))" />
        <x-filtro-multiplo rotulo="Responsável" nome="responsavel" :opcoes="$usuarios->mapWithKeys(fn ($u) => [(string) $u->id => $u->name])->all()" :selecionadas="array_map('strval', (array) ($filtros['responsavel'] ?? []))" />

        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Tarefa, número do processo ou parte"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="prioridade" class="mb-1 block text-base font-medium">Prioridade</label>
            <select id="prioridade" name="prioridade" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($prioridades as $prioridade)
                    <option value="{{ $prioridade->value }}" @selected(($filtros['prioridade'] ?? '') === $prioridade->value)>{{ $prioridade->rotulo() }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <label class="flex items-center gap-2 pb-2 text-base">
            <input type="checkbox" name="atrasadas" value="1" @checked($filtros['atrasadas'] ?? false) @change="$root.submit()" class="accent-acento-forte">
            Só atrasadas
        </label>

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
    </form>

    @if ($errors->acao->any() || $errors->has('motivo'))
        <p class="mb-4 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->acao->first() ?: $errors->first('motivo') }}</p>
    @endif

    @if ($exibir === 'kanban')
        {{-- Quadro por situação: arraste o cartão para outra coluna (o servidor confere quem pode). --}}
        <div x-data="quadroTarefas(@js(csrf_token()), @js(request()->getRequestUri()))">
            <p x-show="aviso" x-cloak x-text="aviso" class="mb-4 rounded-pill bg-amber-100 px-4 py-3 text-base text-amber-900" role="alert"></p>

            <div class="grid gap-4 lg:grid-cols-4">
                @foreach ($colunas as $situacao => $rotulo)
                    @php $daColuna = $tarefas->filter(fn ($tarefa) => $tarefa->situacao->value === $situacao); @endphp
                    <section
                        class="rounded-card bg-superficie shadow-suave p-3 transition"
                        :class="sobre === '{{ $situacao }}' ? 'ring-2 ring-acento-texto' : ''"
                        @dragover.prevent="sobre = '{{ $situacao }}'"
                        @dragleave="sobre = null"
                        @drop.prevent="soltar('{{ $situacao }}')"
                    >
                        <h2 class="mb-3 px-1 text-base font-semibold text-titulo">{{ $rotulo }} <span class="font-normal text-texto-secundario">({{ $daColuna->count() }})</span></h2>
                        <div class="min-h-16 space-y-2">
                            @forelse ($daColuna as $tarefa)
                                <div
                                    draggable="true"
                                    class="cursor-grab active:cursor-grabbing"
                                    @dragstart="comecar($event, @js([
                                        'situacao' => $tarefa->situacao->value,
                                        'acoes' => [
                                            'feita' => route('tarefas.feita', $tarefa),
                                            'pendente' => route('tarefas.pendente', $tarefa),
                                            'concluir' => route('tarefas.concluir', $tarefa),
                                            'reabrir' => route('tarefas.reabrir', $tarefa),
                                        ],
                                    ]))"
                                    @dragend="terminar()"
                                >
                                    @include('tarefas.partes.cartao')
                                </div>
                            @empty
                                <p class="px-1 text-base text-texto-suave">Nenhuma.</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
        @if ($tarefas->count() >= 200)
            <p class="mt-3 text-base text-texto-secundario">O quadro mostra as 200 primeiras. Use os filtros para ver as demais.</p>
        @endif
    @else
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-base text-texto-secundario">{{ $tarefas->total() }} {{ $tarefas->total() === 1 ? 'tarefa' : 'tarefas' }}</p>

            <div class="flex items-center gap-2 text-base print:hidden" x-data>
                <form method="GET" action="{{ route('tarefas.index') }}" class="flex items-center gap-2">
                    @foreach (request()->except(['por_pagina', 'page']) as $nome => $valor)
                        @if (! is_array($valor))
                            <input type="hidden" name="{{ $nome }}" value="{{ $valor }}">
                        @endif
                    @endforeach
                    @foreach ((array) request()->input('status', []) as $valor)
                        <input type="hidden" name="status[]" value="{{ $valor }}">
                    @endforeach
                    <label for="por_pagina" class="text-texto-secundario">Por página</label>
                    <select id="por_pagina" name="por_pagina" @change="$el.form.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                        @foreach ([10, 25, 50, 100] as $opcao)
                            <option value="{{ $opcao }}" @selected((int) ($filtros['por_pagina'] ?? 25) === $opcao)>{{ $opcao }}</option>
                        @endforeach
                    </select>
                </form>
            <x-exportar :imprimir="false" />
                <button type="button" @click="window.print()" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-titulo hover:bg-acento-suave"><x-icone nome="imprimir" pequeno class="inline align-[-0.15em]" /> Imprimir</button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-card bg-superficie shadow-suave print:shadow-none">
            <table class="lista-cartoes w-full min-w-[56rem] text-left text-base">
                <thead class="text-base uppercase tracking-wide text-texto-secundario">
                    <tr>
                        <x-coluna-ordenavel campo="tarefa" rotulo="Tarefa" />
                        <x-coluna-ordenavel campo="status" rotulo="Status" />
                        <x-coluna-ordenavel campo="prioridade" rotulo="Prioridade" />
                        <x-coluna-ordenavel campo="data" rotulo="Data" />
                        <th scope="col" class="px-4 py-3 font-medium">Responsáveis</th>
                        <x-coluna-ordenavel campo="processo" rotulo="Processo" />
                        <x-coluna-ordenavel campo="lista" rotulo="Lista" />
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tarefas as $tarefa)
                        <tr class="{{ $tarefa->classeDeFundo() }}">
                            <td class="px-4 py-3">
                                <a data-lightbox href="{{ route('tarefas.show', $tarefa) }}" class="font-semibold {{ $tarefa->classeDoTitulo() }} hover:underline">{{ $tarefa->descricao }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $tarefa->situacao->rotulo() }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($tarefa->prioridade)
                                    <span class="inline-flex items-center gap-2" title="Prioridade {{ $tarefa->prioridade->rotulo() }}">
                                        <span class="inline-flex size-4 items-center justify-center rounded-full text-[0.625rem] font-bold leading-none {{ $tarefa->prioridade->classesDoIcone() }}" aria-hidden="true">!</span>
                                        {{ $tarefa->prioridade->rotulo() }}
                                    </span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $tarefa->data?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $tarefa->responsaveis->pluck('name')->implode(', ') ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $tarefa->processo?->numeroCnjFormatado() ?? $tarefa->processo?->objeto ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $tarefa->lista?->nome ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-texto-secundario">Nenhuma tarefa encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6 print:hidden">{{ $tarefas->links() }}</div>
    @endif
</x-layouts.app>
