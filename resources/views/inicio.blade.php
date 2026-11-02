<x-layouts.app titulo="Área de Trabalho">
    {{-- KPIs clicáveis: cada cartão abre o módulo correspondente. --}}
    <div class="mb-6 grid gap-4 md:grid-cols-3">
        @foreach ($kpis as $kpi)
            <a href="{{ $kpi['url'] }}" @class([
                'block rounded-card bg-superficie p-5 shadow-suave transition hover:ring-1 hover:ring-acento',
                'ring-1 ring-red-300' => $kpi['alerta'] ?? false,
            ])>
                <p class="text-base font-medium uppercase tracking-wide text-texto-secundario">{{ $kpi['rotulo'] }}</p>
                <p @class(['mt-2 text-3xl font-semibold tabular-nums', 'text-red-700' => $kpi['alerta'] ?? false, 'text-titulo' => ! ($kpi['alerta'] ?? false)])>{{ $kpi['valor'] }}</p>
                <p @class(['mt-1 text-base', 'text-red-700' => $kpi['alerta'] ?? false, 'text-texto-secundario' => ! ($kpi['alerta'] ?? false)])>{{ $kpi['subtitulo'] }}</p>
            </a>
        @endforeach
    </div>

    {{-- Três colunas: tarefas, agenda e notificações. --}}
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-base font-medium uppercase tracking-wide text-texto-secundario">Tarefas abertas</h2>
                <a href="{{ route('tarefas.index') }}" class="text-base text-acento-forte hover:underline"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver todas</a>
            </div>
            <ul class="space-y-1 text-base">
                @forelse ($tarefasAbertas as $tarefa)
                    <li>
                        <a href="{{ route('tarefas.show', $tarefa) }}" class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                            <span class="w-20 shrink-0 text-texto-secundario">{{ $tarefa->data?->format('d/m') ?? '—' }}</span>
                            <span class="flex-1 truncate text-texto">{{ $tarefa->descricao }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nenhuma tarefa aberta.</li>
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
