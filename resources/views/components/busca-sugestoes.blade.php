{{-- Campo de busca com sugestões abaixo: digitar lista os valores; escolher um aplica o filtro; Enter exibe os resultados. --}}
@props(['modulo', 'valor' => ''])

<div class="relative min-w-0 flex-1" x-data="buscaSugestoes('{{ route('buscar.sugestoes', $modulo) }}', @js($valor))" @click.outside="aberto = false">
    <input {{ $attributes->merge(['type' => 'search', 'autocomplete' => 'off']) }} x-model="termo" @input="buscar()" @keydown.escape="aberto = false">
    <ul x-show="aberto" x-cloak class="absolute left-0 right-0 z-30 mt-1 max-h-72 overflow-y-auto rounded-card bg-superficie p-1 shadow-suave ring-1 ring-borda">
        <template x-for="sugestao in sugestoes" :key="sugestao.id">
            <li>
                <button type="button" @click="escolher(sugestao)" class="block w-full rounded-pill px-3 py-2 text-left text-base hover:bg-areia-clara">
                    <span class="block font-medium text-titulo" x-text="sugestao.nome"></span>
                    <span class="block text-texto-secundario" x-text="sugestao.detalhe"></span>
                </button>
            </li>
        </template>
    </ul>
</div>
