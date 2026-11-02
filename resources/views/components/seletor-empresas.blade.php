{{-- Lista de empresas em que a pessoa está marcada. A primeira é a principal. Envia empresas[] com os IDs. --}}
@props(['empresas' => collect()])

@php
    $iniciais = $empresas->map(fn ($empresa) => ['id' => $empresa->id, 'nome' => $empresa->nome])->values();

    if (old('empresas') !== null) {
        $ids = collect(old('empresas'))->filter()->map(fn ($id) => (int) $id)->values();
        $iniciais = \App\Models\Contato::query()->whereIn('id', $ids)->get(['id', 'nome'])
            ->sortBy(fn ($contato) => $ids->search($contato->id))
            ->map(fn ($contato) => ['id' => $contato->id, 'nome' => $contato->nome])
            ->values();
    }

    $url = route('contatos.buscar', ['tipo' => 'pj']);
@endphp

<div class="mb-4" x-data="seletorEmpresas(@js($url), @js($iniciais))" @click.outside="aberto = false">
    <label class="mb-1 block text-base font-medium" for="empresas-busca">Empresas em que está marcado</label>

    <template x-for="(empresa, indice) in empresas" :key="empresa.id">
        <div class="mb-2 flex items-center gap-2 rounded-pill bg-areia-clara px-3 py-2 text-base">
            <input type="hidden" name="empresas[]" :value="empresa.id">
            <span class="flex-1" x-text="empresa.nome"></span>
            <span x-show="indice === 0" class="text-base text-texto-secundario">principal</span>
            <button type="button" class="text-acento-forte hover:underline" @click="remover(empresa.id)"><x-icone nome="excluir" pequeno class="inline align-[-0.15em]" /> Remover</button>
        </div>
    </template>

    <div class="relative">
        <input
            id="empresas-busca"
            x-model="termo"
            @input.debounce.300ms="buscar()"
            @keydown.escape="aberto = false"
            autocomplete="off"
            placeholder="Adicionar empresa: digite ao menos 2 letras"
            class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
        >
        <span x-show="carregando" class="absolute right-3 top-2 text-base text-texto-suave">buscando…</span>

        <ul x-show="aberto" x-cloak class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-card bg-superficie p-1 shadow-suave">
            <template x-for="item in resultados" :key="item.id">
                <li>
                    <button type="button" class="block w-full rounded-pill px-3 py-2 text-left text-base hover:bg-acento-suave" @click="adicionar(item)">
                        <span x-text="item.nome"></span>
                        <span class="block text-base text-texto-secundario" x-text="item.detalhe"></span>
                    </button>
                </li>
            </template>
            <li x-show="resultados.length === 0" class="px-3 py-2 text-base text-texto-secundario">Nenhuma empresa encontrada.</li>
        </ul>
    </div>

    <p class="mt-1 text-base text-texto-secundario">A primeira da lista é a principal. Use só contatos cadastrados como pessoa jurídica.</p>

    @error('empresas')
        <p class="mt-1 text-base text-red-700">{{ $message }}</p>
    @enderror
    @error('empresas.*')
        <p class="mt-1 text-base text-red-700">{{ $message }}</p>
    @enderror
</div>
