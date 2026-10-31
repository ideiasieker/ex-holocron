@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
@endphp

<x-layouts.app titulo="Processos">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <p class="max-w-2xl text-texto-secundario">
            Processos judiciais, com número CNJ, e extrajudiciais. Nascem da conversão de um caso ou são cadastrados direto.
        </p>

        @can('processos.criar')
            <a href="{{ route('processos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Novo processo</a>
        @endcan
    </div>

    {{-- Busca contínua (especificação 8.8): recarrega a página 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route('processos.index') }}"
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
                placeholder="Número CNJ, parte ou tipo de ação"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                <option value="judicial" @selected(($filtros['tipo'] ?? '') === 'judicial')>Judicial</option>
                <option value="extrajudicial" @selected(($filtros['tipo'] ?? '') === 'extrajudicial')>Extrajudicial</option>
            </select>
        </div>

        <div>
            <label for="situacao" class="mb-1 block text-sm font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($situacoes as $situacao)
                    <option value="{{ $situacao->value }}" @selected(($filtros['situacao'] ?? '') === $situacao->value)>{{ $situacao->rotulo() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="responsavel" class="mb-1 block text-sm font-medium">Responsável</label>
            <select id="responsavel" name="responsavel" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['responsavel'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="area" class="mb-1 block text-sm font-medium">Área</label>
            <select id="area" name="area" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}" @selected((int) ($filtros['area'] ?? 0) === $area->id)>{{ $area->nome }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="importantes" value="1" @checked($filtros['importantes'] ?? false) @change="$root.submit()" class="accent-acento-forte">
            Só meus importantes
        </label>

        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="apensos" value="1" @checked($filtros['apensos'] ?? false) @change="$root.submit()" class="accent-acento-forte">
            Mostrar apensos
        </label>

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold">Buscar</button></noscript>
    </form>

    <p class="mb-3 text-sm text-texto-secundario">
        {{ $processos->total() }} {{ $processos->total() === 1 ? 'processo' : 'processos' }}
    </p>

    <section class="space-y-2">
        @forelse ($processos as $processo)
            @php
                $cliente = $processo->contatos->firstWhere('pivot.principal', true) ?? $processo->contatos->first();
            @endphp
            <a href="{{ route('processos.show', $processo) }}" class="block rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-1">
                    <div class="min-w-64 flex-1">
                        <p class="font-semibold text-titulo">
                            @if ($processo->importante)
                                <span class="text-acento-forte" title="Importante para você">★</span>
                            @endif
                            {{ $processo->numeroCnjFormatado() ?? 'Extrajudicial' }}
                            <x-etiquetas-chips :etiquetas="$processo->etiquetas" />
                        </p>
                        <p class="text-sm text-texto-secundario">
                            {{ collect([$cliente?->nome, $processo->tipo_acao])->filter()->implode(' · ') ?: \Illuminate\Support\Str::limit((string) $processo->objeto, 100) }}
                        </p>
                    </div>

                    <p class="w-24 text-sm">{{ $processo->tribunal ?? '—' }}</p>
                    <p class="w-32 text-sm">{{ $processo->area?->nome ?? '—' }}</p>
                    <p class="w-48 truncate text-sm">{{ $processo->responsaveis->pluck('name')->implode(', ') }}</p>

                    <div class="flex flex-wrap gap-2">
                        @if ($processo->vinculoDeOrigem)
                            <span class="rounded-pill bg-areia-clara px-3 py-1 text-xs">{{ $processo->vinculoDeOrigem->tipo->rotulo() }}</span>
                        @endif
                        @if ($processo->segredo_justica)
                            <span class="rounded-pill bg-areia px-3 py-1 text-xs">Segredo de justiça</span>
                        @elseif ($processo->acessoRestrito())
                            <span class="rounded-pill bg-areia px-3 py-1 text-xs">{{ $processo->nivel_acesso->rotulo() }}</span>
                        @endif
                        <span class="rounded-pill bg-areia-clara px-3 py-1 text-xs">{{ $processo->situacao->rotulo() }}</span>
                    </div>
                </div>
            </a>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum processo encontrado.</p>
        @endforelse
    </section>

    <div class="mt-6">{{ $processos->links() }}</div>
</x-layouts.app>
