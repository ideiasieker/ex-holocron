@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $situacaoAtual = $filtros['situacao'] ?? 'nao_tratada';

    // Chips dos filtros aplicados, cada um com o link que o retira (D-110).
    $nomes = [
        'q' => 'Busca', 'de' => 'De', 'ate' => 'Até', 'responsavel' => 'Responsável', 'tipo' => 'Tipo',
        'vinculo' => 'Vínculo', 'tribunal' => 'Tribunal', 'oab' => 'OAB', 'etiqueta' => 'Etiqueta',
    ];
    $valorDoChip = function (string $campo, $valor) use ($usuarios, $oabs, $etiquetas) {
        return match ($campo) {
            'responsavel' => $usuarios->firstWhere('id', (int) $valor)?->name ?? $valor,
            'oab' => collect((array) $valor)->map(fn ($item) => $item === 'minhas' ? 'Minhas OABs' : ($oabs->firstWhere('id', (int) $item)?->nomeExibido() ?? $item))->implode(', '),
            'vinculo' => $valor === 'vinculada' ? 'Com processo' : 'Sem processo',
            'etiqueta' => $etiquetas->firstWhere('id', (int) $valor)?->nome ?? $valor,
            'de', 'ate' => \Illuminate\Support\Carbon::parse($valor)->format('d/m/Y'),
            default => $valor,
        };
    };
    $chips = collect($filtros)->only(array_keys($nomes))->filter(fn ($valor) => filled($valor));
@endphp

<x-layouts.app titulo="Publicações" sem-titulo>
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
                <p class="text-base text-texto-secundario">{{ $rotulo }}</p>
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
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Número do processo ou texto"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="situacao" class="mb-1 block text-base font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                @foreach (['nao_tratada' => 'Não tratadas', 'tratada' => 'Tratadas', 'descartada' => 'Descartadas', 'todas' => 'Todas'] as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected($situacaoAtual === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="de" class="mb-1 block text-base font-medium">Divulgação de</label>
            <input id="de" name="de" type="date" value="{{ $filtros['de'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
        </div>
        <div>
            <label for="ate" class="mb-1 block text-base font-medium">até</label>
            <input id="ate" name="ate" type="date" value="{{ $filtros['ate'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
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
            <label for="tipo" class="mb-1 block text-base font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($tipos as $tipo)
                    <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? '') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <div>
            <label for="vinculo" class="mb-1 block text-base font-medium">Vínculo</label>
            <select id="vinculo" name="vinculo" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                <option value="vinculada" @selected(($filtros['vinculo'] ?? '') === 'vinculada')>Com processo</option>
                <option value="pendente" @selected(($filtros['vinculo'] ?? '') === 'pendente')>Sem processo</option>
            </select>
        </div>

        <div>
            <label for="tribunal" class="mb-1 block text-base font-medium">Tribunal</label>
            <select id="tribunal" name="tribunal" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($tribunais as $tribunal)
                    <option value="{{ $tribunal }}" @selected(($filtros['tribunal'] ?? '') === $tribunal)>{{ $tribunal }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-multiplo
            rotulo="OAB"
            nome="oab"
            :opcoes="$oabs->mapWithKeys(fn ($oab) => [(string) $oab->id => $oab->nomeExibido().' · '.$oab->inscricao()])->prepend('Minhas OABs', 'minhas')->all()"
            :selecionadas="array_map('strval', (array) ($filtros['oab'] ?? []))"
        />

        <noscript><button data-personalizavel="publicacoes.lista.botao_buscar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
        <a data-personalizavel="publicacoes.lista.botao_limpar_filtros" href="{{ route('publicacoes.index') }}" class="rounded-pill px-4 py-2 text-base text-acento-forte hover:bg-acento-suave">Limpar filtros</a>
    </form>

    <div class="nao-imprimir mb-4 flex flex-wrap items-center gap-2">
        @foreach ($chips as $campo => $valor)
            <a href="{{ route('publicacoes.index', \Illuminate\Support\Arr::except(request()->query(), [$campo, 'page'])) }}" class="rounded-pill bg-acento-suave px-3 py-1 text-base text-acento-forte hover:bg-acento" title="Retirar filtro">
                {{ $nomes[$campo] }}: {{ $valorDoChip($campo, $valor) }} ✕
            </a>
        @endforeach

        {{-- Exportar e imprimir com os filtros aplicados (D-109). --}}
        <div class="ml-auto flex items-center gap-2">
            <p class="mr-2 text-base text-texto-secundario">
                {{ $publicacoes->total() }} {{ $publicacoes->total() === 1 ? 'publicação' : 'publicações' }}
            </p>
            <x-exportar :imprimir="false" />
            <button type="button" onclick="window.print()" title="Imprimir lista" aria-label="Imprimir lista" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="imprimir" /></button>
        </div>
    </div>

    <div data-personalizavel="publicacoes.tabela" class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[60rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <x-coluna-ordenavel campo="divulgacao" rotulo="Divulgação" />
                    <th scope="col" class="px-4 py-3 font-medium">Processo</th>
                    <x-coluna-ordenavel campo="tribunal" rotulo="Tribunal · órgão" />
                    <x-coluna-ordenavel campo="tipo" rotulo="Tipo" />
                    <th scope="col" class="px-4 py-3 font-medium">OAB</th>
                    <th scope="col" class="px-4 py-3 font-medium text-right">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($publicacoes as $publicacao)
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-4 py-3">{{ $publicacao->data_disponibilizacao?->format('d/m/Y') ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('publicacoes.show', $publicacao) }}" class="font-semibold text-titulo hover:underline">
                                {{ $publicacao->processo?->numeroCnjFormatado() ?? \App\Support\NumeroCnj::formatar($publicacao->numero_processo_bruto) ?? ($publicacao->numero_processo_bruto ?: 'Sem número') }}
                            </a>
                            @if ($publicacao->processo_id === null)
                                <span class="ml-1 rounded-pill bg-amber-100 px-2 py-0.5 text-base font-medium text-amber-800">Sem processo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $publicacao->tribunal }}{{ $publicacao->orgao ? ' · '.$publicacao->orgao : '' }}</td>
                        <td class="px-4 py-3">{{ $publicacao->tipo_ato ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $publicacao->oabs->map(fn ($oab) => explode(" ", trim($oab->usuario?->name ?? $oab->destinatarios->first()?->name ?? "—"))[0])->unique()->implode(", ") ?: "—" }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('publicacoes.show', $publicacao) }}" title="Ver" aria-label="Ver publicação" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="ver" /></a>
                                @if ($publicacao->situacao === \App\Enums\SituacaoPublicacao::NaoTratada && $publicacao->processo_id !== null && auth()->user()->can('publicacoes.editar'))
                                    <form method="POST" action="{{ route('publicacoes.tratar', $publicacao) }}">
                                        @csrf
                                        <input type="hidden" name="sem_acao" value="1">
                                        <button type="submit" title="Marcar como lida" aria-label="Marcar como lida" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="aprovar" /></button>
                                    </form>
                                    <form method="POST" action="{{ route('publicacoes.descartar', $publicacao) }}">
                                        @csrf
                                        <button type="submit" title="Arquivar" aria-label="Arquivar publicação" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="arquivar" /></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">Nenhuma publicação encontrada.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="nao-imprimir mt-6">{{ $publicacoes->links() }}</div>
</x-layouts.app>
