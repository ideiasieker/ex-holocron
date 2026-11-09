{{-- Campo de busca com lista (digitar filtra, escolher aplica). $opcoes: lista de ['value' => ..., 'label' => ...]. --}}
@props(['name', 'id', 'label', 'opcoes' => [], 'valor' => '', 'placeholder' => 'Digite para buscar', 'vazio' => null, 'obrigatorio' => false])
@php
    $todas = $vazio !== null ? [['value' => '', 'label' => $vazio], ...$opcoes] : $opcoes;
@endphp
<div x-data="combobox(@js($todas), @js((string) $valor))" x-init="init()" class="relative" @click.outside="fechar()">
    <label for="{{ $id }}" class="mb-1 block text-base font-medium">{{ $label }}</label>
    <input id="{{ $id }}" type="text" role="combobox" autocomplete="off" x-model="texto" @focus="abrir()" @input="aberto = true; destaque = 0" @keydown="teclar($event)"
           :aria-expanded="aberto" aria-controls="{{ $id }}-lista" placeholder="{{ $placeholder }}" @if ($obrigatorio) aria-required="true" @endif
           class="w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
    <input type="hidden" name="{{ $name }}" x-bind:value="valor">
    <ul id="{{ $id }}-lista" x-show="aberto" x-cloak role="listbox" class="absolute z-30 mt-1 max-h-60 w-full overflow-auto rounded-card bg-superficie p-1 shadow-suave">
        <template x-for="(opcao, indice) in filtradas()" :key="opcao.value + '-' + indice">
            <li role="option" :aria-selected="opcao.value === valor" @mousedown.prevent="escolher(opcao)" @mouseenter="destaque = indice"
                :class="indice === destaque ? 'bg-acento-suave' : ''" class="cursor-pointer rounded-pill px-3 py-1 text-base text-titulo" x-text="opcao.label"></li>
        </template>
        <li x-show="filtradas().length === 0" class="px-3 py-1 text-base text-texto-secundario">Nenhum resultado</li>
    </ul>
</div>
