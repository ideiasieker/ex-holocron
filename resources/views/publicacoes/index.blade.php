@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
    $situacaoAtual = $filtros['situacao'] ?? 'nao_tratada';

    // Chips dos filtros aplicados, cada um com o link que o retira (D-110).
    $nomes = [
        'q' => 'Busca', 'de' => 'De', 'ate' => 'Até', 'responsavel' => 'Responsável', 'tipo' => 'Tipo',
        'vinculo' => 'Vínculo', 'tribunal' => 'Tribunal', 'oab' => 'OAB', 'etiqueta' => 'Etiqueta',
    ];
    $valorDoChip = function (string $campo, $valor) use ($usuarios, $oabs, $etiquetas) {
        return match ($campo) {
            'responsavel' => $usuarios->firstWhere('id', (int) $valor)?->name ?? $valor,
            'oab' => $valor === 'minhas' ? 'Minhas OABs' : ($oabs->firstWhere('id', (int) $valor)?->nomeExibido() ?? $valor),
            'vinculo' => $valor === 'vinculada' ? 'Com processo' : 'Sem processo',
            'etiqueta' => $etiquetas->firstWhere('id', (int) $valor)?->nome ?? $valor,
            'de', 'ate' => \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y'),
            default => $valor,
        };
    };
    $chips = collect($filtros)->only(array_keys($nomes))->filter(fn ($valor) => filled($valor));
@endphp

<x-layouts.app titulo="Publicações">
    <style>
        @media print {
            aside, header, form, nav, .nao-imprimir { display: none !important; }
            main { padding: 0 !important; }
        }
    </style>

    {{-- Indicadores (D-111) --}}
    <section class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($indicadores as $rotulo => $quantidade)
            <div class="rounded-card bg-superficie p-4 shadow-suave">
                <p class="text-xs text-texto-secundario">{{ $rotulo }}</p>
                <p class="text-2xl font-semibold text-titulo">{{ $quantidade }}</p>
            </div>
        @endforeach
    </section>

    {{-- Busca contínua (especificação 8.8) e filtros (D-110) --}}
    <form
        method="GET"
        action="{{ route('publicacoes.index') }}"
        class="mb-4 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
    >
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-sm font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Número do processo ou texto"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="situacao" class="mb-1 block text-sm font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                @foreach (['nao_tratada' => 'Não tratadas', 'tratada' => 'Tratadas', 'descartada' => 'Descartadas', 'todas' => 'Todas'] as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected($situacaoAtual === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="de" class="mb-1 block text-sm font-medium">Divulgação de</label>
            <input id="de" name="de" type="date" value="{{ $filtros['de'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
        </div>
        <div>
            <label for="ate" class="mb-1 block text-sm font-medium">até</label>
            <input id="ate" name="ate" type="date" value="{{ $filtros['ate'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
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
            <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? '') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <div>
            <label for="vinculo" class="mb-1 block text-sm font-medium">Vínculo</label>
            <select id="vinculo" name="vinculo" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                <option value="vinculada" @selected(($filtros['vinculo'] ?? '') === 'vinculada')>Com processo</option>
                <option value="pendente" @selected(($filtros['vinculo'] ?? '') === 'pendente')>Sem processo</option>
            </select>
        </div>

        <div>
            <label for="tribunal" class="mb-1 block text-sm font-medium">Tribunal</label>
            <select id="tribunal" name="tribunal" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($tribunais as $tribunal)
                    <option value="{{ $tribunal }}" @selected(($filtros['tribunal'] ?? '') === $tribunal)>{{ $tribunal }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="oab" class="mb-1 block text-sm font-medium">OAB</label>
            <select id="oab" name="oab" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                <option value="minhas" @selected(($filtros['oab'] ?? '') === 'minhas')>Minhas OABs</option>
                @foreach ($oabs as $oab)
                    <option value="{{ $oab->id }}" @selected(($filtros['oab'] ?? '') === (string) $oab->id)>{{ $oab->nomeExibido() }} · {{ $oab->inscricao() }}</option>
                @endforeach
            </select>
        </div>

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold">Buscar</button></noscript>
        <a href="{{ route('publicacoes.index') }}" class="rounded-pill px-4 py-2 text-sm text-acento-forte hover:bg-acento-suave">Limpar filtros</a>
    </form>

    <div class="nao-imprimir mb-4 flex flex-wrap items-center gap-2">
        @foreach ($chips as $campo => $valor)
            <a href="{{ route('publicacoes.index', \Illuminate\Support\Arr::except(request()->query(), [$campo, 'page'])) }}" class="rounded-pill bg-acento-suave px-3 py-1 text-xs text-acento-forte hover:bg-acento" title="Retirar filtro">
                {{ $nomes[$campo] }}: {{ $valorDoChip($campo, $valor) }} ✕
            </a>
        @endforeach

        {{-- Exportar e imprimir com os filtros aplicados (D-109). --}}
        <div class="ml-auto flex gap-2">
            <a href="{{ route('publicacoes.index', [...request()->query(), 'formato' => 'csv']) }}" class="rounded-pill bg-superficie px-4 py-2 text-sm hover:bg-acento-suave">Exportar CSV</a>
            <button type="button" onclick="window.print()" class="rounded-pill bg-superficie px-4 py-2 text-sm hover:bg-acento-suave">Imprimir</button>
        </div>
    </div>

    <p class="mb-3 text-sm text-texto-secundario">
        {{ $publicacoes->total() }} {{ $publicacoes->total() === 1 ? 'publicação' : 'publicações' }}
    </p>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="w-full min-w-[60rem] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Divulgação</th>
                    <th scope="col" class="px-4 py-3 font-medium">Processo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Tribunal · órgão</th>
                    <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                    <th scope="col" class="px-4 py-3 font-medium">Etiquetas</th>
                    <th scope="col" class="px-4 py-3 font-medium">Resumo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($publicacoes as $publicacao)
                    <tr class="border-t border-borda hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-4 py-3">{{ $publicacao->data_disponibilizacao?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('publicacoes.show', $publicacao) }}" class="font-semibold text-titulo hover:underline">
                                {{ $publicacao->processo?->numeroCnjFormatado() ?? \App\Support\NumeroCnj::formatar($publicacao->numero_processo_bruto) ?? ($publicacao->numero_processo_bruto ?: 'Sem número') }}
                            </a>
                            @if ($publicacao->processo_id === null)
                                <span class="ml-1 rounded-pill bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Sem processo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $publicacao->tribunal }}{{ $publicacao->orgao ? ' · '.$publicacao->orgao : '' }}</td>
                        <td class="px-4 py-3">{{ $publicacao->tipo_ato ?: '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $publicacao->situacao->rotulo() }}</td>
                        <td class="px-4 py-3"><x-etiquetas-chips :etiquetas="$publicacao->etiquetas" /></td>
                        <td class="px-4 py-3 text-texto-secundario">{{ \Illuminate\Support\Str::limit((string) $publicacao->conteudo, 160) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-texto-secundario">Nenhuma publicação encontrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="nao-imprimir mt-6">{{ $publicacoes->links() }}</div>
</x-layouts.app>
