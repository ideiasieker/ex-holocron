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
            <a data-personalizavel="arquivos.abrir.botao_editar_online" href="{{ $arquivo['webUrl'] }}" target="_blank" rel="noopener" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar online</a>
            <a data-personalizavel="arquivos.abrir.botao_editar_no_computador" href="{{ $programa }}:ofe|u|{{ $arquivo['webUrl'] }}" class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar no computador</a>
        @endif
        <a data-personalizavel="arquivos.abrir.botao_baixar" href="{{ route('arquivos.baixar', [...$contexto, 'item' => $arquivo['id']]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="baixar" pequeno class="inline align-[-0.15em]" /> Baixar</a>
        <a data-personalizavel="arquivos.abrir.botao_versoes" href="{{ route('arquivos.versoes', [...$contexto, 'item' => $arquivo['id'], 'pasta' => request('pasta')]) }}" class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave">Versões</a>
        <a data-personalizavel="arquivos.abrir.botao_voltar_a_pasta" href="{{ $voltar }}" class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à pasta</a>
    </div>

    @if ($erro)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">{{ $erro }}</p>
    @else
        {{-- Pré-visualização do OneDrive, dentro do Holocron. --}}
        <iframe src="{{ $url }}" title="{{ $arquivo['name'] }}" class="h-[75vh] w-full rounded-card bg-superficie shadow-suave" allowfullscreen></iframe>
    @endif
</x-layouts.app>
