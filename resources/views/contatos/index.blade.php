@php
    $rotaLista = $apenasClientes ? 'clientes.index' : 'contatos.index';
@endphp

<x-layouts.app :titulo="$apenasClientes ? 'Clientes' : 'Contatos'">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <p class="max-w-2xl text-texto-secundario">
            @if ($apenasClientes)
                Contatos vinculados como cliente a um caso ou processo.
            @else
                Toda pessoa ou empresa com relacionamento com o escritório. O contato vira Cliente ao ser vinculado como cliente a um caso ou processo.
            @endif
        </p>

        @can('contatos.criar')
            <a href="{{ route('contatos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Novo contato</a>
        @endcan
    </div>

    {{-- Busca contínua (especificação 8.8): recarrega a página 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route($rotaLista) }}"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
    >
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Nome, CPF, CNPJ, e-mail ou telefone"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                <option value="">Todos</option>
                <option value="pf" @selected(($filtros['tipo'] ?? '') === 'pf')>Pessoa Física</option>
                <option value="pj" @selected(($filtros['tipo'] ?? '') === 'pj')>Pessoa Jurídica</option>
            </select>
        </div>

        @unless ($apenasClientes)
            <div>
                <label for="perfil" class="mb-1 block text-sm font-medium">Perfil</label>
                <select id="perfil" name="perfil" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                    <option value="">Todos</option>
                    <option value="contato" @selected(($filtros['perfil'] ?? '') === 'contato')>Contato</option>
                    <option value="cliente" @selected(($filtros['perfil'] ?? '') === 'cliente')>Cliente</option>
                </select>
            </div>
        @endunless

        <div>
            <label for="situacao" class="mb-1 block text-sm font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                <option value="ativos" @selected(($filtros['situacao'] ?? 'ativos') === 'ativos')>Ativos</option>
                <option value="inativos" @selected(($filtros['situacao'] ?? '') === 'inativos')>Inativos</option>
                <option value="todos" @selected(($filtros['situacao'] ?? '') === 'todos')>Todos</option>
            </select>
        </div>

        <div>
            <label for="ordem" class="mb-1 block text-sm font-medium">Ordem</label>
            <select id="ordem" name="ordem" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                <option value="nome" @selected(($filtros['ordem'] ?? 'nome') === 'nome')>Nome</option>
                <option value="recentes" @selected(($filtros['ordem'] ?? '') === 'recentes')>Mais recentes</option>
            </select>
        </div>

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold">Buscar</button></noscript>
    </form>

    {{-- Índice alfabético (como no Astrea). Mantém os outros filtros. --}}
    @php $letraAtual = $filtros['letra'] ?? null; @endphp
    <nav class="mb-6 flex flex-wrap gap-1" aria-label="Filtrar pela letra inicial">
        <a href="{{ route($rotaLista, request()->except('letra', 'page')) }}"
            @class(['rounded-pill px-3 py-1 text-sm', 'bg-acento font-semibold text-titulo' => $letraAtual === null, 'bg-superficie text-texto hover:bg-acento-suave' => $letraAtual !== null])>Todas</a>
        @foreach ([...range('a', 'z'), '#'] as $letra)
            <a href="{{ route($rotaLista, [...request()->except('letra', 'page'), 'letra' => $letra]) }}"
                @if ($letraAtual === $letra) aria-current="true" @endif
                @class(['min-w-8 rounded-pill px-2 py-1 text-center text-sm uppercase', 'bg-acento font-semibold text-titulo' => $letraAtual === $letra, 'bg-superficie text-texto hover:bg-acento-suave' => $letraAtual !== $letra])>{{ $letra }}</a>
        @endforeach
    </nav>

    <p class="mb-3 text-sm text-texto-secundario">
        {{ $contatos->total() }} {{ $contatos->total() === 1 ? 'registro' : 'registros' }}
    </p>

    <section class="space-y-2">
        @forelse ($contatos as $contato)
            <a href="{{ route('contatos.show', $contato) }}" class="block rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1">
                    <div class="min-w-64 flex-1">
                        <p @class(['font-semibold', 'text-titulo' => $contato->ativo, 'text-texto-suave' => ! $contato->ativo])>
                            {{ $contato->nome }}
                            @if ($contato->falecido)
                                <span class="ml-1 text-xs font-normal text-texto-secundario">(falecido)</span>
                            @endif
                        </p>
                        <p class="text-sm text-texto-secundario">
                            {{ collect([$contato->tipo_pessoa->rotulo(), $contato->cpfCnpjFormatado() ?? 'Sem documento'])->implode(' · ') }}
                        </p>
                    </div>

                    <p class="w-56 truncate text-sm">{{ $contato->emailPrincipal() ?? '—' }}</p>
                    <p class="w-36 text-sm">{{ $contato->telefonePrincipal()?->numeroFormatado() ?? '—' }}</p>

                    <span @class([
                        'rounded-pill px-3 py-1 text-xs font-medium',
                        'bg-acento-suave text-acento-forte' => $contato->eCliente(),
                        'bg-areia-clara' => ! $contato->eCliente(),
                    ])>{{ $contato->perfil->rotulo() }}</span>
                </div>
            </a>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum registro encontrado.</p>
        @endforelse
    </section>

    <div class="mt-6">{{ $contatos->links() }}</div>
</x-layouts.app>
