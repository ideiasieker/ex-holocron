<x-layouts.app titulo="Arquivo">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="flex-1 font-semibold text-titulo">📄 {{ $arquivo['name'] }}</h2>
        @php
            $programa = match (mb_strtolower(pathinfo((string) $arquivo['name'], PATHINFO_EXTENSION))) {
                'doc', 'docx', 'docm', 'dot', 'dotx', 'rtf' => 'ms-word',
                'xls', 'xlsx', 'xlsm', 'xlsb' => 'ms-excel',
                'ppt', 'pptx', 'pptm' => 'ms-powerpoint',
                default => null,
            };
        @endphp
        @if ($programa && ! empty($arquivo['webUrl']) && ! config('services.microsoft.somente_leitura') && auth()->user()->can('documentos.editar'))
            {{-- Salvam no mesmo arquivo do OneDrive; as versões ficam lá. --}}
            <a href="{{ $arquivo['webUrl'] }}" target="_blank" rel="noopener" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar online</a>
            <a href="{{ $programa }}:ofe|u|{{ $arquivo['webUrl'] }}" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar no computador</a>
        @endif
        <a href="{{ route('arquivos.baixar', [...$contexto, 'item' => $arquivo['id']]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="baixar" pequeno class="inline align-[-0.15em]" /> Baixar</a>
        <a href="{{ route('arquivos.versoes', [...$contexto, 'item' => $arquivo['id'], 'pasta' => request('pasta')]) }}" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave">Versões</a>
        <a href="{{ $voltar }}" class="rounded-pill bg-areia-clara px-4 py-2 text-base  hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à pasta</a>
    </div>

    @if ($erro)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">{{ $erro }}</p>
    @else
        {{-- A Microsoft bloqueia o visualizador dentro de outra página (iframe), então ele abre numa aba própria, logada no Microsoft 365. --}}
        <div class="flex flex-col items-start gap-4 rounded-card bg-superficie p-6 shadow-suave">
            <p class="text-base text-texto-secundario">O visualizador do OneDrive abre numa nova aba, porque o navegador não carrega dentro do Holocron.</p>
            <a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Visualizar online</a>
        </div>
    @endif
</x-layouts.app>
