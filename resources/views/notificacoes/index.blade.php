<x-layouts.app titulo="Notificações">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    @if ($lembretesComFalha->isNotEmpty())
        <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Lembretes a clientes não enviados</h2>
            <p class="mb-3 text-base text-texto-secundario">Corrija o e-mail do cliente, se for o caso, e reenvie. O motivo aparece em cada linha.</p>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[48rem] text-left text-base">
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
                            <tr class="border-t border-borda hover:bg-areia-clara">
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

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="w-full min-w-[48rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Data</th>
                    <th scope="col" class="px-4 py-3 font-medium">Aviso</th>
                    <th scope="col" class="px-4 py-3 font-medium">Estado</th>
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($notificacoes as $notificacao)
                    @php $naoLida = $notificacao->read_at === null; @endphp
                    <tr @class(['border-t border-borda hover:bg-areia-clara', 'bg-acento-suave' => $naoLida])>
                        <td class="whitespace-nowrap px-4 py-3">{{ $notificacao->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            @if (! empty($notificacao->data['url']))
                                <a href="{{ $notificacao->data['url'] }}" @class(['hover:underline', 'font-semibold text-titulo' => $naoLida])>{{ $notificacao->data['titulo'] ?? 'Aviso' }}</a>
                            @else
                                <span @class(['text-titulo', 'font-semibold' => $naoLida])>{{ $notificacao->data['titulo'] ?? 'Aviso' }}</span>
                            @endif
                            <p class="text-texto-secundario">{{ \Illuminate\Support\Str::limit($notificacao->data['mensagem'] ?? '', 160) }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span @class(['rounded-pill px-3 py-1 text-base font-medium', 'bg-acento text-titulo' => $naoLida, 'bg-areia-clara' => ! $naoLida])>{{ $naoLida ? 'Não lida' : 'Lida' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-2 text-base">
                                @if ($naoLida)
                                    <form method="POST" action="{{ route('notificacoes.lida', $notificacao->id) }}">@csrf<button class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave">Marcar como lida</button></form>
                                @else
                                    <form method="POST" action="{{ route('notificacoes.nao_lida', $notificacao->id) }}">@csrf<button class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave">Marcar como não lida</button></form>
                                @endif
                                @if ($notificacao->arquivada_em)
                                    <form method="POST" action="{{ route('notificacoes.desarquivar', $notificacao->id) }}">@csrf<button class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à caixa</button></form>
                                @else
                                    <form method="POST" action="{{ route('notificacoes.arquivar', $notificacao->id) }}">@csrf<button class="rounded-pill bg-superficie px-3 py-1 hover:bg-acento-suave"><x-icone nome="arquivar" pequeno class="inline align-[-0.15em]" /> Arquivar</button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-texto-secundario">Nenhuma notificação encontrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $notificacoes->links() }}</div>
</x-layouts.app>
