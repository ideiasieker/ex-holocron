<x-layouts.app titulo="Busca">
    <div class="mb-6">
        <h1 class="text-xl font-semibold text-titulo">
            @if (mb_strlen($termo) >= 2)
                Resultados para “{{ $termo }}”
            @else
                Busca
            @endif
        </h1>
        @if (mb_strlen($termo) < 2)
            <p class="mt-1 text-base text-texto-secundario">Digite pelo menos 2 caracteres na busca do topo da tela.</p>
        @endif
    </div>

    {{-- Abas com contagem --}}
    <nav class="mb-4 flex flex-wrap gap-2 text-base" aria-label="Abas da busca">
        @foreach ($abas as $chave => $rotulo)
            <a
                href="{{ route('busca.resultados', ['q' => $termo, 'aba' => $chave]) }}"
                @class([
                    'rounded-pill px-3 py-1.5 hover:bg-acento-suave',
                    'bg-acento text-titulo font-semibold' => $abaAtual === $chave,
                    'bg-areia-clara text-titulo' => $abaAtual !== $chave,
                ])
                @if ($abaAtual === $chave) aria-current="page" @endif
            >
                {{ $rotulo }} <span class="text-texto-secundario">({{ $contagens[$chave] ?? 0 }})</span>
            </a>
        @endforeach
    </nav>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3 text-base">
        <p class="text-texto-secundario">
            {{ $linhas->total() }} {{ $linhas->total() === 1 ? 'resultado' : 'resultados' }}
        </p>

        <form method="GET" action="{{ route('busca.resultados') }}" class="flex items-center gap-2">
            <input type="hidden" name="q" value="{{ $termo }}">
            <input type="hidden" name="aba" value="{{ $abaAtual }}">
            <label for="por_pagina" class="text-texto-secundario">Itens por página</label>
            <select id="por_pagina" name="por_pagina" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-1.5 text-base outline-none">
                @foreach ($opcoesPorPagina as $opcao)
                    <option value="{{ $opcao }}" @selected($porPagina === $opcao)>{{ $opcao === 0 ? 'Todos' : $opcao }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="rounded-pill bg-acento px-3 py-1.5 text-base font-semibold">Aplicar</button></noscript>
        </form>
    </div>

    @isset($grupos)
        <div class="space-y-6">
            @forelse ($grupos as $grupo)
                <section class="rounded-card bg-superficie p-5 shadow-suave">
                    <h2 class="mb-4 text-lg font-semibold text-titulo"><a href="{{ $grupo['cliente']['url'] }}" class="hover:underline">{!! \App\Services\BuscaGlobal::destacar($grupo['cliente']['nome'], $termo) !!}</a></h2>
                    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                        @foreach ($grupo['secoes'] as $secao => $itens)
                            <div>
                                <h3 class="mb-2 text-base font-semibold text-texto-secundario">{{ $secao }} <span class="font-normal">({{ count($itens) }})</span></h3>
                                @forelse ($itens as $item)
                                    <p class="text-base"><a href="{{ $item['url'] }}" class="font-medium text-titulo hover:underline">{{ $item['titulo'] }}</a> <span class="text-texto-secundario">{{ $item['detalhe'] }}</span></p>
                                @empty
                                    <p class="text-base text-texto-suave">Nenhum.</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                </section>
            @empty
                <p class="rounded-card bg-superficie p-6 text-center text-texto-secundario">Nenhum cliente encontrado para esta busca.</p>
            @endforelse
        </div>
    @else
    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[32rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="whitespace-nowrap px-3 py-3 font-medium">Tipo</th>
                    <th scope="col" class="px-3 py-3 font-medium">Título</th>
                    <th scope="col" class="px-3 py-3 font-medium">Cliente</th>
                </tr>
            </thead>
            <tbody>
                @php($ultimoCliente = null)
                @forelse ($linhas as $linha)
                    @php($clienteDaLinha = $linha['cliente'] ?: 'Sem cliente')
                    @if ($clienteDaLinha !== $ultimoCliente)
                        <tr class="bg-areia-clara">
                            <td colspan="3" class="px-3 py-2 text-base font-semibold text-titulo">{{ $clienteDaLinha }}</td>
                        </tr>
                        @php($ultimoCliente = $clienteDaLinha)
                    @endif
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-3 py-3 text-texto-secundario">{{ $linha['tipo'] }}</td>
                        <td class="px-3 py-3">
                            <a href="{{ $linha['url'] }}" class="font-medium text-titulo hover:underline">{!! \App\Services\BuscaGlobal::destacar($linha['titulo'], $termo) !!}</a>
                        </td>
                        <td class="px-3 py-3">{!! \App\Services\BuscaGlobal::destacar($linha['cliente'], $termo) !!}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-3 py-6 text-center text-texto-secundario">
                            @if (mb_strlen($termo) < 2)
                                Nada para mostrar ainda.
                            @else
                                Nenhum resultado nesta aba.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @endisset

    @if ($linhas->hasPages())
        <div class="mt-4">
            {{ $linhas->links() }}
        </div>
    @endif
</x-layouts.app>
