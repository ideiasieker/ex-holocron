@php $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.'); @endphp

<x-layouts.app titulo="Lançamento">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
        <div class="flex flex-wrap items-start gap-4">
            <div class="flex-1">
                <h2 class="text-lg font-semibold text-titulo">{{ $lancamento->descricao }}</h2>
                <p class="text-base text-texto-secundario">
                    {{ $lancamento->tipo->rotulo() }}{{ $lancamento->honorario ? ' · honorário' : '' }}{{ $lancamento->categoria ? ' · '.$lancamento->categoria : '' }}
                    @if ($lancamento->total_parcelas) · parcela {{ $lancamento->parcela }}/{{ $lancamento->total_parcelas }} @endif
                </p>
            </div>
            <p class="text-2xl font-semibold text-titulo">{{ $real($lancamento->valor) }}</p>
        </div>

        <dl class="mt-4 grid gap-3 text-base md:grid-cols-3">
            <div><dt class="text-texto-secundario">Situação</dt><dd>{{ $lancamento->situacao->rotulo() }}</dd></div>
            <div><dt class="text-texto-secundario">Competência</dt><dd>{{ $lancamento->data_competencia->format('d/m/Y') }}</dd></div>
            <div><dt class="text-texto-secundario">Vencimento</dt><dd>{{ $lancamento->data_vencimento?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-texto-secundario">Pagamento</dt><dd>{{ $lancamento->data_pagamento?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-texto-secundario">Cliente</dt><dd>{{ $lancamento->contato?->nome ?? '—' }}</dd></div>
            <div><dt class="text-texto-secundario">Processo</dt><dd>
                @if ($lancamento->processo)<a href="{{ route('processos.show', $lancamento->processo) }}" class="text-acento-forte hover:underline">{{ $lancamento->processo->numeroCnjFormatado() ?? $lancamento->processo->objeto }}</a>
                @else — @endif
            </dd></div>
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            @if (in_array($lancamento->situacao, [\App\Enums\SituacaoLancamento::Previsto, \App\Enums\SituacaoLancamento::Atrasado], true) && ! $veTudo)
                @can('financeiro.editar')
                    <form method="POST" action="{{ route('financeiro.lancamentos.informar', $lancamento) }}">@csrf<button data-personalizavel="financeiro.lancamento.botao_informar_pagamento" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo">Informar pagamento</button></form>
                @endcan
            @endif
            @if ($veTudo && $lancamento->situacao !== \App\Enums\SituacaoLancamento::Pago && $lancamento->situacao !== \App\Enums\SituacaoLancamento::Cancelado)
                <form method="POST" action="{{ route('financeiro.lancamentos.pagar', $lancamento) }}" class="flex items-center gap-2">
                    @csrf
                    <input type="date" name="data_pagamento" value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" aria-label="Data do pagamento" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                    <button data-personalizavel="financeiro.lancamento.botao_situacao_app_enums_situacaolancamento_pagamentoinformado_aprovar_e_dar_baixa_dar_baixa" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo">{{ $lancamento->situacao === \App\Enums\SituacaoLancamento::PagamentoInformado ? 'Aprovar e dar baixa' : 'Dar baixa' }}</button>
                </form>
            @endif
        </div>
    </section>

    @if ($lancamento->exigeRateio())
        <section data-personalizavel="financeiro.lancamento.bloco_rateio" class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Rateio</h2>
            <p class="mb-4 text-base text-texto-secundario">{{ $lancamento->regraRateio ? 'Regra: '.$lancamento->regraRateio->nome.'. O resultado fica congelado; mudar a regra só afeta lançamentos futuros.' : 'Sem regra de rateio: pagamento e rateio bloqueados (D19).' }}</p>

            @if ($veTudo && ! $lancamento->regraRateio)
                <form method="POST" action="{{ route('financeiro.lancamentos.regra', $lancamento) }}" class="mb-4 flex flex-wrap gap-2">
                    @csrf
                    <select name="regra_rateio_id" required aria-label="Regra de rateio" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                        @foreach ($regras as $regra)<option value="{{ $regra->id }}">{{ $regra->nome }}</option>@endforeach
                    </select>
                    <button data-personalizavel="financeiro.lancamento.botao_aplicar_regra" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo">Aplicar regra</button>
                </form>
            @endif

            <ul class="space-y-2 text-base">
                @forelse ($linhas as $linha)
                    <li class="flex flex-wrap items-center gap-3">
                        <span class="flex-1">{{ $nomes[$linha->beneficiario_tipo->value][$linha->beneficiario_id] ?? '—' }} <span class="text-base text-texto-secundario">{{ $linha->beneficiario_tipo === \App\Enums\TipoBeneficiario::Contato ? '(indicação)' : '' }}</span></span>
                        <span class="w-16 text-right text-texto-secundario">{{ number_format((float) $linha->percentual_aplicado, 2, ',', '.') }}%</span>
                        <span class="w-28 text-right font-medium">{{ $real($linha->valor_aplicado) }}</span>
                        <span class="w-24 text-base">{{ $linha->situacao->rotulo() }}</span>
                        @if ($veTudo && in_array($linha->situacao, [\App\Enums\SituacaoRateio::Previsto, \App\Enums\SituacaoRateio::Liberado], true) && $lancamento->situacao === \App\Enums\SituacaoLancamento::Pago)
                            <form method="POST" action="{{ route('financeiro.honorarios.pagar', $linha) }}">@csrf<button class="text-base text-acento-forte hover:underline"><x-icone nome="pagar" pequeno class="inline align-[-0.15em]" /> Pagar</button></form>
                        @endif
                    </li>
                @empty
                    <li class="text-texto-suave">{{ $lancamento->regraRateio ? 'Você não tem parte neste rateio.' : 'Rateio ainda não calculado.' }}</li>
                @endforelse
            </ul>
        </section>
    @endif

    <a href="{{ route('financeiro.lancamentos') }}" class="mt-6 inline-block text-base text-acento-forte hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar aos lançamentos</a>
</x-layouts.app>
