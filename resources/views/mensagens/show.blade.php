<x-layouts.app :titulo="$raiz->assunto ?: 'Mensagem'">
    @if ($raiz->processo)
        <p class="mb-4 text-base">Vinculada ao processo <a href="{{ route('processos.show', $raiz->processo) }}" class="text-acento-forte hover:underline">{{ $raiz->processo->numeroCnjFormatado() }}</a></p>
    @elseif ($sugestao)
        {{-- Sugestão pelo número CNJ: só vale depois de confirmada (D27). --}}
        <form method="POST" action="{{ route('mensagens.vincular', $raiz) }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-card bg-superficie shadow-suave px-4 py-3 text-base">
            @csrf
            <input type="hidden" name="processo_id" value="{{ $sugestao->id }}">
            <span class="flex-1">O texto cita o processo {{ $sugestao->numeroCnjFormatado() }}. Vincular esta conversa a ele?</span>
            <button class="rounded-pill bg-acento px-3 py-1 font-semibold text-titulo"><x-icone nome="vincular" pequeno class="inline align-[-0.15em]" /> Vincular</button>
        </form>
    @endif

    {{-- Conversa em balões: as suas à direita, as recebidas à esquerda. --}}
    <div data-atualizavel class="flex flex-col gap-3">
        @foreach ($mensagens as $mensagem)
            @php($minha = $mensagem->remetente_id === auth()->id())
            <div @class(['flex', 'justify-end' => $minha, 'justify-start' => ! $minha])>
            <article @class(['max-w-[75%] rounded-card p-4 shadow-suave', 'bg-acento-suave' => $minha, 'bg-superficie' => ! $minha])>
                <p class="mb-2 text-base text-texto-secundario"><span class="font-medium text-texto">{{ $mensagem->remetente->name }}</span> para {{ $mensagem->destinatarios->pluck('name')->implode(', ') }} · {{ $mensagem->created_at->format('d/m/Y H:i') }}</p>
                <div class="whitespace-pre-line text-base">{{ $mensagem->corpo }}</div>
                @foreach ($mensagem->anexos as $anexo)
                    <p class="mt-1 text-base">📎 <a href="{{ route('mensagens.anexo', $anexo) }}" class="text-acento-forte hover:underline">{{ $anexo->nome }}</a></p>
                @endforeach
            </article>
            </div>
        @endforeach
    </div>

    @if ($participa)
        @if ($incluiveis->isNotEmpty())
            <form method="POST" action="{{ route('mensagens.incluir', $raiz) }}" class="mt-4 flex flex-wrap items-center gap-3 rounded-card bg-superficie p-4 shadow-suave">
                @csrf
                <span class="text-base font-medium">Incluir na conversa:</span>
                @foreach ($incluiveis as $pessoa)
                    <label class="flex items-center gap-1 text-base"><input type="checkbox" name="usuarios[]" value="{{ $pessoa->id }}" class="accent-acento-forte"> {{ $pessoa->name }}</label>
                @endforeach
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-medium text-titulo hover:opacity-90">Incluir</button>
                @error('usuarios')<span class="text-base text-red-700">{{ $message }}</span>@enderror
            </form>
        @endif
        <form method="POST" action="{{ route('mensagens.responder', $raiz) }}" class="mt-4 space-y-3 rounded-card bg-superficie p-5 shadow-suave">
            @csrf
            <x-anexos-onedrive />
            <x-citar-pessoas nome="corpo" :rows="4" placeholder="Responder a todos" classe="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto" />
            <button data-personalizavel="mensagens.show.botao_responder" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="resposta" pequeno class="inline align-[-0.15em]" /> Responder</button>
        </form>
    @endif

    <a href="{{ route('mensagens.index') }}" class="mt-6 inline-block text-base text-acento-forte hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar às mensagens</a>
<script>
    // Tempo real: quando chega mensagem desta conversa, a área da conversa é atualizada sem recarregar a página.
    document.addEventListener('DOMContentLoaded', () => {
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
