{{-- Janela sobre a página para os formulários de criação. Abre pelo módulo resources/js/lightbox.js. --}}
<div
    x-cloak
    x-show="$store.lightbox.url"
    x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center bg-areia/70 p-4 backdrop-blur-sm print:hidden"
    @click.self="$store.lightbox.fechar()"
    @keydown.escape.window="$store.lightbox.fechar()"
    role="dialog"
    aria-modal="true"
    aria-label="Formulário"
>
    <div class="flex h-[min(46rem,calc(100vh-2rem))] w-full max-w-4xl flex-col overflow-hidden rounded-card bg-superficie shadow-suave ring-1 ring-borda">
        {{-- Cabeçalho da janela: título à esquerda (data-lightbox-titulo do link) e o X à direita. --}}
        <div class="flex items-center gap-3 border-b border-borda px-3 py-2">
            <h2 class="min-w-0 flex-1 truncate text-base font-semibold text-titulo" x-text="$store.lightbox.titulo ?? ''"></h2>
            <button type="button" @click="$store.lightbox.fechar()" class="shrink-0 rounded-pill p-1.5 text-texto-secundario hover:bg-areia-clara hover:text-titulo" aria-label="Fechar">
                <x-icone nome="cancelar" pequeno />
            </button>
        </div>

        <template x-if="$store.lightbox.url">
            <iframe :src="$store.lightbox.url" x-on:load="$store.lightbox.aoCarregar($el)" title="Formulário" class="h-full w-full flex-1 border-0 bg-superficie"></iframe>
        </template>
    </div>
</div>
