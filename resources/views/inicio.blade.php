<x-layouts.app titulo="Área de Trabalho">
    @php
        // Ícones de linha (estilo painel): um por indicador.
        $icones = [
            'Vence hoje' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'Próximos 7 dias' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'Atrasados' => '<path d="M12 3 2 21h20L12 3z"/><path d="M12 10v5M12 18h.01"/>',
            'Publicações a tratar' => '<path d="M4 4h16v16H4z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
            'Notificações novas' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 21a2 2 0 0 0 4 0"/>',
        ];
        $alertaAtraso = ($indicadores['Atrasados'] ?? 0) > 0;
        $maximoIndicador = max(1, max($indicadores));
        $blocosVisiveis = collect(\App\Support\PainelInicial::ordem(auth()->user()))->where('visivel', true)->pluck('chave');
    @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-lg font-semibold text-titulo">Olá, {{ auth()->user()->name }}.</p>
            <p class="text-sm text-texto-secundario first-letter:uppercase">{{ now()->translatedFormat('l, d \d\e F') }}</p>
        </div>
        <a href="{{ route('configuracoes.aparencia') }}" class="text-sm text-acento-forte hover:underline">Personalizar tela inicial</a>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
    @foreach ($blocosVisiveis as $bloco)
        @switch($bloco)
            @case('indicadores')
                {{-- Indicadores: cartões com ícone, valor grande e destaque quando há atraso. --}}
                <div class="grid grid-cols-2 gap-4 xl:col-span-2 xl:grid-cols-5">
                    @foreach ($indicadores as $rotulo => $valor)
                        @php $atraso = $rotulo === 'Atrasados' && $valor > 0; @endphp
                        <div @class([
                            'flex items-center gap-4 rounded-card bg-superficie p-4 shadow-suave',
                            'ring-1 ring-red-300' => $atraso,
                        ])>
                            <span @class([
                                'flex size-11 shrink-0 items-center justify-center rounded-pill',
                                'bg-red-100 text-red-700' => $atraso,
                                'bg-acento-suave text-acento-forte' => ! $atraso,
                            ])>
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">{!! $icones[$rotulo] ?? '<circle cx="12" cy="12" r="9"/>' !!}</svg>
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-xs text-texto-secundario">{{ $rotulo }}</p>
                                <p @class(['text-2xl font-semibold tabular-nums', 'text-red-700' => $atraso, 'text-titulo' => ! $atraso])>{{ $valor }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                @break

            @case('atividades')
                <section class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
                    <div class="mb-5 flex items-center">
                        <h2 class="flex-1 text-xs font-medium uppercase tracking-wide text-texto-secundario">Minhas atividades</h2>
                        <a href="{{ route('agenda.index') }}" class="text-sm text-acento-forte hover:underline">Agenda</a>
                    </div>
                    <ul class="space-y-4">
                        @foreach ($indicadores as $rotulo => $valor)
                            @php $atrasoAtivo = $rotulo === 'Atrasados' && $valor > 0; @endphp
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
                @break

            @case('atalhos')
                <section class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
                    <h2 class="mb-5 text-xs font-medium uppercase tracking-wide text-texto-secundario">Atalhos</h2>
                    <ul class="grid gap-1 text-sm md:grid-cols-2 xl:grid-cols-4">
                        <li><a href="{{ route('tarefas.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Tarefas</a></li>
                        <li><a href="{{ route('processos.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Processos e casos</a></li>
                        <li><a href="{{ route('publicacoes.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Publicações</a></li>
                        <li><a href="{{ route('notificacoes.index') }}" class="block rounded-pill px-3 py-2 text-texto hover:bg-areia-clara hover:text-titulo">Notificações</a></li>
                    </ul>
                </section>
                @break

            @case('proximos')
                <section class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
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
                @break

            @case('atrasados')
                <section @class(['rounded-card bg-superficie p-6 shadow-suave', 'ring-1 ring-red-300' => $alertaAtraso])>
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
                            <li class="px-3 py-2 text-texto-suave">Nenhum atraso.</li>
                        @endforelse
                    </ul>
                </section>
                @break

            @case('movimentacoes')
                <section class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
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
                @break

            @case('notificacoes')
                <section class="rounded-card bg-superficie p-6 shadow-suave xl:col-span-2">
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
                @break
        @endswitch
    @endforeach
    </div>
</x-layouts.app>
