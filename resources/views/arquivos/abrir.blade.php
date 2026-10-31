<x-layouts.app titulo="Arquivo">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="flex-1 font-semibold text-titulo">📄 {{ $arquivo['name'] }}</h2>
        <a href="{{ route('arquivos.baixar', [...$contexto, 'item' => $arquivo['id']]) }}" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Baixar</a>
        <a href="{{ route('arquivos.versoes', [...$contexto, 'item' => $arquivo['id'], 'pasta' => request('pasta')]) }}" class="rounded-pill bg-superficie px-4 py-2 text-sm ring-1 ring-acento hover:bg-acento-suave">Versões</a>
        <a href="{{ $voltar }}" class="rounded-pill bg-superficie px-4 py-2 text-sm ring-1 ring-acento hover:bg-acento-suave">‹ Voltar à pasta</a>
    </div>

    @if ($erro)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">{{ $erro }}</p>
    @else
        {{-- Pré-visualização do OneDrive, dentro do Holocron. --}}
        <iframe src="{{ $url }}" title="{{ $arquivo['name'] }}" class="h-[75vh] w-full rounded-card bg-superficie shadow-suave" allowfullscreen></iframe>
    @endif
</x-layouts.app>
