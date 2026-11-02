{{-- Botões de exportação da lista atual: mantém os filtros da URL e exporta todos os registros filtrados. --}}
@props(['imprimir' => true])
<div class="flex flex-wrap items-center gap-2 text-sm print:hidden">
    @foreach (array_filter(['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF', 'docx' => 'Word', 'imprimir' => 'Imprimir'], fn ($rotulo, $formato) => $formato !== 'imprimir' || $imprimir, ARRAY_FILTER_USE_BOTH) as $formato => $rotulo)
        <a href="{{ request()->fullUrlWithQuery(['formato' => $formato, 'page' => null]) }}" @if ($formato === 'imprimir') target="_blank" @endif
            class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-titulo hover:bg-acento-suave">{{ $formato === 'imprimir' ? 'Imprimir lista' : 'Exportar '.$rotulo }}</a>
    @endforeach
</div>
