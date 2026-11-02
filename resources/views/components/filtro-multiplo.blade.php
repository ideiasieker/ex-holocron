{{-- Filtro com marcação múltipla: uma opção, duas ou mais ao mesmo tempo. Envia "nome[]" pela URL. --}}
@props(['rotulo', 'nome', 'opcoes', 'selecionadas' => []])

@php
    $total = count($opcoes);
    $marcadas = count($selecionadas);
    $resumo = match (true) {
        $marcadas === 0 => 'todos',
        $marcadas === $total => 'todos',
        $marcadas === 1 => $opcoes[$selecionadas[0]] ?? $selecionadas[0],
        default => $marcadas.' selecionados',
    };
@endphp

<div>
    <span class="mb-1 block text-base font-medium">{{ $rotulo }}</span>
    <details class="relative">
        <summary class="cursor-pointer list-none rounded-pill bg-areia-clara px-3 py-2 text-base">{{ $rotulo }}: {{ $resumo }}</summary>
        <div class="absolute z-10 mt-2 w-60 space-y-2 rounded-card bg-superficie p-3 text-base shadow-suave">
            @foreach ($opcoes as $valor => $texto)
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="{{ $nome }}[]" value="{{ $valor }}" @checked(in_array((string) $valor, array_map('strval', $selecionadas), true)) @change="$root.submit()" class="accent-acento-forte">
                    {{ $texto }}
                </label>
            @endforeach
        </div>
    </details>
</div>
