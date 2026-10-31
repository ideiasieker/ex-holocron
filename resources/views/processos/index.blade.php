@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none';
    $colunasOrdenaveis = ['numero' => 'Número CNJ', 'acao' => 'Ação', 'area' => 'Área', 'tribunal' => 'Tribunal', 'tipo' => 'Tipo', 'situacao' => 'Situação'];
    $ordemAtual = $filtros['ordem'] ?? null;
    $direcaoAtual = $filtros['direcao'] ?? 'asc';
@endphp

<x-layouts.app titulo="Processos">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4 print:hidden">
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
        class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave print:hidden"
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

        @if ($ordemAtual)
            <input type="hidden" name="ordem" value="{{ $ordemAtual }}">
            <input type="hidden" name="direcao" value="{{ $direcaoAtual }}">
        @endif

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold">Buscar</button></noscript>
    </form>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-texto-secundario">
            {{ $processos->total() }} {{ $processos->total() === 1 ? 'processo' : 'processos' }}
        </p>

        <div class="flex items-center gap-2 text-sm print:hidden" x-data>
            <a href="{{ request()->fullUrlWithQuery(['formato' => 'csv', 'page' => null]) }}" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-titulo hover:bg-acento-suave">Exportar CSV</a>
            <button type="button" @click="window.print()" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-titulo hover:bg-acento-suave">Imprimir</button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave print:shadow-none">
        <table class="w-full min-w-[60rem] text-left text-sm">
            <thead class="text-xs uppercase tracking-wide text-texto-secundario">
                <tr>
                    @foreach ($colunasOrdenaveis as $chave => $rotulo)
                        @php
                            $ativa = $ordemAtual === $chave;
                            $proximaDirecao = $ativa && $direcaoAtual === 'asc' ? 'desc' : 'asc';
                        @endphp
                        <th scope="col" class="px-3 py-3 font-medium" @if ($ativa) aria-sort="{{ $direcaoAtual === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <a href="{{ request()->fullUrlWithQuery(['ordem' => $chave, 'direcao' => $proximaDirecao, 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-titulo">
                                {{ $rotulo }}
                                <span aria-hidden="true">{{ $ativa ? ($direcaoAtual === 'asc' ? '▲' : '▼') : '↕' }}</span>
                            </a>
                        </th>
                    @endforeach
                    <th scope="col" class="px-3 py-3 font-medium">Cliente</th>
                    <th scope="col" class="px-3 py-3 font-medium">Responsáveis</th>
                    <th scope="col" class="px-3 py-3 font-medium">Restrições</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($processos as $processo)
                    @php
                        $cliente = $processo->contatos->firstWhere('pivot.principal', true) ?? $processo->contatos->first();
                    @endphp
                    <tr class="border-t border-borda hover:bg-areia-clara">
                        <td class="px-3 py-3 font-semibold text-titulo">
                            <a href="{{ route('processos.show', $processo) }}" class="hover:underline">
                                @if ($processo->importante)
                                    <span class="text-acento-forte" title="Importante para você">★</span>
                                @endif
                                {{ $processo->numeroCnjFormatado() ?? 'Extrajudicial' }}
                            </a>
                            <x-etiquetas-chips :etiquetas="$processo->etiquetas" />
                        </td>
                        <td class="px-3 py-3">{{ $cliente?->nome ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->tipo_acao ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->tribunal ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->area?->nome ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->tipo?->rotulo() ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->situacao->rotulo() }}</td>
                        <td class="px-3 py-3">{{ $processo->responsaveis->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap gap-2">
                                @if ($processo->vinculoDeOrigem)
                                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-xs">{{ $processo->vinculoDeOrigem->tipo->rotulo() }}</span>
                                @endif
                                @if ($processo->segredo_justica)
                                    <span class="rounded-pill bg-areia px-3 py-1 text-xs">Segredo de justiça</span>
                                @elseif ($processo->acessoRestrito())
                                    <span class="rounded-pill bg-areia px-3 py-1 text-xs">{{ $processo->nivel_acesso->rotulo() }}</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-3 py-6 text-center text-texto-secundario">Nenhum processo encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 print:hidden">{{ $processos->links() }}</div>
</x-layouts.app>
