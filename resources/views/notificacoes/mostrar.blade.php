<x-layouts.app titulo="Notificação">
    @php
        $naoLida = $notificacao->read_at === null;
        $arquivada = $notificacao->arquivada_em !== null;
        $url = $notificacao->data['url'] ?? null;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            @if ($anterior)
                <a data-personalizavel="notificacoes.mostrar.botao_anterior" href="{{ route('notificacoes.show', $anterior->id) }}" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave" aria-label="Notificação anterior (mais recente)">‹ Anterior</a>
            @endif
            @if ($proxima)
                <a data-personalizavel="notificacoes.mostrar.botao_proxima" href="{{ route('notificacoes.show', $proxima->id) }}" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave" aria-label="Próxima notificação (mais antiga)">Próxima ›</a>
            @endif
        </div>
        <a data-personalizavel="notificacoes.mostrar.botao_voltar_a_lista" href="{{ route('notificacoes.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à lista</a>
    </div>

    <article class="rounded-card bg-superficie p-6 shadow-suave">
        <p class="mb-2 text-base text-texto-secundario">{{ $notificacao->created_at?->format('d/m/Y H:i') }}</p>
        <h1 class="mb-4 text-lg font-semibold text-titulo">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</h1>
        @if (filled($notificacao->data['mensagem'] ?? null))
            <p class="whitespace-pre-line text-base">{{ $notificacao->data['mensagem'] }}</p>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-2 text-base">
            @if ($url)
                <a data-personalizavel="notificacoes.mostrar.botao_abrir_o_item_relacionado" href="{{ $url }}" data-lightbox class="rounded-pill bg-areia-clara px-4 py-2 hover:bg-acento-suave">Abrir o item relacionado</a>
            @endif

            @if ($naoLida)
                <form method="POST" action="{{ route('notificacoes.lida', $notificacao->id) }}">
                    @csrf
                    <input type="hidden" name="seguir" value="1">
                    <button data-personalizavel="notificacoes.mostrar.botao_marcar_como_lida" type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Marcar como lida</button>
                </form>
            @endif

            @if ($arquivada)
                <form method="POST" action="{{ route('notificacoes.desarquivar', $notificacao->id) }}">
                    @csrf
                    <button data-personalizavel="notificacoes.mostrar.botao_voltar_a_caixa" type="submit" class="rounded-pill bg-areia-clara px-4 py-2 hover:bg-acento-suave">Voltar à caixa</button>
                </form>
            @else
                <form method="POST" action="{{ route('notificacoes.arquivar', $notificacao->id) }}">
                    @csrf
                    <button data-personalizavel="notificacoes.mostrar.botao_arquivar" type="submit" class="rounded-pill bg-areia-clara px-4 py-2 hover:bg-acento-suave">Arquivar</button>
                </form>
            @endif
        </div>
    </article>
</x-layouts.app>
