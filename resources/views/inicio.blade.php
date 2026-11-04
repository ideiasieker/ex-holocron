<x-layouts.app titulo="Área de Trabalho">
    {{-- Três colunas: tarefas (metade da largura), andamento processual e agenda e dados. --}}
    <div class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
        {{-- Tarefas: filtros por responsável e situação (vazio = todos). Cada tarefa tem 3 colunas: ações, dados e ícones. --}}
        {{-- DEPURAÇÃO: borda vermelha para ver o corte do bloco. Remover depois. --}}
        <section class="rounded-card border-4 border-red-600 bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">TAREFAS</h2>
                <a href="{{ route('tarefas.index') }}" class="text-base text-acento-forte hover:underline"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver todas</a>
            </div>

            {{-- Bloco de filtros. --}}
            <form method="GET" action="{{ route('inicio') }}" class="flex flex-wrap items-center gap-3 rounded-card border border-gray-300 bg-superficie p-3 text-base">
                <input type="hidden" name="filtrado" value="1">
                <span class="font-medium text-titulo">Filtrar por:</span>

                @include('inicio.partes.filtro', [
                    'rotulo' => 'Responsável',
                    'nome' => 'responsavel',
                    'opcoes' => $responsaveisFiltro,
                    'marcados' => $filtrosTarefas['responsaveis'],
                ])

                @include('inicio.partes.filtro', [
                    'rotulo' => 'Status',
                    'nome' => 'situacao',
                    'opcoes' => $situacoesFiltro,
                    'marcados' => $filtrosTarefas['situacoes'],
                ])
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill bg-areia-clara px-4 py-2 whitespace-nowrap text-titulo">
                        Data
                    </summary>
                    <div class="absolute left-0 z-10 mt-2 min-w-max space-y-1 whitespace-nowrap rounded-card bg-superficie p-3 shadow-suave ring-1 ring-borda">
                        @foreach ($periodosFiltro as $valor => $texto)
                            <label class="flex items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                                <input type="radio" name="periodo_modo" value="{{ $valor }}" @checked($filtrosTarefas['periodo']['modo'] === $valor) class="accent-acento-forte">
                                {{ $texto }}
                            </label>
                        @endforeach

                        <div class="grid grid-cols-2 gap-2 px-3 pt-2 text-texto-secundario">
                            <label>De
                                <input type="date" name="de" value="{{ $filtrosTarefas['periodo']['de'] }}" class="mt-1 block w-full rounded-pill bg-areia-clara px-3 py-2 text-titulo outline-none">
                            </label>
                            <label>Até
                                <input type="date" name="ate" value="{{ $filtrosTarefas['periodo']['ate'] }}" class="mt-1 block w-full rounded-pill bg-areia-clara px-3 py-2 text-titulo outline-none">
                            </label>
                        </div>
                    </div>
                </details>

                <span class="mx-1 h-8 w-px bg-borda" aria-hidden="true"></span>
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 font-medium text-titulo hover:bg-acento-texto">Aplicar</button>
            </form>

            <p class="mb-4 mt-3 text-base text-texto-secundario">
                Mostrando <span class="text-[1.25rem] font-bold text-titulo">{{ $tarefas->count() }}</span> de <span class="text-[1.25rem] font-bold text-titulo">{{ $totalTarefas }}</span> tarefas.
                Você tem <span class="text-[1.25rem] font-bold text-red-700">{{ $tarefasAtrasadas }}</span> tarefas atrasadas.
            </p>

            <ul class="space-y-1 text-base">
                @forelse ($tarefas as $tarefa)
                    @php
                        $processo = $tarefa->processo;
                        $cliente = $processo?->contatos->firstWhere('pivot.principal', true) ?? $processo?->contatos->first();
                    @endphp
                    <li class="group grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-3 rounded-card px-3 py-3 {{ $tarefa->classeDeFundo() }}">
                        {{-- Coluna 1: dia da semana, data por extenso e prioridade (ícone e texto, 4px menor). --}}
                        <div class="flex w-36 shrink-0 flex-col items-start gap-1 text-left">
                            <span class="text-[1.125rem] font-medium {{ $tarefa->classeDoTitulo() }}">{{ ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'][$tarefa->data?->dayOfWeek ?? 0] }}</span>
                            <span class="text-[1.125rem] font-medium {{ $tarefa->classeDoTitulo() }}">{{ $tarefa->data?->format('d/m/Y') }}</span>
                            <span class="inline-flex items-center gap-1.5 text-[0.75rem] text-texto-secundario" title="Prioridade {{ $tarefa->prioridade->rotulo() }}">
                                <span class="inline-flex size-4 items-center justify-center rounded-full text-[0.625rem] font-bold leading-none {{ $tarefa->prioridade->classesDoIcone() }}" aria-hidden="true">!</span>
                                Prioridade {{ $tarefa->prioridade->rotulo() }}
                            </span>
                        </div>

                        {{-- Coluna 2: título; pasta e processo; responsável e etiquetas. --}}
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-3">
                                <a href="{{ route('tarefas.show', $tarefa) }}" class="min-w-0 flex-1 truncate text-[1.125rem] font-medium {{ $tarefa->classeDoTitulo() }} hover:underline">{{ $tarefa->descricao }}</a>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-3 text-base">
                                @if ($processo?->codigo_pasta)
                                    <a data-lightbox href="{{ route('arquivos.index', $cliente ? ['contato' => $cliente->codigo_publico] : ['processo' => $processo->codigo_publico]) }}" class="font-medium text-acento-forte hover:underline">{{ $processo->codigo_pasta }}</a>
                                @endif
                                @if ($processo)
                                    <a href="{{ route('processos.show', $processo) }}" class="min-w-0 truncate text-texto hover:underline">{{ $processo->tipo_acao ?: ($processo->numeroCnjFormatado() ?? 'Processo sem nome') }}</a>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap items-center gap-2 text-[0.75rem]">
                                <span class="rounded-pill bg-gray-200 px-3 py-0.5 text-titulo">{{ $tarefa->responsaveis->pluck('name')->implode(', ') ?: 'Sem responsável' }}</span>
                                <span class="text-[0.75rem]"><x-etiquetas-chips :etiquetas="$tarefa->etiquetas" /></span>
                            </div>
                        </div>

                        {{-- Coluna 3: check de feito e ícone de concluído. --}}
                        @include('tarefas.partes.acoes', [
                            'tarefa' => $tarefa,
                            'voltar' => request()->getRequestUri(),
                        ])
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nenhuma tarefa com esses filtros.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Agenda dos próximos 7 dias</h2>
                <a href="{{ route('agenda.index') }}" class="text-base text-acento-forte hover:underline">Agenda</a>
            </div>
            <ul class="space-y-1 text-base">
                @forelse ($agenda as $item)
                    <li class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="w-20 shrink-0 text-texto-secundario">{{ $item['inicio']->isToday() ? 'Hoje' : $item['inicio']->format('d/m') }}{{ $item['dia_inteiro'] ? '' : ' '.$item['inicio']->format('H:i') }}</span>
                        <a href="{{ $item['url'] }}" class="flex-1 truncate hover:underline">{{ $item['titulo'] }}</a>
                        @if ($item['alerta'])
                            <span class="rounded-pill bg-amber-100 px-2 text-base text-amber-900">{{ $item['alerta'] }}</span>
                        @endif
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nada nos próximos 7 dias.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Notificações</h2>
                <a href="{{ route('notificacoes.index') }}" class="text-base text-acento-forte hover:underline">Todas</a>
            </div>
            <ul class="space-y-1 text-base">
                @forelse ($notificacoes as $notificacao)
                    <li @class(['rounded-pill px-3 py-2', 'bg-acento-suave' => $notificacao->read_at === null])>
                        <span class="font-medium">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</span>
                        <span class="text-texto-secundario">· {{ $notificacao->created_at->format('d/m H:i') }}</span>
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nenhuma notificação.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.app>
