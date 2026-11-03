@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $colunasOrdenaveis = ['numero' => 'Número CNJ', 'acao' => 'Ação', 'area' => 'Área', 'tribunal' => 'Tribunal', 'tipo' => 'Tipo', 'situacao' => 'Situação', 'etapa' => 'Etapa'];
    $ordemAtual = $filtros['ordem'] ?? null;
    $direcaoAtual = $filtros['direcao'] ?? 'asc';
@endphp

<x-layouts.app titulo="Processos">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4 print:hidden">
        <p class="max-w-2xl text-texto-secundario">
            Processos judiciais, com número CNJ, e extrajudiciais. Nascem da conversão de um caso ou são cadastrados direto.
        </p>

        <div class="flex gap-2">
            <a href="{{ route('processos.consulta') }}" class="rounded-pill bg-areia-clara px-4 py-2 text-base font-semibold text-titulo hover:bg-superficie">Consultar nos tribunais</a>
            @can('processos.criar')
                <a href="{{ route('processos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo processo</a>
            @endcan
        </div>
    </div>

    {{-- Busca contínua (especificação 8.8): recarrega a página 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route('processos.index') }}"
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
                placeholder="Número CNJ, parte ou tipo de ação"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <x-filtro-multiplo rotulo="Tipo" nome="tipo" :opcoes="['judicial' => 'Judicial', 'extrajudicial' => 'Extrajudicial']" :selecionadas="$filtros['tipo'] ?? []" />

        <x-filtro-multiplo rotulo="Situação" nome="situacao" :opcoes="collect($situacoes)->mapWithKeys(fn ($s) => [$s->value => $s->rotulo()])->all()" :selecionadas="$filtros['situacao'] ?? []" />

        <x-filtro-multiplo rotulo="Etapa" nome="etapa" :opcoes="collect($etapas)->mapWithKeys(fn ($e) => [$e->value => $e->rotulo()])->all()" :selecionadas="$filtros['etapa'] ?? []" />

        <div>
            <label for="criado_por" class="mb-1 block text-base font-medium">Criado por</label>
            <select id="criado_por" name="criado_por" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todos</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['criado_por'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>
        <x-filtro-multiplo rotulo="Responsável" nome="responsavel" :opcoes="$usuarios->mapWithKeys(fn ($u) => [(string) $u->id => $u->name])->all()" :selecionadas="array_map('strval', $filtros['responsavel'] ?? [])" />

        <x-filtro-multiplo rotulo="Área" nome="area" :opcoes="$areas->mapWithKeys(fn ($a) => [(string) $a->id => $a->nome])->all()" :selecionadas="array_map('strval', $filtros['area'] ?? [])" />

        <div>
            <label for="vinculo" class="mb-1 block text-base font-medium">Vínculo</label>
            <select id="vinculo" name="vinculo" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                <option value="">Todos</option>
                @foreach (\App\Enums\TipoVinculoProcesso::cases() as $tipoVinculo)
                    <option value="{{ $tipoVinculo->value }}" @selected(($filtros['vinculo'] ?? null) === $tipoVinculo->value)>Com {{ mb_strtolower($tipoVinculo->rotulo()) }}</option>
                @endforeach
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        {{-- Só meus importantes: a mesma estrela amarela da lista. --}}
        <label class="flex cursor-pointer items-center gap-2 pb-2 text-base" title="Só meus importantes">
            <input type="checkbox" name="importantes" value="1" @checked($filtros['importantes'] ?? false) @change="$root.submit()" class="peer sr-only">
            <span class="text-lg leading-none text-texto-suave peer-checked:text-yellow-400" aria-hidden="true">★</span>
            <span>Só meus importantes</span>
        </label>

        <label class="flex cursor-pointer items-center gap-2 pb-2 text-base" title="Só meus favoritos">
            <input type="checkbox" name="favoritos" value="1" @checked($filtros['favoritos'] ?? false) @change="$root.submit()" class="peer sr-only">
            <span class="text-lg leading-none text-texto-suave peer-checked:text-red-600" aria-hidden="true">♥</span>
            <span>Só meus favoritos</span>
        </label>

        @if ($ordemAtual)
            <input type="hidden" name="ordem" value="{{ $ordemAtual }}">
            <input type="hidden" name="direcao" value="{{ $direcaoAtual }}">
        @endif

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
    </form>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">
            {{ $processos->total() }} {{ $processos->total() === 1 ? 'processo' : 'processos' }}
        </p>

        <div class="flex items-center gap-2 text-base print:hidden" x-data>
            <x-exportar :imprimir="false" />
            <button type="button" @click="window.print()" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-titulo hover:bg-acento-suave"><x-icone nome="imprimir" pequeno class="inline align-[-0.15em]" /> Imprimir</button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave print:shadow-none">
        <table class="w-full min-w-[60rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="w-10 px-3 py-3"><span class="sr-only">Importante</span></th>
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'numero', 'rotulo' => 'Número CNJ'])
                    <th scope="col" class="whitespace-nowrap px-3 py-3 font-medium">Cliente</th>
                    <th scope="col" class="whitespace-nowrap px-3 py-3 font-medium">Pasta</th>
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'area', 'rotulo' => 'Ação'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'tribunal', 'rotulo' => 'Tribunal'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'tipo', 'rotulo' => 'Tipo'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'situacao', 'rotulo' => 'Situação'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'etapa', 'rotulo' => 'Etapa'])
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
                        <td class="px-3 py-3">
                            <form method="POST" action="{{ route('processos.importante', $processo) }}">
                                @csrf
                                <button type="submit"
                                    title="{{ $processo->importante ? 'Importante para você (clique para desmarcar)' : 'Marcar como importante para você' }}"
                                    aria-pressed="{{ $processo->importante ? 'true' : 'false' }}"
                                    @class(['text-lg leading-none', 'text-yellow-400' => $processo->importante, 'text-texto-suave hover:text-yellow-400' => ! $processo->importante])>★</button>
                            </form>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 font-semibold text-titulo">
                            <a href="{{ route('processos.show', $processo) }}" class="hover:underline">{{ $processo->numeroCnjFormatado() ?? 'Extrajudicial' }}</a>
                            <x-etiquetas-chips :etiquetas="$processo->etiquetas" />
                        </td>
                        <td class="px-3 py-3">{{ $cliente?->nome ?? '—' }}</td>
                        <td class="whitespace-nowrap px-3 py-3">{{ $processo->codigo_pasta ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->area?->nome ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->tribunal ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->tipo?->rotulo() ?? '—' }}</td>
                        <td class="px-3 py-3">{{ $processo->situacao->rotulo() }}</td>
                        <td class="px-3 py-3">{{ $processo->etapa->rotulo() }}</td>
                        <td class="px-3 py-3">{{ $processo->responsaveis->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap gap-2">
                                @if ($processo->vinculoDeOrigem)
                                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $processo->vinculoDeOrigem->tipo->rotulo() }}</span>
                                @endif
                                {{-- Vinculados visíveis para quem está vendo (D-66): quantos recursos, desdobramentos e apensos o processo tem. --}}
                                @php($vinculadosVisiveis = $processo->vinculados->filter(fn ($vinculo) => $vinculo->processo && $vinculo->processo->visivelPara(auth()->user())))
                                @foreach (\App\Enums\TipoVinculoProcesso::cases() as $tipoVinculo)
                                    @php($quantos = $vinculadosVisiveis->where('tipo', $tipoVinculo)->count())
                                    @if ($quantos > 0)
                                        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base">{{ $tipoVinculo === \App\Enums\TipoVinculoProcesso::Apenso ? 'Apensos' : $tipoVinculo->rotulo().'s' }}: {{ $quantos }}</span>
                                    @endif
                                @endforeach
                                @if ($processo->segredo_justica)
                                    <span class="rounded-pill bg-areia px-3 py-1 text-base">Segredo de justiça</span>
                                @elseif ($processo->acessoRestrito())
                                    <span class="rounded-pill bg-areia px-3 py-1 text-base">{{ $processo->nivel_acesso->rotulo() }}</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="px-3 py-6 text-center text-texto-secundario">Nenhum processo encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 print:hidden">{{ $processos->links() }}</div>
</x-layouts.app>
