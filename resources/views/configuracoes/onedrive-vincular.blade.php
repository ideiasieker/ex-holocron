<x-layouts.app titulo="Clientes antigos e pastas">
    <p class="mb-6 max-w-3xl text-texto-secundario">
        Clientes ainda sem pasta no Holocron e as pastas do OneDrive com os códigos dos processos deles (ex.: R019, D185, DFF049, N137). Marque as que são do cliente e escolha a atual; as outras ficam como anteriores. Nada é criado, movido ou apagado no OneDrive.
    </p>

    @if (! $pronto)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado, com a raiz e as pastas das áreas.</p>
    @else
        @if ($erro)
            <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700">{{ $erro }}</p>
        @endif

        <div class="mb-4 flex flex-wrap items-end gap-4">
            <p class="text-base">{{ $totalPastas }} pastas com código no OneDrive · {{ $clientes->total() }} clientes sem pasta</p>
            <a href="{{ route('configuracoes.onedrive.vincular', [...request()->only('q'), 'renovar' => 1]) }}" class="text-base text-acento-forte hover:underline">Ler o OneDrive de novo</a>
            <form method="GET" action="{{ route('configuracoes.onedrive.vincular') }}" class="ml-auto">
                <input name="q" value="{{ $termo }}" placeholder="Buscar cliente" aria-label="Buscar cliente" class="rounded-pill bg-superficie px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
            </form>
        </div>

        <form method="POST" action="{{ route('configuracoes.onedrive.vincular.associar', request()->only('q', 'page')) }}">
            @csrf
            <section class="space-y-2">
                @forelse ($clientes as $cliente)
                    @php $doCliente = $sugestoes[$cliente->id] ?? []; @endphp
                    <article class="flex flex-wrap items-start gap-4 rounded-card bg-superficie p-4 shadow-suave">
                        <div class="min-w-64 flex-1">
                            <a href="{{ route('contatos.show', $cliente) }}" class="font-medium text-acento-forte hover:underline">{{ $cliente->nome }}</a>
                            <p class="text-base text-texto-secundario">Códigos: {{ implode(', ', $codigos[$cliente->id] ?? []) ?: 'nenhum' }}</p>
                        </div>
                        <div class="flex-1 space-y-1 text-base">
                            @forelse ($doCliente as $posicao => $pasta)
                                <div class="flex flex-wrap items-center gap-3">
                                    <label class="inline-flex items-center gap-2">
                                        <input type="checkbox" name="pastas[{{ $cliente->id }}][]" value="{{ $pasta['id'] }}" checked class="accent-acento">
                                        📁 {{ $pasta['nome'] }}
                                    </label>
                                    <span class="text-base text-texto-secundario">{{ $pasta['onde'] }}</span>
                                    <label class="ml-auto inline-flex items-center gap-1 text-base">
                                        <input type="radio" name="atual[{{ $cliente->id }}]" value="{{ $pasta['id'] }}" @checked($posicao === 0) class="accent-acento"> atual
                                    </label>
                                </div>
                            @empty
                                <p class="text-texto-suave">Nenhuma pasta com esses códigos. Associe pela aba Documentos do cliente.</p>
                            @endforelse
                        </div>
                    </article>
                @empty
                    <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Todos os clientes já têm pasta.</p>
                @endforelse
            </section>

            @if ($sugestoes->filter()->isNotEmpty())
                <div class="sticky bottom-4 mt-4 flex justify-end">
                    <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo shadow-suave hover:bg-acento-texto">Associar as pastas marcadas desta página</button>
                </div>
            @endif
        </form>

        <div class="mt-6">{{ $clientes->links() }}</div>
    @endif
</x-layouts.app>
