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
        <div class="flex items-center justify-end border-b border-borda px-3 py-2">
            <button type="button" @click="$store.lightbox.fechar()" class="rounded-pill p-1.5 text-texto-secundario hover:bg-areia-clara hover:text-titulo" aria-label="Fechar">
                <x-icone nome="cancelar" pequeno />
            </button>
        </div>

        <template x-if="$store.lightbox.url">
            <iframe :src="$store.lightbox.url" x-on:load="$store.lightbox.aoCarregar($el)" title="Formulário" class="h-full w-full flex-1 border-0 bg-superficie"></iframe>
        </template>
    </div>
</div>
