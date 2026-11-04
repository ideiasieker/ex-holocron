<x-layouts.app titulo="Área de Trabalho">
    {{-- Três colunas: tarefas (metade da largura), andamento processual e agenda e dados. --}}
    <div class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
        {{-- Tarefas: filtros por responsável e situação (vazio = todos). Cada tarefa tem 3 colunas: ações, dados e ícones. --}}
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">TAREFAS</h2>
                <a href="{{ route('tarefas.index') }}" class="text-base text-acento-forte hover:underline"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver todas</a>
            </div>

            <form method="GET" action="{{ route('inicio') }}" class="mb-4 flex flex-wrap items-center gap-3 text-base">
                <input type="hidden" name="filtrado" value="1">
                <span class="font-medium text-titulo">Filtrar por:</span>

                @include('inicio.partes.filtro', [
                    'rotulo' => 'Responsável',
                    'nome' => 'responsavel',
                    'opcoes' => $responsaveisFiltro,
                    'marcados' => $filtrosTarefas['responsaveis'],
                ])

                @include('inicio.partes.filtro', [
                    'rotulo' => 'Situação',
                    'nome' => 'situacao',
                    'opcoes' => $situacoesFiltro,
                    'marcados' => $filtrosTarefas['situacoes'],
                ])
            </form>

            <ul class="space-y-2 text-base">
                @forelse ($tarefas as $tarefa)
                    @php
                        $processo = $tarefa->processo;
                        $cliente = $processo?->contatos->firstWhere('pivot.principal', true) ?? $processo?->contatos->first();
                        $usuarioAtual = auth()->user();
                        $responsavelDaTarefa = $tarefa->responsaveis->contains('id', $usuarioAtual->id);
                        $podeMarcarFeita = $tarefa->situacao === \App\Enums\SituacaoTarefa::Pendente && ($responsavelDaTarefa || $usuarioAtual->perfil === \App\Enums\Perfil::Administrador);
                        $podeConcluir = $tarefa->situacao === \App\Enums\SituacaoTarefa::Feita && $usuarioAtual->can('conferir-tarefas');
                    @endphp
                    <li class="group grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-3 rounded-card px-3 py-3 {{ $tarefa->classeDeFundo() }}">
                        {{-- Coluna 1: marcar feita (responsável ou administrador) e confirmar conclusão (advogado principal ou administrador). --}}
                        <div class="flex flex-col items-center gap-2 pt-0.5">
                            @if ($podeMarcarFeita)
                                <form method="POST" action="{{ route('tarefas.feita', $tarefa) }}">
                                    @csrf
                                    <input type="hidden" name="voltar" value="{{ request()->getRequestUri() }}">
                                    <button type="submit" title="Marcar como feita" aria-label="Marcar como feita" class="rounded-pill p-1 text-texto-secundario hover:text-acento-forte">
                                        <x-icone nome="aprovar" />
                                    </button>
                                </form>
                            @else
                                <span class="p-1 {{ $tarefa->situacao === \App\Enums\SituacaoTarefa::Pendente ? 'text-texto-suave' : 'text-acento-forte' }}" title="{{ $tarefa->situacao->rotulo() }}">
                                    <x-icone nome="aprovar" />
                                </span>
                            @endif

                            @if ($podeConcluir)
                                <form method="POST" action="{{ route('tarefas.concluir', $tarefa) }}">
                                    @csrf
                                    <button type="submit" title="Confirmar tarefa concluída" aria-label="Confirmar tarefa concluída" class="size-6 rounded-md ring-1 ring-acento hover:bg-acento-suave"></button>
                                </form>
                            @elseif ($tarefa->situacao === \App\Enums\SituacaoTarefa::Concluida)
                                <span class="flex size-6 items-center justify-center rounded-md bg-acento text-titulo" title="Concluída">
                                    <x-icone nome="aprovar" pequeno />
                                </span>
                            @endif
                        </div>

                        {{-- Coluna 2: título e data (vermelho); pasta e processo; prioridade, responsáveis e etiquetas. --}}
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-3">
                                <a href="{{ route('tarefas.show', $tarefa) }}" class="min-w-0 flex-1 truncate font-medium {{ $tarefa->classeDoTitulo() }} hover:underline">{{ $tarefa->descricao }}</a>
                                <span class="shrink-0 text-red-700">{{ $tarefa->data?->format('d/m') ?? '—' }}</span>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-3 text-base">
                                @if ($processo?->codigo_pasta)
                                    <a data-lightbox href="{{ route('arquivos.index', $cliente ? ['contato' => $cliente->codigo_publico] : ['processo' => $processo->codigo_publico]) }}" class="font-medium text-acento-forte hover:underline">{{ $processo->codigo_pasta }}</a>
                                @endif
                                @if ($processo)
                                    <a href="{{ route('processos.show', $processo) }}" class="min-w-0 truncate text-texto hover:underline">{{ $processo->tipo_acao ?: ($processo->numeroCnjFormatado() ?? 'Processo sem nome') }}</a>
                                @endif
                            </div>

                            {{-- Linha 3 com texto 4px menor que o padrão (pedido do usuário). --}}
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-[0.75rem]">
                                <span class="inline-flex items-center gap-1.5 text-texto-secundario" title="Prioridade {{ $tarefa->prioridade->rotulo() }}">
                                    <span class="inline-flex size-4 items-center justify-center rounded-full text-[0.625rem] font-bold leading-none {{ $tarefa->prioridade->classesDoIcone() }}" aria-hidden="true">!</span>
                                    {{ $tarefa->prioridade->rotulo() }}
                                </span>
                                <span class="rounded-pill bg-gray-200 px-3 py-0.5 text-titulo">{{ $tarefa->responsaveis->pluck('name')->implode(', ') ?: 'Sem responsável' }}</span>
                                <x-etiquetas-chips :etiquetas="$tarefa->etiquetas" />
                            </div>
                        </div>

                        {{-- Coluna 3: ícones de ação (responsável, etiquetas, data, editar, excluir e lixeira). --}}
                        @include('tarefas.partes.acoes', [
                            'tarefa' => $tarefa,
                            'usuarios' => $usuarios,
                            'etiquetasTarefa' => $etiquetasTarefa,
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
