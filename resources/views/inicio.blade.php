<x-layouts.app titulo="Área de Trabalho">
    @php
        $maximoIndicador = max(1, max($indicadores));
    @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <p class="text-lg font-semibold text-titulo">Olá, {{ auth()->user()->name }}.</p>
        <p class="text-sm text-texto-secundario">{{ now()->translatedFormat('l, d \d\e F') }}</p>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Painel de atividades: contagens e barras, no estilo do Astrea --}}
        <section class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
            <div class="mb-5 flex items-center">
                <h2 class="flex-1 text-xs font-medium uppercase tracking-wide text-texto-secundario">Minhas atividades</h2>
                <a href="{{ route('agenda.index') }}" class="text-sm text-acento-forte hover:underline">Agenda</a>
            </div>

            <ul class="space-y-4">
                @foreach ($indicadores as $rotulo => $valor)
                    @php
                        $atrasoAtivo = $rotulo === 'Atrasados' && $valor > 0;
                    @endphp
                    <li class="grid grid-cols-[minmax(8rem,12rem)_1fr_3rem] items-center gap-4 text-sm">
                        <span class="text-texto">{{ $rotulo }}</span>
                        <div class="h-3 overflow-hidden rounded-pill bg-areia-clara">
                            <div @class(['h-full rounded-pill', 'bg-red-700' => $atrasoAtivo, 'bg-acento' => ! $atrasoAtivo]) style="width: {{ $valor === 0 ? 0 : max(4, round($valor / $maximoIndicador * 100)) }}%"></div>
                        </div>
                        <span @class(['text-right text-base font-semibold tabular-nums', 'text-red-700' => $atrasoAtivo, 'text-titulo' => ! $atrasoAtivo])>{{ $valor }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Resumo rápido --}}
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-5 text-xs font-medium uppercase tracking-wide text-texto-secundario">Atalhos</h2>
            <ul class="space-y-2 text-sm">
                <li><a href="{{ route('tarefas.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Tarefas</a></li>
                <li><a href="{{ route('processos.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Processos e casos</a></li>
                <li><a href="{{ route('publicacoes.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Publicações</a></li>
                <li><a href="{{ route('notificacoes.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Notificações</a></li>
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-xs font-medium uppercase tracking-wide text-texto-secundario">Próximos 7 dias</h2>
                <a href="{{ route('agenda.index') }}" class="text-sm text-acento-forte hover:underline">Agenda</a>
            </div>
            <ul class="space-y-1 text-sm">
                @forelse ($proximos->take(12) as $item)
                    <li class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="w-20 shrink-0 text-texto-secundario">{{ $item['inicio']->isToday() ? 'Hoje' : $item['inicio']->format('d/m') }}{{ $item['dia_inteiro'] ? '' : ' '.$item['inicio']->format('H:i') }}</span>
                        <a href="{{ $item['url'] }}" class="flex-1 hover:underline">{{ $item['titulo'] }}</a>
                        @if ($item['alerta'])
                            <span class="rounded-pill bg-amber-100 px-2 text-xs text-amber-900">{{ $item['alerta'] }}</span>
                        @endif
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nada nos próximos 7 dias.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-xs font-medium uppercase tracking-wide text-texto-secundario">Atrasados</h2>
                <a href="{{ route('tarefas.index') }}" class="text-sm text-acento-forte hover:underline">Tarefas</a>
            </div>
            <ul class="space-y-1 text-sm">
                @forelse ($atrasados->take(12) as $item)
                    <li class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="w-24 shrink-0 text-red-700">{{ $item['inicio']->format('d/m/Y') }}</span>
                        <a href="{{ $item['url'] }}" class="flex-1 hover:underline">{{ $item['titulo'] }}</a>
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nenhum atraso. 👏</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 text-xs font-medium uppercase tracking-wide text-texto-secundario">Movimentações recentes</h2>
            <ul class="space-y-1 text-sm">
                @forelse ($movimentacoes as $andamento)
                    <li class="rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <span class="text-texto-secundario">{{ $andamento->data?->format('d/m/Y') }}</span>
                        <a href="{{ route('processos.show', $andamento->processo) }}" class="text-acento-forte hover:underline">{{ $andamento->processo->numeroCnjFormatado() ?? $andamento->processo->objeto }}</a>
                        <p class="text-texto">{{ \Illuminate\Support\Str::limit($andamento->descricao, 140) }}</p>
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Sem movimentações.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-xs font-medium uppercase tracking-wide text-texto-secundario">Notificações</h2>
                <a href="{{ route('notificacoes.index') }}" class="text-sm text-acento-forte hover:underline">Todas</a>
            </div>
            <ul class="space-y-1 text-sm">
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
