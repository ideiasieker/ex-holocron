{{-- Mensagens em janela flutuante (botão no canto, como o chat de sites). Abre ao clicar; fecha pelo X, pela tecla Esc ou clicando fora. O conteúdo é a própria tela de Mensagens, em modo embed. --}}
<div
    class="fixed bottom-6 right-6 z-50 print:hidden"
    x-data="{ aberto: false, novas: {{ \Illuminate\Support\Facades\DB::table('mensagem_destinatario')->where('usuario_id', auth()->id())->whereNull('lida_em')->count() }}, aviso: null, avisoTimer: null }"
    x-init="if (window.Echo) { window.Echo.private('usuario.{{ auth()->id() }}').listen('.mensagem.recebida', (evento) => { if (! aberto) { novas++; } aviso = evento.remetente; clearTimeout(avisoTimer); avisoTimer = setTimeout(() => aviso = null, 6000); }); }"
    @click.outside="aberto = false"
    @keydown.escape.window="aberto = false"
>
    <div x-show="aviso" x-cloak x-transition class="absolute bottom-16 right-0 mb-2 whitespace-nowrap rounded-pill bg-superficie px-4 py-2 text-base shadow-suave ring-1 ring-acento-forte">
        Nova mensagem de <span class="font-semibold" x-text="aviso"></span>
    </div>

    <div
        x-cloak
        x-show="aberto"
        x-transition.opacity
        role="dialog"
        aria-label="Mensagens"
        class="absolute bottom-16 right-0 flex h-[min(34rem,calc(100vh-8rem))] w-[min(26rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-card bg-superficie shadow-suave ring-1 ring-borda"
    >
        <div class="flex items-center justify-between border-b border-borda px-4 py-3">
            <p class="text-base font-semibold text-titulo">Mensagens</p>
            <button type="button" @click="aberto = false" class="rounded-pill p-1.5 text-texto-secundario hover:bg-areia-clara hover:text-titulo" aria-label="Fechar mensagens">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>

        <template x-if="aberto">
            <iframe src="{{ route('mensagens.index', ['embed' => 1]) }}" title="Mensagens" class="h-full w-full flex-1 border-0 bg-superficie"></iframe>
        </template>
    </div>

    <button
        type="button"
        @click="aberto = ! aberto; if (aberto) { novas = 0; }"
        class="relative flex size-14 items-center justify-center rounded-full bg-superficie text-titulo shadow-suave hover:bg-acento-suave"
        :aria-expanded="aberto"
        aria-label="Abrir mensagens"
    >
        <span x-show="novas > 0" x-cloak class="absolute -right-1 -top-1 flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-xs font-semibold text-white" x-text="novas"></span>
        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
    </button>
</div>
