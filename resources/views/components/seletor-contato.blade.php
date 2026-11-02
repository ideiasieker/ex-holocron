{{-- Seletor com busca. Por padrão busca contatos; com "url", busca outra lista (ex.: processos). --}}
@props(['nome', 'rotulo', 'contato' => null, 'tipo' => null, 'ajuda' => null, 'url' => null, 'vazio' => 'Nenhum contato encontrado.'])

@php
    $antigo = old($nome);
    $selecionado = $contato ? ['id' => $contato->id, 'nome' => $contato->nome] : null;

    if ($url === null && $antigo !== null && (int) $antigo !== $contato?->id) {
        $escolhido = \App\Models\Contato::query()->find($antigo);
        $selecionado = $escolhido ? ['id' => $escolhido->id, 'nome' => $escolhido->nome] : null;
    }

    $url ??= route('contatos.buscar', array_filter(['tipo' => $tipo]));
@endphp

<div class="mb-4" x-data="seletorContato(@js($url), @js($selecionado))" @click.outside="aberto = false">
    <label class="mb-1 block text-base font-medium" for="{{ $nome }}-busca">{{ $rotulo }}</label>
    <input type="hidden" name="{{ $nome }}" :value="selecionado ? selecionado.id : ''">

    <div x-show="selecionado" class="flex items-center gap-2 rounded-pill bg-areia-clara px-3 py-2 text-base">
        <span class="flex-1" x-text="selecionado?.nome"></span>
        <button type="button" class="text-acento-forte hover:underline" @click="limpar()">Trocar</button>
    </div>

    <div x-show="! selecionado" class="relative">
        <input
            id="{{ $nome }}-busca"
            x-model="termo"
            @input.debounce.300ms="buscar()"
            @keydown.escape="aberto = false"
            autocomplete="off"
            placeholder="Digite ao menos 2 letras"
            class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
        >
        <span x-show="carregando" class="absolute right-3 top-2 text-base text-texto-suave">buscando…</span>

        <ul x-show="aberto" x-cloak class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-card bg-superficie p-1 shadow-suave">
            <template x-for="item in resultados" :key="item.id">
                <li>
                    <button type="button" class="block w-full rounded-pill px-3 py-2 text-left text-base hover:bg-acento-suave" @click="escolher(item)">
                        <span x-text="item.nome"></span>
                        <span class="block text-base text-texto-secundario" x-text="item.detalhe"></span>
                    </button>
                </li>
            </template>
            <li x-show="resultados.length === 0" class="px-3 py-2 text-base text-texto-secundario">{{ $vazio }}</li>
        </ul>
    </div>

    @if ($ajuda)
        <p class="mt-1 text-base text-texto-secundario">{{ $ajuda }}</p>
    @endif

    @error($nome)
        <p class="mt-1 text-base text-red-700">{{ $message }}</p>
    @enderror
</div>
