{{-- Botões de exportação da lista atual: mantém os filtros da URL e exporta todos os registros filtrados. --}}
@props(['imprimir' => true])
@php
    // Formato => [rótulo para leitores de tela e dica, ícone].
    $formatos = [
        'csv' => ['Exportar em CSV', 'planilha'],
        'xlsx' => ['Exportar em Excel', 'planilha'],
        'pdf' => ['Exportar em PDF', 'pdf'],
        'docx' => ['Exportar em Word', 'documento'],
        'imprimir' => ['Imprimir lista', 'imprimir'],
    ];
@endphp
<div class="flex flex-wrap items-center gap-2 text-base print:hidden">
    @foreach (array_filter($formatos, fn ($dados, $formato) => $formato !== 'imprimir' || $imprimir, ARRAY_FILTER_USE_BOTH) as $formato => [$rotulo, $icone])
        <a href="{{ request()->fullUrlWithQuery(['formato' => $formato, 'page' => null]) }}" @if ($formato === 'imprimir') target="_blank" @endif
            title="{{ $rotulo }}" aria-label="{{ $rotulo }}"
            class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave">
            <x-icone :nome="$icone" />
        </a>
    @endforeach
</div>
