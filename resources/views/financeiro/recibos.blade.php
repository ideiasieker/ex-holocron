<x-layouts.app titulo="Recibos">
    <p class="mb-4 text-base text-texto-secundario">Pagamentos recebidos. Abra um lançamento para emitir o recibo.</p>

    <div class="overflow-x-auto rounded-card border border-borda p-4">
        <table class="lista-cartoes w-full text-left text-base">
            <thead>
                <tr>
                    <th scope="col" class="px-3 py-2 font-bold">Data do pagamento</th>
                    <th scope="col" class="px-3 py-2 font-bold">Cliente</th>
                    <th scope="col" class="px-3 py-2 font-bold">Descrição</th>
                    <th scope="col" class="px-3 py-2 text-right font-bold">Valor</th>
                    <th scope="col" class="px-3 py-2 font-bold"><span class="sr-only">Ações</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @forelse ($lancamentos as $lancamento)
                    <tr class="hover:bg-areia-clara">
                        <td class="px-3 py-2" data-rotulo="Data do pagamento">{{ $lancamento->data_pagamento?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2" data-rotulo="Cliente">{{ $lancamento->contato?->nome ?? '—' }}</td>
                        <td class="px-3 py-2" data-rotulo="Descrição">{{ $lancamento->descricao }}</td>
                        <td class="px-3 py-2 text-right tabular-nums" data-rotulo="Valor">R$ {{ number_format((float) ((float) $lancamento->valor_pago > 0 ? $lancamento->valor_pago : $lancamento->valor), 2, ',', '.') }}</td>
                        <td class="px-3 py-2 text-right" data-rotulo="">
                            <a href="{{ route('financeiro.lancamentos.recibo', $lancamento) }}" target="_blank" title="Emitir recibo" aria-label="Emitir recibo" class="inline-flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="documento" /></a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-2 text-texto-suave">Nenhum pagamento recebido ainda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $lancamentos->links() }}</div>
</x-layouts.app>
