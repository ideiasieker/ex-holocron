@php
    $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.');
    $pago = \App\Enums\SituacaoLancamento::Pago;
@endphp

<x-layouts.app titulo="Lançamentos" sem-titulo>
    {{-- Indicadores do período: entradas e saídas, recebidas/pagas e a receber/pagar. --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Entradas recebidas</p>
            <p class="text-xl font-semibold text-green-700">{{ $real($kpis['entradas_recebidas']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Entradas a receber</p>
            <p class="text-xl font-semibold text-texto-secundario">{{ $real($kpis['entradas_previstas']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Saídas pagas</p>
            <p class="text-xl font-semibold text-red-700">{{ $real($kpis['saidas_pagas']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Saídas a pagar</p>
            <p class="text-xl font-semibold text-texto-secundario">{{ $real($kpis['saidas_a_pagar']) }}</p>
        </div>
    </div>

    {{-- Busca e filtros, com o período. --}}
    <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
        <form method="GET" action="{{ route('financeiro.lancamentos') }}" class="flex flex-wrap items-end gap-3" x-data>
            @foreach (['modo', 'data', 'de', 'ate', 'por_pagina'] as $campo)
                @if (request($campo))<input type="hidden" name="{{ $campo }}" value="{{ request($campo) }}">@endif
            @endforeach
            <div class="min-w-64 flex-1">
                <label for="busca-lancamento" class="mb-1 block text-base font-medium">Buscar</label>
                <input id="busca-lancamento" name="q" value="{{ request('q') }}" placeholder="Descrição do lançamento" autocomplete="off"
                    class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
            </div>
            <div>
                <label for="filtro-tipo" class="mb-1 block text-base font-medium">Tipo</label>
                <select id="filtro-tipo" name="tipo" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none" onchange="this.form.submit()">
                    <option value="">Entradas e saídas</option>
                    @foreach (\App\Enums\TipoLancamento::cases() as $tipo)
                        <option value="{{ $tipo->value }}" @selected(request('tipo') === $tipo->value)>{{ $tipo->rotulo() }}</option>
                    @endforeach
                </select>
            </div>
            <x-filtro-multiplo rotulo="Caixa" nome="caixa" :opcoes="$caixas->mapWithKeys(fn ($c) => [(string) $c->id => $c->nome])->all()" :selecionadas="array_map('strval', (array) request('caixa', []))" />
            <x-filtro-multiplo rotulo="Situação" nome="situacao" :opcoes="['pago' => 'Pago', 'a_pagar' => 'A pagar', 'vencido' => 'Vencidos']" :selecionadas="(array) request('situacao', [])" />
            <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold">Buscar</button></noscript>
        </form>
        <div class="mt-4">
            <x-periodo-barra rota="financeiro.lancamentos" :modo="$modo" :periodo="$periodo" />
        </div>
    </section>

    {{-- Contagem, quantidade por página, exportação e novo lançamento na mesma linha. --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">
            Mostrando {{ $lancamentos->firstItem() ?? 0 }} a {{ $lancamentos->lastItem() ?? 0 }} de {{ $lancamentos->total() }} lançamentos
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('financeiro.lancamentos') }}" class="flex items-center gap-2 text-base">
                @foreach (request()->except(['por_pagina', 'page']) as $parametro => $valor)
                    @if (! is_array($valor))<input type="hidden" name="{{ $parametro }}" value="{{ $valor }}">@endif
                @endforeach
                <label for="por-pagina-lancamentos" class="text-texto-secundario">Por página</label>
                <select id="por-pagina-lancamentos" name="por_pagina" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                    @foreach ([10, 25, 50, 100] as $opcao)
                        <option value="{{ $opcao }}" @selected((int) (request('por_pagina', 25)) === $opcao)>{{ $opcao }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('financeiro.estagiarios') }}" class="text-base text-acento-forte hover:underline">Remuneração de estagiários</a>
            <x-exportar />
            @can('financeiro.criar')
                <a data-personalizavel="financeiro.botao_novo" href="{{ route('financeiro.lancamentos.novo') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Novo lançamento</a>
            @endcan
        </div>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[64rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr class="border-b border-borda">
                    <th scope="col" class="px-4 py-3 font-medium">Data</th>
                    <th scope="col" class="px-4 py-3 font-medium">Descrição</th>
                    <th scope="col" class="px-4 py-3 font-medium">Cliente</th>
                    <th scope="col" class="px-4 py-3 font-medium">Processo</th>
                    <th scope="col" class="px-4 py-3 font-medium">Forma</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">Valor</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">Pago</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">Saldo</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @forelse ($lancamentos as $lancamento)
                    @php
                        $ehEntrada = $lancamento->tipo === \App\Enums\TipoLancamento::Receita;
                        $quitado = $lancamento->situacao === $pago;
                        $saldo = max(0, (float) $lancamento->valor - (float) $lancamento->valor_pago);
                    @endphp
                    <tr @class([
                        'hover:bg-areia-clara',
                        'text-green-700' => $ehEntrada && $quitado,
                        'text-red-700' => ! $ehEntrada && $quitado,
                        'text-texto-secundario' => ! $quitado,
                    ])>
                        <td class="whitespace-nowrap px-4 py-3">{{ $lancamento->data_competencia->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('financeiro.lancamentos.show', $lancamento) }}" class="font-medium hover:underline">{{ $lancamento->descricao }}</a>
                            @if ($lancamento->total_parcelas)<span class="text-texto-secundario">({{ $lancamento->parcela }}/{{ $lancamento->total_parcelas }})</span>@endif
                            @if ($lancamento->honorario)<span class="ml-1 rounded-pill bg-acento-suave px-2 text-base">honorário</span>@endif
                        </td>
                        <td class="px-4 py-3">{{ $lancamento->contato?->nome ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $lancamento->processo?->numeroCnjFormatado() ?? $lancamento->processo?->codigo_pasta ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $lancamento->formaPagamento?->nome ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $lancamento->situacao->rotulo() }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $ehEntrada ? '' : '− ' }}{{ $real($lancamento->valor) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $real($lancamento->valor_pago) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $real($saldo) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-6 text-center text-texto-secundario">Nenhum lançamento no período.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $lancamentos->links() }}</div>
</x-layouts.app>
