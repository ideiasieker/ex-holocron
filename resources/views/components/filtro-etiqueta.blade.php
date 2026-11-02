{{-- Filtro por etiqueta nas listas. Envia o formulário ao mudar. --}}
@props(['etiquetas', 'atual' => null])

@if ($etiquetas->isNotEmpty())
    <div>
        <label for="etiqueta" class="mb-1 block text-base font-medium">Etiqueta</label>
        <select id="etiqueta" name="etiqueta" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
            <option value="">Todas</option>
            @foreach ($etiquetas as $etiqueta)
                <option value="{{ $etiqueta->id }}" @selected((int) $atual === $etiqueta->id)>{{ $etiqueta->nome }}</option>
            @endforeach
        </select>
    </div>
@endif
