<x-layouts.app titulo="Livro Caixa" sem-titulo>
    <div class="mb-4 flex justify-end gap-3 text-base">
        <a href="{{ route('financeiro.transferencias.index') }}" class="text-acento-forte hover:underline">Transferências entre caixas</a>
    </div>
    @php
        $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.');
        $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    @endphp

    {{-- Indicadores da busca atual: faturamento do escritório, dos caixas Djuric Advocacia e Criminal, e saldo do caixa Impostos. --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Faturamento total do escritório</p>
            <p class="text-xl font-semibold text-titulo">{{ $real($kpis['faturamento_total']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Caixa Djuric Advocacia</p>
            <p class="text-xl font-semibold text-titulo">{{ $real($kpis['faturamento_djuric']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Caixa Criminal</p>
            <p class="text-xl font-semibold text-titulo">{{ $real($kpis['faturamento_criminal']) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Caixa Impostos</p>
            <p @class(['text-xl font-semibold', 'text-green-700' => $kpis['saldo_impostos'] >= 0, 'text-red-700' => $kpis['saldo_impostos'] < 0])>{{ $real($kpis['saldo_impostos']) }}</p>
        </div>
    </div>

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="GET" action="{{ route('financeiro.livro-caixa') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave print:hidden"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }">
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input id="q" name="q" x-ref="termo" value="{{ $filtros['q'] ?? '' }}" autocomplete="off"
                placeholder="Descrição, nome, CPF/CNPJ, processo, pasta, valor ou data (dd/mm/aaaa)"
                @input.debounce.300ms="enviar()" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
        </div>
        <div>
            <label for="de" class="mb-1 block text-base font-medium">De</label>
            <input id="de" type="date" name="de" value="{{ $filtros['de'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
        </div>
        <div>
            <label for="ate" class="mb-1 block text-base font-medium">Até</label>
            <input id="ate" type="date" name="ate" value="{{ $filtros['ate'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
        </div>
        <div>
            <label for="tipo" class="mb-1 block text-base font-medium">Tipo</label>
            <select id="tipo" name="tipo" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                <option value="receita" @selected(($filtros['tipo'] ?? '') === 'receita')>Entrada</option>
                <option value="despesa" @selected(($filtros['tipo'] ?? '') === 'despesa')>Saída</option>
            </select>
        </div>
        <div>
            <label for="situacao" class="mb-1 block text-base font-medium">Situação</label>
            <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                @foreach (\App\Enums\SituacaoLancamento::cases() as $situacao)
                    <option value="{{ $situacao->value }}" @selected(($filtros['situacao'] ?? '') === $situacao->value)>{{ $situacao->rotulo() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="por_pagina" class="mb-1 block text-base font-medium">Por página</label>
            <select id="por_pagina" name="por_pagina" @change="$root.submit()" class="{{ $seletor }}">
                @foreach ([10, 25, 50, 100] as $opcao)
                    <option value="{{ $opcao }}" @selected((int) ($filtros['por_pagina'] ?? 25) === $opcao)>{{ $opcao }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button data-personalizavel="financeiro.livro_caixa.botao_buscar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
    </form>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">
            {{ $lancamentos->total() }} {{ $lancamentos->total() === 1 ? 'lançamento' : 'lançamentos' }}
            · Entradas pagas: <span class="font-semibold text-titulo">{{ $real($totalReceitas) }}</span>
            · Saídas pagas: <span class="font-semibold text-red-700">{{ $real($totalDespesas) }}</span>
            · Saldo: <span class="font-semibold text-titulo">{{ $real($totalReceitas - $totalDespesas) }}</span>
        </p>
        <div class="flex items-center gap-2 text-base print:hidden">
            <x-exportar :imprimir="false" />
            <button data-personalizavel="financeiro.livro_caixa.botao_imprimir" type="button" onclick="window.print()" title="Imprimir lista" aria-label="Imprimir lista" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="imprimir" /></button>
        </div>
    </div>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave print:shadow-none">
        <table class="lista-cartoes w-full min-w-[60rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <x-coluna-ordenavel campo="data" rotulo="Data" />
                    <x-coluna-ordenavel campo="descricao" rotulo="Descrição" />
                    <x-coluna-ordenavel campo="contato" rotulo="Contato" />
                    <th scope="col" class="px-4 py-3 font-medium">Processo</th>
                    <x-coluna-ordenavel campo="situacao" rotulo="Situação" />
                    <x-coluna-ordenavel campo="entrada" rotulo="Entrada" alinhar="right" />
                    <x-coluna-ordenavel campo="saida" rotulo="Saída" alinhar="right" />
                </tr>
            </thead>
            <tbody>
                @forelse ($lancamentos as $lancamento)
                    @php
                        $entrada = $lancamento->tipo === \App\Enums\TipoLancamento::Receita;
                        $dataLancamento = $lancamento->data_pagamento ?? $lancamento->data_vencimento ?? $lancamento->data_competencia;
                    @endphp
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-4 py-3">{{ $dataLancamento?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('financeiro.lancamentos.show', $lancamento) }}" class="font-semibold text-titulo hover:underline">{{ $lancamento->descricao }}</a>
                            @if ($lancamento->categoria)
                                <p class="text-base text-texto-secundario">{{ $lancamento->categoria }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            {{ $lancamento->contato?->nome ?? '—' }}
                            @if ($lancamento->contato?->cpf_cnpj)
                                <p class="text-base text-texto-secundario">{{ $lancamento->contato->cpfCnpjFormatado() }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($lancamento->processo)
                                {{ $lancamento->processo->numeroCnjFormatado() ?? $lancamento->processo->codigo_pasta ?? $lancamento->processo->objeto }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $lancamento->situacao->rotulo() }}</td>
                        <td class="px-4 py-3 text-right">{{ $entrada ? $real($lancamento->valor) : '' }}</td>
                        <td class="px-4 py-3 text-right text-red-700">{{ $entrada ? '' : $real($lancamento->valor) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-texto-secundario">Nenhum lançamento encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6 print:hidden">{{ $lancamentos->links() }}</div>

    @can('administrar-financeiro')
        {{-- Bloqueios de honorários (D20 a D25, D46) --}}
        <section data-personalizavel="financeiro.livro_caixa.bloco_honorarios_bloqueados_por_atraso" class="mt-8 rounded-card bg-superficie p-6 shadow-suave print:hidden">
            <h2 class="mb-1 font-semibold text-titulo">Honorários bloqueados por atraso</h2>
            <p class="mb-4 text-base text-texto-secundario">Tarefa ou prazo atrasado retém só os honorários daquele processo. Salário não é afetado. Ao liberar, os valores retidos voltam a ser pagos.</p>
            <ul class="space-y-2 text-base">
                @forelse ($bloqueios as $bloqueio)
                    <li class="flex flex-wrap items-center gap-3">
                        <span class="w-40 font-medium">{{ $bloqueio->usuario->name }}</span>
                        <span class="flex-1">{{ $bloqueio->motivo->rotulo() }} · {{ $bloqueio->processo?->numeroCnjFormatado() ?? $bloqueio->processo?->objeto }}</span>
                        <form method="POST" action="{{ route('financeiro.bloqueios.liberar', $bloqueio) }}" class="flex gap-2">
                            @csrf
                            <input name="observacao" maxlength="500" placeholder="Observação (opcional)" aria-label="Observação" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                            <button class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo"><x-icone nome="liberar" pequeno class="inline align-[-0.15em]" /> Liberar</button>
                        </form>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhum bloqueio ativo.</li>
                @endforelse
            </ul>
        </section>
    @endcan
</x-layouts.app>
