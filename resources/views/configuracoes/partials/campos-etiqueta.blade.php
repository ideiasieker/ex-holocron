{{-- Campos próprios da etiqueta: tipo e "Mostrar em" (como no Astrea). Sem marcação, vale para todos. --}}
@php
    $tipoAtual = old('tipo', $etiqueta?->tipo?->value ?? 'geral');
    $mostrarEmAtual = old('mostrar_em', $etiqueta?->mostrar_em ?? []);
@endphp

<div>
    <label for="tipo-{{ $chave }}" class="mb-1 block text-base font-medium">Tipo</label>
    <select id="tipo-{{ $chave }}" name="tipo" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        @foreach (\App\Enums\TipoEtiqueta::cases() as $tipo)
            <option value="{{ $tipo->value }}" @selected($tipoAtual === $tipo->value)>{{ $tipo->rotulo() }}</option>
        @endforeach
    </select>
</div>

<fieldset class="w-full">
    <legend class="mb-1 block text-base font-medium">Mostrar em <span class="font-normal text-texto-secundario">(sem marcação, vale para todos)</span></legend>
    <div class="flex flex-wrap gap-2">
        @foreach (\App\Enums\MostrarEtiquetaEm::cases() as $onde)
            <label class="flex cursor-pointer items-center gap-1.5 rounded-pill bg-areia-clara px-3 py-1 text-base">
                <input type="checkbox" name="mostrar_em[]" value="{{ $onde->value }}" @checked(in_array($onde->value, (array) $mostrarEmAtual, true)) class="accent-acento-forte">
                {{ $onde->rotulo() }}
            </label>
        @endforeach
    </div>
</fieldset>
