<x-layouts.app :titulo="$raiz->assunto ?: 'Mensagem'">
    @if ($raiz->processo)
        <p class="mb-4 text-sm">Vinculada ao processo <a href="{{ route('processos.show', $raiz->processo) }}" class="text-acento-forte hover:underline">{{ $raiz->processo->numeroCnjFormatado() }}</a></p>
    @elseif ($sugestao)
        {{-- Sugestão pelo número CNJ: só vale depois de confirmada (D27). --}}
        <form method="POST" action="{{ route('mensagens.vincular', $raiz) }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-card bg-superficie shadow-suave px-4 py-3 text-sm">
            @csrf
            <input type="hidden" name="processo_id" value="{{ $sugestao->id }}">
            <span class="flex-1">O texto cita o processo {{ $sugestao->numeroCnjFormatado() }}. Vincular esta conversa a ele?</span>
            <button class="rounded-pill bg-acento px-3 py-1 font-semibold text-titulo">Vincular</button>
        </form>
    @endif

    <div class="space-y-3">
        @foreach ($mensagens as $mensagem)
            <article class="rounded-card bg-superficie p-5 shadow-suave">
                <p class="mb-2 text-xs text-texto-secundario"><span class="font-medium text-texto">{{ $mensagem->remetente->name }}</span> para {{ $mensagem->destinatarios->pluck('name')->implode(', ') }} · {{ $mensagem->created_at->format('d/m/Y H:i') }}</p>
                <div class="whitespace-pre-line text-sm">{{ $mensagem->corpo }}</div>
                @foreach ($mensagem->anexos as $anexo)
                    <p class="mt-1 text-sm">📎 <a href="{{ route('mensagens.anexo', $anexo) }}" class="text-acento-forte hover:underline">{{ $anexo->nome }}</a></p>
                @endforeach
            </article>
        @endforeach
    </div>

    @if ($participa)
        <form method="POST" action="{{ route('mensagens.responder', $raiz) }}" class="mt-4 space-y-3 rounded-card bg-superficie p-5 shadow-suave">
            @csrf
            <x-anexos-onedrive />
            <textarea name="corpo" rows="4" required maxlength="20000" placeholder="Responder a todos" aria-label="Resposta" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto"></textarea>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Responder</button>
        </form>
    @endif

    <a href="{{ route('mensagens.index') }}" class="mt-6 inline-block text-sm text-acento-forte hover:underline">‹ Voltar às mensagens</a>
</x-layouts.app>
