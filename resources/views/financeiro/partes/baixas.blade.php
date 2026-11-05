{{-- Lançamentos de um cliente ou de um processo, com saldo e baixa (parcial ou total). Recebe $lancamentos e $formas. --}}
<section class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-baixas">
    <h2 id="titulo-baixas" class="mb-4 font-semibold text-titulo">Lançamentos e baixas</h2>
    @forelse ($lancamentos as $lancamento)
        @php($saldo = (float) $lancamento->valor - (float) $lancamento->valor_pago)
        <div class="mb-4 border-b border-borda pb-4 last:border-0">
            <p class="text-base">
                <span class="font-medium">{{ $lancamento->descricao }}</span>
                · {{ \App\Support\Avisos::dinheiro($lancamento->valor) }}
                · pago {{ \App\Support\Avisos::dinheiro($lancamento->valor_pago) }}
                · saldo {{ \App\Support\Avisos::dinheiro($saldo) }}
                · <span class="text-texto-secundario">{{ $lancamento->situacao->rotulo() }}</span>
            </p>
            @if ($saldo > 0.005 && auth()->user()->eAdministrador())
                <form method="POST" action="{{ route('financeiro.lancamentos.pagar', $lancamento) }}" class="mt-2 flex flex-wrap items-end gap-2 text-base">
                    @csrf
                    <label class="flex flex-col">Valor
                        <input name="valor" value="{{ number_format($saldo, 2, ',', '.') }}" class="rounded-pill bg-areia-clara px-3 py-1 outline-none" inputmode="decimal">
                    </label>
                    <label class="flex flex-col">Data
                        <input name="data_pagamento" type="date" value="{{ today()->format('Y-m-d') }}" class="rounded-pill bg-areia-clara px-3 py-1 outline-none">
                    </label>
                    <label class="flex flex-col">Forma
                        <select name="forma_pagamento_id" class="rounded-pill bg-areia-clara px-3 py-1 outline-none">
                            <option value="">—</option>
                            @foreach ($formas as $forma)
                                <option value="{{ $forma->id }}" @selected((int) $lancamento->forma_pagamento_id === $forma->id)>{{ $forma->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="rounded-pill bg-acento px-4 py-1 font-semibold text-titulo hover:bg-acento-texto">Dar baixa</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-base text-texto-suave">Nenhum lançamento.</p>
    @endforelse
</section>
