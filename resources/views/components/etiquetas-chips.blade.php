{{-- Etiquetas para exibição, cada uma na sua cor (como no Astrea). --}}
@props(['etiquetas'])

@if ($etiquetas->isNotEmpty())
    <span {{ $attributes->merge(['class' => 'inline-flex flex-wrap gap-1 align-middle']) }}>
        @foreach ($etiquetas as $etiqueta)
            <span class="rounded-pill px-2 py-0.5 text-[calc(1rem_-_4px)] font-bold" style="background-color: {{ $etiqueta->cor ?: \App\Models\Etiqueta::COR_PADRAO }}; color: {{ $etiqueta->corDoTexto() }}">{{ $etiqueta->nome }}</span>
        @endforeach
    </span>
@endif
