<x-layouts.app titulo="Notificações">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    @if ($lembretesComFalha->isNotEmpty())
        <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Lembretes a clientes não enviados</h2>
            <p class="mb-3 text-base text-texto-secundario">Corrija o e-mail do cliente, se for o caso, e reenvie. O motivo aparece em cada linha.</p>
            <div class="overflow-x-auto">
                <table class="lista-cartoes w-full min-w-[48rem] text-left text-base">
                    <thead class="text-base uppercase tracking-wide text-texto-secundario">
                        <tr>
                            <th scope="col" class="px-3 py-2 font-medium">Compromisso</th>
                            <th scope="col" class="px-3 py-2 font-medium">Cliente</th>
                            <th scope="col" class="px-3 py-2 font-medium">Situação</th>
                            <th scope="col" class="px-3 py-2 font-medium">Motivo</th>
                            <th scope="col" class="px-3 py-2 font-medium">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lembretesComFalha as $lembrete)
                            <tr class="hover:bg-areia-clara">
                                <td class="whitespace-nowrap px-3 py-2">{{ ucfirst($lembrete->tipo) }} · {{ $lembrete->inicio_registro->format('d/m/Y H:i') }}</td>
                                <td class="px-3 py-2">{{ $lembrete->contato?->nome ?? 'Cliente removido' }}</td>
                                <td class="px-3 py-2">
                                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base font-medium">{{ $lembrete->situacao === \App\Models\LembreteEnviado::SEM_CANAL ? 'Sem e-mail' : 'Falhou' }}</span>
                                </td>
                                <td class="px-3 py-2 text-texto-secundario">{{ $lembrete->motivo }}</td>
                                <td class="px-3 py-2">
                                    <form method="POST" action="{{ route('notificacoes.lembretes.reenviar', $lembrete->id) }}">
                                        @csrf
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo hover:bg-acento-texto">Reenviar</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        <a href="{{ route('notificacoes.index', ['aba' => 'caixa']) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === 'caixa', 'bg-superficie hover:bg-acento-suave' => $aba !== 'caixa'])>
            Caixa de entrada <span class="text-base">({{ $naoLidas }} não lidas)</span>
        </a>
        <a href="{{ route('notificacoes.index', ['aba' => 'arquivadas']) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === 'arquivadas', 'bg-superficie hover:bg-acento-suave' => $aba !== 'arquivadas'])>
            Arquivadas <span class="text-base">({{ $arquivadas }})</span>
        </a>

        <form method="POST" action="{{ route('notificacoes.lidas') }}" class="ml-auto">
            @csrf
            <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-titulo hover:bg-acento-suave">Marcar todas como lidas</button>
        </form>
    </div>

    <form method="GET" action="{{ route('notificacoes.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }">
        <input type="hidden" name="aba" value="{{ $aba }}">
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input id="q" name="q" x-ref="termo" value="{{ $filtros['q'] ?? '' }}" placeholder="Título ou texto do aviso" autocomplete="off"
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
        </div>
        <div>
            <label for="estado" class="mb-1 block text-base font-medium">Estado</label>
            <select id="estado" name="estado" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todas</option>
                <option value="nao_lidas" @selected(($filtros['estado'] ?? '') === 'nao_lidas')>Não lidas</option>
                <option value="lidas" @selected(($filtros['estado'] ?? '') === 'lidas')>Lidas</option>
            </select>
        </div>
    </form>

    {{-- Mesmo padrão do sino da topbar: só o título, olho para abrir, check para lida/não lida e X para descartar (na aba Arquivadas, voltar à caixa). --}}
    <ul class="space-y-2">
        @forelse ($notificacoes as $notificacao)
            @php
                $naoLida = $notificacao->read_at === null;
                $url = $notificacao->data['url'] ?? null;
                $arquivada = $notificacao->arquivada_em !== null;
            @endphp
            <li @class(['flex items-center gap-2 rounded-card px-4 py-3', 'bg-acento-suave' => $naoLida, 'bg-superficie shadow-suave' => ! $naoLida])>
                <p @class(['min-w-0 flex-1 truncate text-base', 'font-semibold text-titulo' => $naoLida, 'text-texto-secundario' => ! $naoLida]) title="{{ $notificacao->data['titulo'] ?? 'Aviso' }}">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</p>

                @if ($url)
                    <a href="{{ $url }}" data-lightbox aria-label="Ver notificação" title="Ver" class="shrink-0 rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-titulo">
                        <x-icone nome="ver" pequeno />
                    </a>
                @endif

                <form method="POST" action="{{ $naoLida ? route('notificacoes.lida', $notificacao->id) : route('notificacoes.nao_lida', $notificacao->id) }}" class="shrink-0">
                    @csrf
                    <button type="submit" aria-label="{{ $naoLida ? 'Marcar como lida' : 'Marcar como não lida' }}" title="{{ $naoLida ? 'Marcar como lida' : 'Marcar como não lida' }}" class="rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-titulo">
                        <x-icone :nome="$naoLida ? 'aprovar' : 'voltar'" pequeno />
                    </button>
                </form>

                @if ($arquivada)
                    <form method="POST" action="{{ route('notificacoes.desarquivar', $notificacao->id) }}" class="shrink-0">
                        @csrf
                        <button type="submit" aria-label="Voltar à caixa" title="Voltar à caixa" class="rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-titulo">
                            <x-icone nome="arquivar" pequeno />
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('notificacoes.arquivar', $notificacao->id) }}" class="shrink-0">
                        @csrf
                        <button type="submit" aria-label="Descartar notificação" title="Descartar" class="rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-red-700">
                            <x-icone nome="cancelar" pequeno />
                        </button>
                    </form>
                @endif
            </li>
        @empty
            <li class="rounded-card bg-superficie px-4 py-6 text-center text-base text-texto-secundario shadow-suave">Nenhuma notificação encontrada.</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $notificacoes->links() }}</div>
</x-layouts.app>
