<x-layouts.app :titulo="$raiz->assunto ?: 'Mensagem'" sem-titulo>
    {{-- Cabeçalho da conversa: voltar, assunto e participantes. --}}
    <div class="mb-3 flex flex-wrap items-center gap-3 rounded-card bg-superficie px-4 py-3 shadow-suave">
        <a href="{{ route('mensagens.index') }}" class="rounded-pill px-2 py-1 text-base text-acento-forte hover:bg-acento-suave" aria-label="Voltar às mensagens"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar</a>
        <div class="min-w-0 flex-1">
            @if (isset($pessoa))
                <p class="truncate font-semibold text-titulo">{{ $pessoa->name }}</p>
                <p class="truncate text-base text-texto-secundario">Linha do tempo · {{ $mensagens->count() }} {{ $mensagens->count() === 1 ? 'mensagem' : 'mensagens' }}</p>
            @else
                <p class="truncate font-semibold text-titulo">{{ $raiz->assunto ?: 'Mensagem' }}</p>
                <p class="truncate text-base text-texto-secundario">{{ $raiz->remetente->name }} · {{ $raiz->destinatarios->pluck('name')->implode(', ') }}</p>
            @endif
        </div>
        @if ($raiz->processo && ! isset($pessoa))
            <a href="{{ route('processos.show', $raiz->processo) }}" class="rounded-pill bg-acento-suave px-3 py-1 text-base text-acento-forte hover:underline">Processo {{ $raiz->processo->numeroCnjFormatado() }}</a>
        @endif
    </div>

    @if (! $raiz->processo && $sugestao)
        {{-- Sugestão pelo número CNJ: só vale depois de confirmada (D27). --}}
        <form method="POST" action="{{ route('mensagens.vincular', $raiz) }}" class="mb-3 flex flex-wrap items-center gap-3 rounded-card bg-superficie px-4 py-3 text-base shadow-suave">
            @csrf
            <input type="hidden" name="processo_id" value="{{ $sugestao->id }}">
            <span class="flex-1">O texto cita o processo {{ $sugestao->numeroCnjFormatado() }}. Vincular esta conversa a ele?</span>
            <button class="rounded-pill bg-acento px-3 py-1 font-semibold text-titulo"><x-icone nome="vincular" pequeno class="inline align-[-0.15em]" /> Vincular</button>
        </form>
    @endif

    @if ($participa && $incluiveis->isNotEmpty())
        <form method="POST" action="{{ route('mensagens.incluir', $raiz) }}" class="mb-3 flex flex-wrap items-center gap-3 rounded-card bg-superficie px-4 py-3 text-base shadow-suave">
            @csrf
            <span class="font-medium">Incluir na conversa:</span>
            @foreach ($incluiveis as $pessoa)
                <label class="flex items-center gap-1"><input type="checkbox" name="usuarios[]" value="{{ $pessoa->id }}" class="accent-acento-forte"> {{ $pessoa->name }}</label>
            @endforeach
            <button type="submit" class="rounded-pill bg-acento px-4 py-1 font-medium text-titulo hover:opacity-90">Incluir</button>
            @error('usuarios')<span class="text-red-700">{{ $message }}</span>@enderror
        </form>
    @endif

    {{-- Área da conversa: as mensagens rolam dentro dela; o campo de envio fica sempre no rodapé. --}}
    <div class="flex h-[calc(100vh-15rem)] min-h-96 flex-col overflow-hidden rounded-card bg-superficie shadow-suave">
        <div id="conversa-mensagens" data-atualizavel class="flex flex-1 flex-col gap-2 overflow-y-auto bg-areia-clara/60 p-4">
            @foreach ($mensagens as $mensagem)
                @php($minha = $mensagem->remetente_id === auth()->id())
                <div @class(['flex', 'justify-end' => $minha, 'justify-start' => ! $minha])>
                    <article @class(['max-w-[75%] rounded-card px-3 py-2 shadow-suave', 'rounded-br-sm bg-acento-suave' => $minha, 'rounded-bl-sm bg-superficie' => ! $minha])>
                        @unless ($minha)
                            <p class="text-base font-semibold text-acento-forte">{{ $mensagem->remetente->name }}</p>
                        @endunless
                        <div class="whitespace-pre-line text-base">{{ $mensagem->corpo }}</div>
                        @foreach ($mensagem->anexos as $anexo)
                            <p class="mt-1 text-base">📎 <a href="{{ route('mensagens.anexo', $anexo) }}" class="text-acento-forte hover:underline">{{ $anexo->nome }}</a></p>
                        @endforeach
                        <p class="mt-1 text-right text-base text-texto-suave">{{ $mensagem->created_at->format('d/m H:i') }}</p>
                    </article>
                </div>
            @endforeach
        </div>

        @if ($participa)
            <form method="POST" action="{{ route('mensagens.responder', $raiz) }}" class="shrink-0 space-y-2 border-t border-borda bg-superficie p-3">
                @csrf
                <details class="text-base">
                    <summary class="cursor-pointer text-texto-secundario">Anexar do OneDrive</summary>
                    <div class="mt-2"><x-anexos-onedrive /></div>
                </details>
                <div class="flex items-end gap-2">
                    <div class="min-w-0 flex-1">
                        <x-citar-pessoas nome="corpo" :rows="2" placeholder="Escreva uma mensagem" classe="block w-full resize-none rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto" />
                    </div>
                    <button data-personalizavel="mensagens.show.botao_responder" type="submit" class="shrink-0 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="resposta" pequeno class="inline align-[-0.15em]" /> Enviar</button>
                </div>
            </form>
        @endif
    </div>

<script>
    // Abre a conversa no fim (mensagem mais recente) e atualiza em tempo real sem recarregar a página.
    document.addEventListener('DOMContentLoaded', () => {
        const area = document.getElementById('conversa-mensagens');
        if (area) {
            area.scrollTop = area.scrollHeight;
        }

        if (! window.Echo) {
            return;
        }

        window.Echo.private('usuario.{{ auth()->id() }}').listen('.mensagem.recebida', (evento) => {
            if (evento.raiz === '{{ $raiz->id }}' && window.navegarSemRecarregar) {
                window.navegarSemRecarregar(window.location.href);
            }
        });
    });
</script>
</x-layouts.app>
