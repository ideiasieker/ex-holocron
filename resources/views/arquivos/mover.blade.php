<x-layouts.app titulo="Mover">
    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <p class="mb-1 text-sm text-texto-secundario">Movendo</p>
        <h2 class="mb-4 font-semibold text-titulo">{{ isset($arquivo['folder']) ? '📁' : '📄' }} {{ $arquivo['name'] }}</h2>

        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-card bg-areia-clara p-4">
            <p class="flex-1 text-sm">Destino: <span class="font-medium">📁 {{ trim(\Illuminate\Support\Str::after((string) ($atual['parentReference']['path'] ?? ''), 'root:').'/'.($atual['name'] ?? ''), '/') }}</span></p>
            @if ($atual['id'] !== $base)
                <a href="{{ route('arquivos.destino', [...$contexto, 'item' => $arquivo['id'], 'pasta' => $origem, 'destino' => $atual['parentReference']['id'] ?? $base]) }}" class="text-sm text-acento-forte hover:underline">‹ Voltar uma pasta</a>
            @endif
            <form method="POST" action="{{ route('arquivos.mover', $contexto) }}">
                @csrf
                <input type="hidden" name="item" value="{{ $arquivo['id'] }}">
                <input type="hidden" name="destino" value="{{ $atual['id'] }}">
                <input type="hidden" name="pasta" value="{{ $origem }}">
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Mover para esta pasta</button>
            </form>
        </div>

        <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($pastas as $pasta)
                <li><a href="{{ route('arquivos.destino', [...$contexto, 'item' => $arquivo['id'], 'pasta' => $origem, 'destino' => $pasta['id']]) }}" class="block rounded-pill bg-areia-clara px-4 py-2 text-sm hover:bg-acento-suave">📁 {{ $pasta['name'] }}</a></li>
            @empty
                <li class="text-sm text-texto-suave">Sem subpastas aqui.</li>
            @endforelse
        </ul>

        <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $origem]) }}" class="mt-6 inline-block text-sm text-acento-forte hover:underline">Cancelar</a>
    </section>
</x-layouts.app>
