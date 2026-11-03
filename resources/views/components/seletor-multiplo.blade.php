{{-- Seleção múltipla com busca (combobox): digita-se para filtrar, clica-se para escolher, e cada escolha vira uma etiqueta removível. --}}
{{-- $opcoes: lista de ['id' => int, 'nome' => string]. $selecionados: lista de ids. $nome: nome do campo (envia nome[]). --}}
@props(['nome', 'rotulo', 'opcoes', 'selecionados' => []])

<div
    x-data="{
        opcoes: @js(collect($opcoes)->values()->all()),
        selecionados: @js(array_values(array_map('intval', (array) $selecionados))),
        busca: '',
        aberto: false,
        ativo: 0,
        get filtradas() {
            const termo = this.busca.trim().toLowerCase();
            return this.opcoes.filter(o => ! this.selecionados.includes(o.id) && (termo === '' || o.nome.toLowerCase().includes(termo)));
        },
        nomeDe(id) { return this.opcoes.find(o => o.id === id)?.nome ?? ''; },
        adicionar(id) { if (! this.selecionados.includes(id)) { this.selecionados.push(id); } this.busca = ''; this.ativo = 0; this.$refs.busca.focus(); },
        remover(id) { this.selecionados = this.selecionados.filter(s => s !== id); },
        escolherAtivo() { const opcao = this.filtradas[this.ativo]; if (opcao) { this.adicionar(opcao.id); } },
    }"
    @click.outside="aberto = false"
    class="relative"
>
    <label :for="'{{ $nome }}-busca'" class="mb-1 block text-base font-medium">{{ $rotulo }}</label>

    <template x-for="id in selecionados" :key="id">
        <input type="hidden" name="{{ $nome }}[]" :value="id">
    </template>

    <div class="flex min-h-11 flex-wrap items-center gap-2 rounded-card bg-superficie px-2 py-2 ring-1 ring-borda focus-within:ring-2 focus-within:ring-acento-texto">
        <template x-for="id in selecionados" :key="'chip-' + id">
            <span class="inline-flex items-center gap-1 rounded-pill bg-acento-suave py-1 pl-3 pr-1 text-base text-acento-forte">
                <span x-text="nomeDe(id)"></span>
                <button type="button" @click="remover(id)" class="rounded-pill p-0.5 hover:opacity-80" :aria-label="'Retirar ' + nomeDe(id)" title="Retirar">
                    <span aria-hidden="true">×</span>
                </button>
            </span>
        </template>

        <input
            id="{{ $nome }}-busca"
            x-ref="busca"
            type="text"
            role="combobox"
            autocomplete="off"
            :aria-expanded="aberto"
            aria-autocomplete="list"
            x-model="busca"
            @focus="aberto = true"
            @input="aberto = true; ativo = 0"
            @keydown.arrow-down.prevent="aberto = true; ativo = Math.min(ativo + 1, filtradas.length - 1)"
            @keydown.arrow-up.prevent="ativo = Math.max(ativo - 1, 0)"
            @keydown.enter.prevent="escolherAtivo()"
            @keydown.escape.stop="aberto = false"
            @keydown.backspace="busca === '' && selecionados.length && remover(selecionados[selecionados.length - 1])"
            placeholder="Digite para buscar"
            class="min-w-40 flex-1 bg-transparent px-1 py-1 text-base outline-none"
        >
    </div>

    <ul x-show="aberto && filtradas.length" x-cloak role="listbox" class="absolute z-20 mt-2 max-h-64 w-full overflow-y-auto rounded-card bg-superficie p-1 shadow-suave ring-1 ring-borda">
        <template x-for="(opcao, indice) in filtradas" :key="opcao.id">
            <li role="option" :aria-selected="indice === ativo" @mousedown.prevent="adicionar(opcao.id)" @mouseenter="ativo = indice"
                :class="indice === ativo ? 'bg-acento-suave text-acento-forte' : 'text-texto'"
                class="cursor-pointer rounded-pill px-3 py-1 text-base">
                <span x-text="opcao.nome"></span>
            </li>
        </template>
    </ul>

    <p x-show="aberto && ! filtradas.length && busca.trim() !== ''" x-cloak class="absolute z-20 mt-2 w-full rounded-card bg-superficie px-3 py-2 text-base text-texto-secundario shadow-suave ring-1 ring-borda">
        Nenhum resultado para "<span x-text="busca"></span>".
    </p>
</div>
