{{-- Lista de partes: uma linha por pessoa, combobox com busca e texto livre. Texto sem contato vira contato novo. --}}
@props(['nome', 'novos', 'rotulo', 'url', 'iniciais' => [], 'tipoNovo' => 'Cliente', 'ajuda' => null])

<div class="mb-4" x-data="campoPartes(@js($url), @js($iniciais))" @click.outside="linhas.forEach(l => l.aberto = false)">
    <span class="mb-1 block text-base font-medium">{{ $rotulo }}</span>

    <template x-for="(linha, indice) in linhas" :key="indice">
        <div class="mb-2 flex items-start gap-2">
            <div class="relative flex-1">
                <input type="hidden" name="{{ $nome }}[]" :value="linha.id ?? ''" :disabled="linha.id === null">
                <input type="hidden" name="{{ $novos }}[]" :value="linha.termo.trim()" :disabled="linha.id !== null || linha.termo.trim() === ''">

                <input
                    type="text"
                    x-model="linha.termo"
                    @input.debounce.300ms="digitar(linha)"
                    @keydown.escape="linha.aberto = false"
                    autocomplete="off"
                    placeholder="Digite o nome; se não existir, será criado como {{ $tipoNovo }}"
                    class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
                    :aria-label="'{{ $rotulo }} ' + (indice + 1)"
                >
                <span x-show="linha.carregando" class="absolute right-3 top-2 text-base text-texto-suave">buscando…</span>

                <ul x-show="linha.aberto" x-cloak class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-card bg-superficie p-1 shadow-suave">
                    <template x-for="item in linha.resultados" :key="item.id">
                        <li>
                            <button type="button" class="block w-full rounded-pill px-3 py-2 text-left text-base hover:bg-acento-suave" @click="escolher(linha, item)">
                                <span x-text="item.nome"></span>
                                <span class="block text-base text-texto-secundario" x-text="item.detalhe"></span>
                            </button>
                        </li>
                    </template>
                    <li x-show="linha.resultados.length === 0 && linha.termo.trim().length >= 2 && ! linha.carregando" class="px-3 py-2 text-base text-texto-secundario">
                        Nenhum contato com esse nome. Ao salvar, será criado como {{ $tipoNovo }}.
                    </li>
                </ul>
            </div>

            <button type="button" x-show="linhas.length > 1" @click="remover(indice)" class="rounded-pill px-3 py-2 text-base text-texto-secundario hover:bg-areia-clara" aria-label="Remover">Remover</button>
        </div>
    </template>

    <button type="button" @click="adicionar()" class="text-base text-acento-forte hover:underline">+ Adicionar</button>

    @if ($ajuda)
        <p class="mt-1 text-base text-texto-secundario">{{ $ajuda }}</p>
    @endif
</div>
