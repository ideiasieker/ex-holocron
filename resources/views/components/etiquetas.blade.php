{{-- Etiquetas do registro: escolher as existentes ou criar novas, separadas por vírgula. --}}
@props(['selecionadas' => []])

@php
    $marcadas = array_map('intval', (array) old('etiquetas', $selecionadas));
    $todas = \App\Models\Etiqueta::ativas();
@endphp

<fieldset class="mb-4">
    <legend class="mb-1 block text-sm font-medium">Etiquetas</legend>
    @if ($todas->isNotEmpty())
        <div class="mb-2 flex flex-wrap gap-2">
            @foreach ($todas as $etiqueta)
                <label class="flex cursor-pointer items-center gap-1 rounded-pill bg-areia-clara px-3 py-1 text-xs has-[:checked]:bg-acento has-[:checked]:font-medium has-[:checked]:text-titulo">
                    <input type="checkbox" name="etiquetas[]" value="{{ $etiqueta->id }}" @checked(in_array($etiqueta->id, $marcadas, true)) class="sr-only">
                    {{ $etiqueta->nome }}
                </label>
            @endforeach
        </div>
    @endif
    <input name="etiquetas_novas" maxlength="300" value="{{ old('etiquetas_novas') }}" placeholder="Nova etiqueta (separe várias por vírgula)" aria-label="Novas etiquetas"
        class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto">
    @error('etiquetas_novas') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</fieldset>
