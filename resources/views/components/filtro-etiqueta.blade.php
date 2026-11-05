{{-- Filtro por etiqueta nas listas. Envia o formulário ao mudar. --}}
{{-- icone: mostra só um botão com o ícone de etiqueta, que abre a lista (sem título). --}}
@props(['etiquetas', 'atual' => null, 'icone' => false])

@if ($etiquetas->isNotEmpty())
    @if ($icone)
        <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false" @keydown.escape.window="aberto = false">
            <button
                type="button"
                @click="aberto = ! aberto"
                :aria-expanded="aberto"
                aria-label="Filtrar por etiqueta"
                title="Etiquetas"
                class="inline-flex items-center rounded-pill bg-areia-clara px-3 py-2 text-base text-titulo hover:bg-acento-suave {{ $atual ? 'ring-2 ring-acento-texto' : '' }}"
            >
                <x-icone nome="etiqueta" pequeno />
            </button>

            <div x-show="aberto" x-cloak class="absolute right-0 z-20 mt-2 max-h-72 w-64 overflow-y-auto rounded-card bg-superficie p-2 shadow-suave ring-1 ring-borda">
                <label class="flex cursor-pointer items-center gap-2 rounded-pill px-3 py-1 text-base hover:bg-areia-clara">
                    <input type="radio" name="etiqueta" value="" @checked(! $atual) @change="$root.submit()" class="accent-acento-forte">
                    <span>Todas</span>
                </label>
                @foreach ($etiquetas as $etiqueta)
                    <label class="flex cursor-pointer items-center gap-2 rounded-pill px-3 py-1 text-base hover:bg-areia-clara">
                        <input type="radio" name="etiqueta" value="{{ $etiqueta->id }}" @checked((int) $atual === $etiqueta->id) @change="$root.submit()" class="accent-acento-forte">
                        <span class="rounded-pill px-2 py-0.5 font-bold" style="background-color: {{ $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO }}; color: {{ $etiqueta->corDoTexto() }}">{{ $etiqueta->nome }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @else
        <div>
            <label for="etiqueta" class="mb-1 block text-base font-medium">Etiqueta</label>
            <select id="etiqueta" name="etiqueta" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todas</option>
                @foreach ($etiquetas as $etiqueta)
                    <option value="{{ $etiqueta->id }}" style="background-color: {{ $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO }}; color: {{ $etiqueta->corDoTexto() }}" @selected((int) $atual === $etiqueta->id)>{{ $etiqueta->nome }}</option>
                @endforeach
            </select>
        </div>
    @endif
@endif
