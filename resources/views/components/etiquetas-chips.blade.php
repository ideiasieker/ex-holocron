{{-- Etiquetas para exibição. --}}
@props(['etiquetas'])

@if ($etiquetas->isNotEmpty())
    <span {{ $attributes->merge(['class' => 'inline-flex flex-wrap gap-1']) }}>
        @foreach ($etiquetas as $etiqueta)
            <span class="rounded-pill bg-acento-suave px-2 text-xs text-acento-forte">{{ $etiqueta->nome }}</span>
        @endforeach
    </span>
@endif
