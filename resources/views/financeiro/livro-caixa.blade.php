@php
    $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.');
    $saldo = $saldoAnterior;
@endphp

<x-layouts.app titulo="Livro Caixa">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <a href="{{ route('financeiro.livro-caixa', ['data' => $mes->copy()->subMonth()->format('Y-m-d')]) }}" class="rounded-pill bg-superficie px-3 py-2 text-sm hover:bg-acento-suave" aria-label="Mês anterior">‹</a>
        <h2 class="font-semibold text-titulo">{{ ucfirst($mes->translatedFormat('F \d\e Y')) }}</h2>
        <a href="{{ route('financeiro.livro-caixa', ['data' => $mes->copy()->addMonth()->format('Y-m-d')]) }}" class="rounded-pill bg-superficie px-3 py-2 text-sm hover:bg-acento-suave" aria-label="Próximo mês">›</a>
        <p class="ml-auto text-sm">Saldo anterior: <span class="font-semibold">{{ $real($saldoAnterior) }}</span></p>
    </div>

    <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
        <ul class="space-y-1 text-sm">
            <li class="flex gap-3 px-3 text-xs text-texto-secundario"><span class="w-24">Pago em</span><span class="flex-1">Descrição</span><span class="w-28 text-right">Entrada</span><span class="w-28 text-right">Saída</span><span class="w-32 text-right">Saldo</span></li>
            @forelse ($movimentos as $movimento)
                @php $entrada = $movimento->tipo === \App\Enums\TipoLancamento::Receita; $saldo += $entrada ? (float) $movimento->valor : -(float) $movimento->valor; @endphp
                <li class="flex gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span class="w-24 text-texto-secundario">{{ $movimento->data_pagamento->format('d/m/Y') }}</span>
                    <a href="{{ route('financeiro.lancamentos.show', $movimento) }}" class="flex-1 hover:underline">{{ $movimento->descricao }} <span class="text-xs text-texto-secundario">{{ $movimento->contato?->nome }}</span></a>
                    <span class="w-28 text-right">{{ $entrada ? $real($movimento->valor) : '' }}</span>
                    <span class="w-28 text-right text-red-700">{{ $entrada ? '' : $real($movimento->valor) }}</span>
                    <span class="w-32 text-right font-medium">{{ $real($saldo) }}</span>
                </li>
            @empty
                <li class="px-3 text-texto-suave">Nenhum pagamento no mês.</li>
            @endforelse
        </ul>
        <p class="mt-4 px-3 text-right text-sm">Saldo final: <span class="font-semibold text-titulo">{{ $real($saldo) }}</span></p>
    </section>

    @can('administrar-financeiro')
        {{-- Bloqueios de honorários (D20 a D25, D46) --}}
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Honorários bloqueados por atraso</h2>
            <p class="mb-4 text-xs text-texto-secundario">Tarefa ou prazo atrasado retém só os honorários daquele processo. Salário não é afetado. Ao liberar, os valores retidos voltam a ser pagos.</p>
            <ul class="space-y-2 text-sm">
                @forelse ($bloqueios as $bloqueio)
                    <li class="flex flex-wrap items-center gap-3">
                        <span class="w-40 font-medium">{{ $bloqueio->usuario->name }}</span>
                        <span class="flex-1">{{ $bloqueio->motivo->rotulo() }} · {{ $bloqueio->processo ? ($bloqueio->processo->numeroCnjFormatado() ?? $bloqueio->processo->objeto) : 'caso' }} · desde {{ $bloqueio->created_at->format('d/m/Y') }}</span>
                        <form method="POST" action="{{ route('financeiro.bloqueios.liberar', $bloqueio) }}" class="flex gap-2">
                            @csrf
                            <input name="observacao" maxlength="500" placeholder="Observação (opcional)" aria-label="Observação" class="rounded-pill bg-areia-clara px-3 py-1 text-sm outline-none">
                            <button class="rounded-pill bg-acento px-3 py-1 text-xs font-semibold text-titulo">Liberar</button>
                        </form>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhum bloqueio ativo.</li>
                @endforelse
            </ul>
        </section>
    @endcan
</x-layouts.app>
