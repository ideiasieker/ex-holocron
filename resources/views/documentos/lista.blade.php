<x-layouts.app :titulo="$titulo">
    <p class="mb-4 max-w-3xl text-sm text-texto-secundario">{{ $titulo }} encontrados pelo nome do arquivo nas pastas do OneDrive que você vê. Para um arquivo aparecer aqui, o nome precisa ter "{{ $titulo === 'Contratos' ? 'contrato' : 'procuração' }}".</p>

    @if (! $conectado)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado.</p>
    @else
        <section class="rounded-card bg-superficie p-4 shadow-suave">
            @if ($erro)<p class="mb-3 text-sm text-red-700">{{ $erro }}</p>@endif
            <ul class="space-y-1 text-sm">
                @forelse ($arquivos as $arquivo)
                    <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                        <a href="{{ route('arquivos.abrir', ['item' => $arquivo['id'], 'pasta' => $arquivo['parentReference']['id'] ?? null]) }}" class="min-w-64 flex-1 hover:underline">📄 {{ $arquivo['name'] }}</a>
                        <span class="text-xs text-texto-secundario">{{ \Illuminate\Support\Str::afterLast((string) ($arquivo['parentReference']['path'] ?? ''), '/') }}</span>
                        <span class="w-36 text-xs text-texto-secundario">{{ isset($arquivo['lastModifiedDateTime']) ? \Illuminate\Support\Carbon::parse($arquivo['lastModifiedDateTime'])->timezone('America/Sao_Paulo')->format('d/m/Y H:i') : '' }}</span>
                        <a href="{{ route('arquivos.index', ['pasta' => $arquivo['parentReference']['id'] ?? null]) }}" class="text-xs text-acento-forte hover:underline">Abrir a pasta</a>
                    </li>
                @empty
                    <li class="px-3 text-texto-suave">Nenhum arquivo encontrado.</li>
                @endforelse
            </ul>
        </section>
    @endif
</x-layouts.app>
