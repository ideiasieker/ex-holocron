<x-layouts.app titulo="Modelos">
    <p class="mb-4 max-w-3xl text-base text-texto-secundario">Modelos de documentos (.docx) do escritório, na pasta escolhida em Configurações › Integrações › OneDrive (sem escolha, DOCUMENTOS › MODELOS). Edite no Office (online ou no computador); o OneDrive guarda as versões. Área só dos administradores.</p>

    @if (! $conectado)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado.</p>
    @elseif ($erro)
        <p class="rounded-card bg-superficie p-6 text-base text-red-700 shadow-suave">{{ $erro }}</p>
    @elseif (! $pasta)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">A pasta de modelos ainda não foi escolhida. Escolha em Configurações › Integrações › OneDrive ("Escolher a pasta de modelos").</p>
    @else
        <a href="{{ route('arquivos.index', ['pasta' => $pasta['id']]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Abrir a pasta de modelos</a>
    @endif
</x-layouts.app>
