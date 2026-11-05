{{-- Painel de leitura da lista (estilo Outlook): texto e ações da notificação selecionada. --}}
@php
    $naoLida = $notificacao->read_at === null;
    $arquivada = $notificacao->arquivada_em !== null;
    $url = $notificacao->data['url'] ?? null;
@endphp

<article class="rounded-card bg-superficie p-6 shadow-suave">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 text-base">
        <div class="flex gap-2">
            @if ($anteriorSel)
                <a href="{{ route('notificacoes.index', [...request()->except('sel'), 'sel' => $anteriorSel->id]) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Notificação anterior (mais recente)">‹ Anterior</a>
            @endif
            @if ($proximaSel)
                <a href="{{ route('notificacoes.index', [...request()->except('sel'), 'sel' => $proximaSel->id]) }}" class="rounded-pill bg-areia-clara px-3 py-1 hover:bg-acento-suave" aria-label="Próxima notificação (mais antiga)">Próxima ›</a>
            @endif
        </div>
    </div>

    <p class="mb-2 text-base text-texto-secundario">{{ $notificacao->created_at?->format('d/m/Y H:i') }}</p>
    <h2 class="mb-4 text-lg font-semibold text-titulo">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</h2>
    @if (filled($notificacao->data['mensagem'] ?? null))
        <p class="whitespace-pre-line text-base">{{ $notificacao->data['mensagem'] }}</p>
    @endif

    <div class="mt-6 flex flex-wrap items-center gap-2 text-base">
        @if ($url)
            <a href="{{ $url }}" data-lightbox class="rounded-pill bg-areia-clara px-4 py-2 hover:bg-acento-suave">Abrir o item relacionado</a>
        @endif

        @if ($naoLida)
            <form method="POST" action="{{ route('notificacoes.lida', $notificacao->id) }}">
                @csrf
                <input type="hidden" name="seguir" value="1">
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Marcar como lida</button>
            </form>
        @endif

        @if ($arquivada)
            <form method="POST" action="{{ route('notificacoes.desarquivar', $notificacao->id) }}">
                @csrf
                <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 hover:bg-acento-suave">Voltar à caixa</button>
            </form>
        @else
            <form method="POST" action="{{ route('notificacoes.arquivar', $notificacao->id) }}">
                @csrf
                <input type="hidden" name="seguir" value="1">
                <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 hover:bg-acento-suave">Arquivar</button>
            </form>
        @endif
    </div>
</article>
