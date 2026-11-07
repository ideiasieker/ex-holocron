<x-layouts.app titulo="Notificações">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    @if ($lembretesComFalha->isNotEmpty())
        <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Lembretes a clientes não enviados</h2>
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
        <a href="{{ route('notificacoes.index', ['aba' => 'caixa']) }}" @class(['rounded-pill px-4 py-2', 'bg-ativo font-medium text-white' => $aba === 'caixa', 'bg-superficie hover:bg-acento-suave' => $aba !== 'caixa'])>
            Caixa de entrada <span class="text-base">({{ $naoLidas }} não lidas)</span>
        </a>
        <a href="{{ route('notificacoes.index', ['aba' => 'arquivadas']) }}" @class(['rounded-pill px-4 py-2', 'bg-ativo font-medium text-white' => $aba === 'arquivadas', 'bg-superficie hover:bg-acento-suave' => $aba !== 'arquivadas'])>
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
        <div>
            <label for="tipo" class="mb-1 block text-base font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todos</option>
                <option value="nome_duplicado" @selected(($filtros['tipo'] ?? '') === 'nome_duplicado')>Nomes duplicados</option>
            </select>
        </div>
    </form>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
        <div class="min-w-0 overflow-x-auto rounded-card bg-superficie shadow-suave">
            <table class="lista-cartoes w-full text-left text-base">
                <thead class="text-base uppercase tracking-wide text-texto-secundario">
                    <tr class="border-b border-borda">
                        <th scope="col" class="px-4 py-3 font-medium">Data</th>
                        <th scope="col" class="px-4 py-3 font-medium">Título</th>
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notificacoes as $notificacao)
                        @php
                            $naoLida = $notificacao->read_at === null;
                            $arquivada = $notificacao->arquivada_em !== null;
                            $ehSelecionada = $selecionada?->id === $notificacao->id;
                        @endphp
                        <tr @class(['border-b border-borda last:border-0', 'bg-acento-suave' => $ehSelecionada, 'bg-acento-suave/50' => $naoLida && ! $selecionada, 'hover:bg-areia-clara' => ! $ehSelecionada])>
                            <td class="whitespace-nowrap px-4 py-3">{{ $notificacao->created_at?->format('d/m/Y H:i') }}</td>
                            <td @class(['px-4 py-3', 'font-semibold text-titulo' => $naoLida, 'text-texto-secundario' => ! $naoLida])>
                                <a href="{{ route('notificacoes.index', [...request()->except('sel'), 'sel' => $notificacao->id]) }}" class="hover:underline">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</a>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <form method="POST" action="{{ $naoLida ? route('notificacoes.lida', $notificacao->id) : route('notificacoes.nao_lida', $notificacao->id) }}">
                                        @csrf
                                        <button type="submit" aria-label="{{ $naoLida ? 'Marcar como lida' : 'Marcar como não lida' }}" title="{{ $naoLida ? 'Marcar como lida' : 'Marcar como não lida' }}" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone :nome="$naoLida ? 'aprovar' : 'voltar'" /></button>
                                    </form>
                                    @if ($arquivada)
                                        <form method="POST" action="{{ route('notificacoes.desarquivar', $notificacao->id) }}">
                                            @csrf
                                            <button type="submit" aria-label="Voltar à caixa" title="Voltar à caixa" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="arquivar" /></button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('notificacoes.arquivar', $notificacao->id) }}">
                                            @csrf
                                            <button type="submit" aria-label="Arquivar notificação" title="Arquivar" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="arquivar" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-texto-secundario">Nenhuma notificação encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-3">{{ $notificacoes->links() }}</div>
        </div>

        <div class="min-w-0">
            @if ($selecionada)
                @include('notificacoes.partes.painel', ['notificacao' => $selecionada])
            @else
                <div class="rounded-card bg-superficie p-6 text-base text-texto-secundario shadow-suave">Escolha uma notificação na lista para ler aqui.</div>
            @endif
        </div>
    </div>
</x-layouts.app>
