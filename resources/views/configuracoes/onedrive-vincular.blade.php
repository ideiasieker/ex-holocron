<x-layouts.app titulo="Clientes antigos e pastas">
    <p class="mb-6 max-w-3xl text-texto-secundario">
        Clientes sem pasta no Holocron e as pastas que já existem no OneDrive, com a sugestão pelo código ou pelo nome. O vínculo fica desligado até a importação do sistema antigo; aí as conexões são feitas sem duplicar pastas.
    </p>

    @if (! $pronto)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado, com a raiz e as pastas das áreas.</p>
    @else
        @if ($erro)
            <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700">{{ $erro }}</p>
        @endif

        <div class="mb-4 flex flex-wrap items-end gap-4">
            <p class="text-sm">{{ $totalPastas }} pastas de clientes nas áreas · {{ $pastasLivres }} ainda sem vínculo · {{ $clientes->total() }} clientes sem pasta</p>
            <form method="GET" action="{{ route('configuracoes.onedrive.vincular') }}" class="ml-auto">
                <input name="q" value="{{ $termo }}" placeholder="Buscar cliente" aria-label="Buscar cliente" class="rounded-pill bg-superficie px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto">
            </form>
        </div>

        <section class="space-y-2">
            @forelse ($clientes as $cliente)
                @php $doCliente = $sugestoes[$cliente->id] ?? []; @endphp
                <article class="flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave">
                    <div class="min-w-64 flex-1">
                        <a href="{{ route('contatos.show', $cliente) }}" class="font-medium text-acento-forte hover:underline">{{ $cliente->nome }}</a>
                        @if ($cliente->codigo_pasta)
                            <span class="text-xs text-texto-secundario">· {{ $cliente->codigo_pasta }}</span>
                        @endif
                    </div>
                    <div class="flex-1 text-sm">
                        @forelse (array_slice($doCliente, 0, 3) as $pasta)
                            <p>📁 {{ $pasta['nome'] }} <span class="text-xs text-texto-secundario">· {{ $pasta['area'] }}</span></p>
                        @empty
                            <p class="text-texto-suave">Nenhuma pasta parecida encontrada.</p>
                        @endforelse
                    </div>
                    <button type="button" disabled class="cursor-not-allowed rounded-pill bg-areia-clara px-4 py-2 text-sm text-texto-suave" title="Depois da importação do sistema antigo">Vincular (em breve)</button>
                </article>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Todos os clientes já têm pasta.</p>
            @endforelse
        </section>

        <div class="mt-6">{{ $clientes->links() }}</div>
    @endif
</x-layouts.app>
