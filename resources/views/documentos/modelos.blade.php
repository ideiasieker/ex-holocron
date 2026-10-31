<x-layouts.app titulo="Modelos">
    <p class="mb-4 max-w-3xl text-sm text-texto-secundario">Modelos de documentos (.docx) do escritório, na pasta DOCUMENTOS › MODELOS do OneDrive. Edite no Office (online ou no computador); o OneDrive guarda as versões. Área só dos administradores.</p>

    @if (! $conectado)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado.</p>
    @elseif ($erro)
        <p class="rounded-card bg-superficie p-6 text-sm text-red-700 shadow-suave">{{ $erro }}</p>
    @elseif (! $pasta)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">A pasta DOCUMENTOS › MODELOS ainda não existe na raiz. Crie em Arquivos (DOCUMENTOS › + Nova pasta "MODELOS") e ela aparece aqui.</p>
    @else
        <a href="{{ route('arquivos.index', ['pasta' => $pasta['id']]) }}" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Abrir a pasta de modelos</a>
    @endif
</x-layouts.app>
