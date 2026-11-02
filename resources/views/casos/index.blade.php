@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
@endphp

<x-layouts.app titulo="Casos">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <p class="max-w-2xl text-texto-secundario">
            Trabalho jurídico antes do processo. Nasce do aceite de uma proposta no atendimento ou é aberto direto, e pode virar processo.
        </p>

        @can('casos.criar')
            <a href="{{ route('casos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo caso</a>
        @endcan
    </div>

    {{-- Busca contínua (especificação 8.8): recarrega a página 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route('casos.index') }}"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
    >
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Nome do envolvido ou descrição"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="situacao" class="mb-1 block text-base font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($situacoes as $situacao)
                    <option value="{{ $situacao->value }}" @selected(($filtros['situacao'] ?? '') === $situacao->value)>{{ $situacao->rotulo() }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        {{-- Filtro Convertidos, sem duplicar registro (D-23b, D40). --}}
        <div>
            <label for="convertidos" class="mb-1 block text-base font-medium">Convertidos</label>
            <select id="convertidos" name="convertidos" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                <option value="sim" @selected(($filtros['convertidos'] ?? '') === 'sim')>Só convertidos em processo</option>
                <option value="nao" @selected(($filtros['convertidos'] ?? '') === 'nao')>Ainda não convertidos</option>
            </select>
        </div>

        <div>
            <label for="criado_por" class="mb-1 block text-base font-medium">Criado por</label>
            <select id="criado_por" name="criado_por" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['criado_por'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="responsavel" class="mb-1 block text-base font-medium">Responsável</label>
            <select id="responsavel" name="responsavel" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['responsavel'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="area" class="mb-1 block text-base font-medium">Área</label>
            <select id="area" name="area" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected((int) ($filtros['area'] ?? 0) === $area->id)>{{ $area->nome }}</option>
                @endforeach
            </select>
        </div>

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
    </form>

    <p class="mb-3 text-base text-texto-secundario">
        {{ $casos->total() }} {{ $casos->total() === 1 ? 'caso' : 'casos' }}
    </p>

    <section class="space-y-2">
        @forelse ($casos as $caso)
            @php
                $cliente = $caso->contatos->firstWhere('pivot.principal', true) ?? $caso->contatos->first();
            @endphp
            <a href="{{ route('casos.show', $caso) }}" class="block rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1">
                    <div class="min-w-64 flex-1">
                        <p class="font-semibold text-titulo">{{ $cliente?->nome ?? 'Sem cliente' }}</p>
                        <p class="text-base text-texto-secundario">{{ \Illuminate\Support\Str::limit($caso->descricao, 140) }}</p>
                        <x-etiquetas-chips :etiquetas="$caso->etiquetas" />
                    </div>

                    <p class="w-32 text-base">{{ $caso->area?->nome ?? '—' }}</p>
                    <p class="w-48 truncate text-base">{{ $caso->responsaveis->pluck('name')->implode(', ') }}</p>

                    <div class="flex flex-wrap gap-2">
                        @if ($caso->acessoRestrito())
                            <span class="rounded-pill bg-areia px-3 py-1 text-base">{{ $caso->nivel_acesso->rotulo() }}</span>
                        @endif
                        @if ($caso->foiConvertido())
                            <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">Convertido</span>
                        @endif
                        <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $caso->situacao->rotulo() }}</span>
                    </div>
                </div>
            </a>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum caso encontrado.</p>
        @endforelse
    </section>

    <div class="mt-6">{{ $casos->links() }}</div>
</x-layouts.app>
