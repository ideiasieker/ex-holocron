<x-layouts.app titulo="Área de Trabalho">
    <p class="mb-6 text-lg font-semibold text-titulo">Olá, {{ auth()->user()->name }}.</p>

    {{-- Indicadores --}}
    <div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-5">
        @foreach ($indicadores as $rotulo => $valor)
            <div class="rounded-card bg-superficie p-4 shadow-suave">
                <p class="text-xs text-texto-secundario">{{ $rotulo }}</p>
                <p @class(['text-2xl font-semibold', 'text-red-700' => $rotulo === 'Atrasados' && $valor > 0, 'text-titulo' => ! ($rotulo === 'Atrasados' && $valor > 0)])>{{ $valor }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-3 flex items-center">
                <h2 class="flex-1 font-semibold text-titulo">Próximos 7 dias</h2>
                <a href="{{ route('agenda.index') }}" class="text-sm text-acento-forte hover:underline">Agenda</a>
            </div>
            <ul class="space-y-2 text-sm">
                @forelse ($proximos->take(12) as $item)
                    <li class="flex gap-3">
                        <span class="w-24 shrink-0 text-texto-secundario">{{ $item['inicio']->isToday() ? 'Hoje' : $item['inicio']->format('d/m') }}{{ $item['dia_inteiro'] ? '' : ' '.$item['inicio']->format('H:i') }}</span>
                        <a href="{{ $item['url'] }}" class="flex-1 hover:underline">{{ $item['titulo'] }}</a>
                        @if ($item['alerta'])
                            <span class="rounded-pill bg-amber-100 px-2 text-xs text-amber-900">{{ $item['alerta'] }}</span>
                        @endif
                    </li>
                @empty
                    <li class="text-texto-suave">Nada nos próximos 7 dias.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-3 flex items-center">
                <h2 class="flex-1 font-semibold text-titulo">Atrasados</h2>
                <a href="{{ route('tarefas.index') }}" class="text-sm text-acento-forte hover:underline">Tarefas</a>
            </div>
            <ul class="space-y-2 text-sm">
                @forelse ($atrasados->take(12) as $item)
                    <li class="flex gap-3">
                        <span class="w-24 shrink-0 text-red-700">{{ $item['inicio']->format('d/m/Y') }}</span>
                        <a href="{{ $item['url'] }}" class="flex-1 hover:underline">{{ $item['titulo'] }}</a>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhum atraso. 👏</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-3 font-semibold text-titulo">Movimentações recentes</h2>
            <ul class="space-y-2 text-sm">
                @forelse ($movimentacoes as $andamento)
                    <li>
                        <span class="text-texto-secundario">{{ $andamento->data?->format('d/m/Y') }}</span>
                        <a href="{{ route('processos.show', $andamento->processo) }}" class="text-acento-forte hover:underline">{{ $andamento->processo->numeroCnjFormatado() ?? $andamento->processo->objeto }}</a>
                        <p class="text-texto">{{ \Illuminate\Support\Str::limit($andamento->descricao, 140) }}</p>
                    </li>
                @empty
                    <li class="text-texto-suave">Sem movimentações.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-3 flex items-center">
                <h2 class="flex-1 font-semibold text-titulo">Notificações</h2>
                <a href="{{ route('notificacoes.index') }}" class="text-sm text-acento-forte hover:underline">Todas</a>
            </div>
            <ul class="space-y-2 text-sm">
                @forelse ($notificacoes as $notificacao)
                    <li @class(['rounded-pill px-3 py-1', 'bg-acento-suave' => $notificacao->read_at === null])>
                        <span class="font-medium">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</span>
                        <span class="text-texto-secundario">· {{ $notificacao->created_at->format('d/m H:i') }}</span>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhuma notificação.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.app>
