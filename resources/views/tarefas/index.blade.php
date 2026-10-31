@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
    $grupos = ['a_concluir' => 'A concluir', 'concluidas' => 'Concluídas', 'canceladas' => 'Canceladas', 'todas' => 'Todas'];
    $colunas = [
        'pendente' => 'Pendente',
        'em_andamento' => 'Em andamento',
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
                    @class(['rounded-pill px-4 py-2 text-sm', 'bg-acento font-medium text-titulo' => $grupo === $chave, 'bg-superficie hover:bg-acento-suave' => $grupo !== $chave])
                >{{ $rotulo }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex flex-wrap gap-2">
            <a href="{{ route('tarefas.index', [...request()->except(['exibir', 'page']), 'exibir' => 'lista']) }}" @class(['rounded-pill px-4 py-2 text-sm', 'bg-acento-suave font-medium text-acento-forte' => $exibir === 'lista', 'bg-superficie hover:bg-acento-suave' => $exibir !== 'lista'])>Lista</a>
            <a href="{{ route('tarefas.index', [...request()->except(['exibir', 'page']), 'exibir' => 'kanban']) }}" @class(['rounded-pill px-4 py-2 text-sm', 'bg-acento-suave font-medium text-acento-forte' => $exibir === 'kanban', 'bg-superficie hover:bg-acento-suave' => $exibir !== 'kanban'])>Quadro</a>
            @can('tarefas.criar')
                <a href="{{ route('tarefas.create') }}" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Nova tarefa</a>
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

        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Tarefa, número do processo ou parte"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="responsavel" class="mb-1 block text-sm font-medium">Responsável</label>
            <select id="responsavel" name="responsavel" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                <option value="minhas" @selected(($filtros['responsavel'] ?? '') === 'minhas')>Minhas tarefas</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected(($filtros['responsavel'] ?? '') === (string) $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="lista" class="mb-1 block text-sm font-medium">Lista</label>
            <select id="lista" name="lista" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($listas as $lista)
                    <option value="{{ $lista->id }}" @selected((int) ($filtros['lista'] ?? 0) === $lista->id)>{{ $lista->nome }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="prioridade" class="mb-1 block text-sm font-medium">Prioridade</label>
            <select id="prioridade" name="prioridade" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($prioridades as $prioridade)
                    <option value="{{ $prioridade->value }}" @selected(($filtros['prioridade'] ?? '') === $prioridade->value)>{{ $prioridade->rotulo() }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="atrasadas" value="1" @checked($filtros['atrasadas'] ?? false) @change="$root.submit()" class="accent-acento-forte">
            Só atrasadas
        </label>

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold">Buscar</button></noscript>
    </form>

    @if ($errors->acao->any() || $errors->has('motivo'))
        <p class="mb-4 rounded-pill bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->acao->first() ?: $errors->first('motivo') }}</p>
    @endif

    @if ($exibir === 'kanban')
        {{-- Quadro por situação: arraste o cartão para outra coluna (o servidor confere quem pode). --}}
        <div x-data="quadroTarefas(@js(csrf_token()), @js(request()->getRequestUri()))">
            <p x-show="aviso" x-cloak x-text="aviso" class="mb-4 rounded-pill bg-amber-100 px-4 py-3 text-sm text-amber-900" role="alert"></p>

            <div class="grid gap-4 lg:grid-cols-4">
                @foreach ($colunas as $situacao => $rotulo)
                    @php $daColuna = $tarefas->filter(fn ($tarefa) => $tarefa->situacao->value === $situacao); @endphp
                    <section
                        class="rounded-card bg-areia-clara p-3 transition"
                        :class="sobre === '{{ $situacao }}' ? 'ring-2 ring-acento-texto' : ''"
                        @dragover.prevent="sobre = '{{ $situacao }}'"
                        @dragleave="sobre = null"
                        @drop.prevent="soltar('{{ $situacao }}')"
                    >
                        <h2 class="mb-3 px-1 text-sm font-semibold text-titulo">{{ $rotulo }} <span class="font-normal text-texto-secundario">({{ $daColuna->count() }})</span></h2>
                        <div class="min-h-16 space-y-2">
                            @forelse ($daColuna as $tarefa)
                                <div
                                    draggable="true"
                                    class="cursor-grab active:cursor-grabbing"
                                    @dragstart="comecar($event, @js([
                                        'situacao' => $tarefa->situacao->value,
                                        'acoes' => [
                                            'iniciar' => route('tarefas.iniciar', $tarefa),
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
                                <p class="px-1 text-xs text-texto-suave">Nenhuma.</p>
                            @endforelse
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
        @if ($tarefas->count() >= 200)
            <p class="mt-3 text-xs text-texto-secundario">O quadro mostra as 200 primeiras. Use os filtros para ver as demais.</p>
        @endif
    @else
        <p class="mb-3 text-sm text-texto-secundario">{{ $tarefas->total() }} {{ $tarefas->total() === 1 ? 'tarefa' : 'tarefas' }}</p>

        <section class="grid gap-2">
            @forelse ($tarefas as $tarefa)
                <div class="relative">
                    @include('tarefas.partes.cartao')
                    <span class="absolute right-4 top-4 rounded-pill bg-areia-clara px-3 py-1 text-xs">{{ $tarefa->situacao->rotulo() }}</span>
                </div>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma tarefa encontrada.</p>
            @endforelse
        </section>

        <div class="mt-6">{{ $tarefas->links() }}</div>
    @endif
</x-layouts.app>
