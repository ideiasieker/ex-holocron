@php
    $rotaLista = $apenasClientes ? 'clientes.index' : 'contatos.index';
    $definicoes = \App\Http\Controllers\ContatoController::colunasDaLista();
    $colunasEscolhidas = $apenasClientes ? array_values(array_diff($colunas, ['perfil'])) : $colunas;
@endphp

<x-layouts.app :titulo="$apenasClientes ? 'Clientes' : 'Contatos'">
    {{-- Busca contínua (especificação 8.8): recarrega a página 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route($rotaLista) }}"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave print:hidden"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
    >
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Nome, CPF, CNPJ, e-mail ou telefone"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="tipo" class="mb-1 block text-base font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todos</option>
                <option value="pf" @selected(($filtros['tipo'] ?? '') === 'pf')>Pessoa Física</option>
                <option value="pj" @selected(($filtros['tipo'] ?? '') === 'pj')>Pessoa Jurídica</option>
            </select>
        </div>

        @unless ($apenasClientes)
            <div>
                <label for="perfil" class="mb-1 block text-base font-medium">Perfil</label>
                <select id="perfil" name="perfil" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                    <option value="">Todos</option>
                    <option value="contato" @selected(($filtros['perfil'] ?? '') === 'contato')>Contato</option>
                    <option value="cliente" @selected(($filtros['perfil'] ?? '') === 'cliente')>Cliente</option>
                </select>
            </div>
        @endunless

        <div>
            <label for="situacao" class="mb-1 block text-base font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="ativos" @selected(($filtros['situacao'] ?? 'ativos') === 'ativos')>Ativos</option>
                <option value="inativos" @selected(($filtros['situacao'] ?? '') === 'inativos')>Inativos</option>
                <option value="todos" @selected(($filtros['situacao'] ?? '') === 'todos')>Todos</option>
            </select>
        </div>


        {{-- Colunas exibidas na lista: marcação múltipla, salva na própria URL. --}}
        <div>
            <span class="mb-1 block text-base font-medium">Colunas</span>
            <details class="relative">
                <summary class="cursor-pointer list-none rounded-pill bg-areia-clara px-3 py-2 text-base">{{ count($colunasEscolhidas) }} exibida(s)</summary>
                <div class="absolute z-10 mt-2 w-56 space-y-2 rounded-card bg-superficie p-3 text-base shadow-suave">
                    @foreach ($definicoes as $chave => [$rotulo])
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="colunas[]" value="{{ $chave }}" @checked(in_array($chave, $colunasEscolhidas, true)) @change="$root.submit()" class="accent-acento-forte">
                            {{ $rotulo }}
                        </label>
                    @endforeach
                </div>
            </details>
        </div>

        <noscript><button data-personalizavel="contatos.lista.botao_buscar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
    </form>

    {{-- Índice alfabético (como no Astrea). Mantém os outros filtros. --}}
    @php $letraAtual = $filtros['letra'] ?? null; @endphp
    <div class="mb-6 flex flex-wrap items-center gap-2 print:hidden" x-data>
    <nav class="flex flex-wrap gap-1" aria-label="Filtrar pela letra inicial">
        <a href="{{ route($rotaLista, request()->except('letra', 'page')) }}"
            @class(['rounded-pill px-3 py-1 text-base', 'bg-acento font-semibold text-titulo' => $letraAtual === null, 'bg-superficie text-texto hover:bg-acento-suave' => $letraAtual !== null])>Todas</a>
        @foreach ([...range('a', 'z'), '#'] as $letra)
            <a href="{{ route($rotaLista, [...request()->except('letra', 'page'), 'letra' => $letra]) }}"
                @if ($letraAtual === $letra) aria-current="true" @endif
                @class(['min-w-8 rounded-pill px-2 py-1 text-center text-base uppercase', 'bg-acento font-semibold text-titulo' => $letraAtual === $letra, 'bg-superficie text-texto hover:bg-acento-suave' => $letraAtual !== $letra])>{{ $letra }}</a>
        @endforeach
    </nav>

    <x-exportar :imprimir="false" />
    <button data-personalizavel="contatos.lista.botao_imprimir" type="button" @click="window.print()" title="Imprimir lista" aria-label="Imprimir lista" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="imprimir" /></button>
    @can('contatos.criar')
        <a data-personalizavel="contatos.botao_novo" href="{{ route('contatos.create') }}" class="ml-auto rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Novo contato</a>
    @endcan

    {{-- Quantidade por página: mantém os filtros atuais. --}}
    <form method="GET" action="{{ route($rotaLista) }}" class="flex items-center gap-2 text-base">
        @foreach (request()->except(['por_pagina', 'page']) as $parametro => $valorParametro)
            @if (! is_array($valorParametro))
                <input type="hidden" name="{{ $parametro }}" value="{{ $valorParametro }}">
            @endif
        @endforeach
        <label for="por_pagina" class="text-texto-secundario">Por página</label>
        <select id="por_pagina" name="por_pagina" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
            @foreach (['10', '25', '50', '100', 'todos'] as $opcao)
                <option value="{{ $opcao }}" @selected(($filtros['por_pagina'] ?? '25') === $opcao)>{{ $opcao === 'todos' ? 'Todos' : $opcao }}</option>
            @endforeach
        </select>
    </form>
    </div>

    <p class="mb-3 text-base text-texto-secundario">
        {{ $contatos->total() }} {{ $apenasClientes ? ($contatos->total() === 1 ? 'cliente' : 'clientes') : ($contatos->total() === 1 ? 'contato' : 'contatos') }}
    </p>

    <div data-personalizavel="contatos.tabela" class="overflow-x-auto rounded-card bg-superficie shadow-suave print:shadow-none">
        <table class="lista-cartoes w-full min-w-[48rem] text-left text-base">
            <thead class="sticky top-0 bg-superficie text-base uppercase tracking-wide text-texto-secundario">
                <tr class="border-b border-borda">
                    <x-coluna-ordenavel campo="nome" rotulo="Nome" />
                    @foreach ($colunasEscolhidas as $chave)
                        @if (in_array($chave, ['tipo', 'documento'], true))
                            <x-coluna-ordenavel :campo="$chave" :rotulo="$definicoes[$chave][0]" />
                        @else
                            <th scope="col" class="px-4 py-3 font-medium">{{ $definicoes[$chave][0] }}</th>
                        @endif
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($contatos as $contato)
                    {{-- A linha inteira leva à ficha do cliente (exceto links e botões dentro dela). --}}
                    <tr class="cursor-pointer border-b border-borda last:border-0 hover:bg-areia-clara" onclick="if (! event.target.closest('a,button,input,select,label,form')) window.location = @js(route('contatos.show', $contato))">
                        <td class="px-4 py-3">
                            <a href="{{ route('contatos.show', $contato) }}" @class(['font-semibold hover:underline', 'text-titulo' => $contato->ativo, 'text-texto-suave' => ! $contato->ativo])>
                                {{ $contato->nome }}
                            </a>
                            @if ($contato->falecido)
                                <span class="ml-1 text-base text-texto-secundario">(falecido)</span>
                            @endif
                        </td>
                        @foreach ($colunasEscolhidas as $chave)
                            <td class="px-4 py-3 {{ $chave === 'email' ? 'max-w-56 truncate' : '' }}">
                                @if ($chave === 'perfil')
                                    <span @class([
                                        'rounded-pill px-3 py-1 text-base font-medium',
                                        'bg-acento-suave text-acento-forte' => $contato->eCliente(),
                                        'bg-areia-clara' => ! $contato->eCliente(),
                                    ])>{{ $contato->perfil->rotulo() }}</span>
                                @else
                                    {{ $definicoes[$chave][1]($contato) ?? '—' }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($colunasEscolhidas) + 1 }}" class="px-4 py-6 text-center text-texto-secundario">{{ $apenasClientes ? 'Nenhum cliente encontrado.' : 'Nenhum contato encontrado.' }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 print:hidden">{{ $contatos->links() }}</div>
</x-layouts.app>
