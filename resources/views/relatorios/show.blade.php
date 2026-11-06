<x-layouts.app :titulo="'Relatório: '.$titulo">
    <form method="GET" action="{{ route('relatorios.show', $chave) }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div><label for="de" class="mb-1 block text-base text-texto-secundario">De</label><input id="de" type="date" name="de" value="{{ $de->format('Y-m-d') }}" class="rounded-pill bg-superficie px-3 py-2 text-base outline-none"></div>
        <div><label for="ate" class="mb-1 block text-base text-texto-secundario">Até</label><input id="ate" type="date" name="ate" value="{{ $ate->format('Y-m-d') }}" class="rounded-pill bg-superficie px-3 py-2 text-base outline-none"></div>
        <button data-personalizavel="relatorios.show.botao_ver" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver</button>
        <div class="ml-auto flex flex-wrap gap-2">
            @foreach (['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF', 'docx' => 'Word', 'imprimir' => 'Imprimir'] as $formato => $rotulo)
                <a href="{{ route('relatorios.show', [$chave, 'de' => $de->format('Y-m-d'), 'ate' => $ate->format('Y-m-d'), 'formato' => $formato]) }}" @if ($formato === 'imprimir') target="_blank" title="Imprimir" aria-label="Imprimir" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave" @else class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave" @endif>@if ($formato === 'imprimir')<x-icone nome="imprimir" />@else{{ 'Exportar '.$rotulo }}@endif</a>
            @endforeach
        </div>
    </form>

    <div class="overflow-x-auto rounded-card bg-superficie p-4 shadow-suave">
        <table class="lista-cartoes w-full text-base">
            <thead>
                <tr class="text-left text-base text-texto-secundario">
                    @foreach ($colunas as $coluna)<th class="p-2">{{ $coluna }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($linhas as $linha)
                    <tr class="hover:bg-areia-clara">
                        @foreach ($linha as $valor)
                            <td @class(['p-2', 'text-right' => is_int($valor) || is_float($valor)])>{{ is_float($valor) ? number_format($valor, 2, ',', '.') : $valor }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($colunas) }}" class="p-2 text-texto-suave">Nada no período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
