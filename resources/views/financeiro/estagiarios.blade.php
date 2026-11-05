<x-layouts.app titulo="Remuneração de estagiários">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('financeiro.estagiarios') }}" class="flex flex-wrap items-end gap-3">
            <label class="text-base"><span class="mb-1 block text-texto-secundario">De</span>
                <input name="de" type="date" value="{{ $de->format('Y-m-d') }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block text-texto-secundario">Até</span>
                <input name="ate" type="date" value="{{ $ate->format('Y-m-d') }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block text-texto-secundario">Estagiário</span>
                <select name="estagiario" class="{{ $campo }}">
                    <option value="">Todos</option>
                    @foreach ($estagiarios as $pessoa)
                        <option value="{{ $pessoa->id }}" @selected(($filtros['estagiario'] ?? null) == $pessoa->id)>{{ $pessoa->name }}</option>
                    @endforeach
                </select></label>
            <button data-personalizavel="financeiro.estagiarios.botao_ver" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver</button>
        </form>
        <x-exportar />
    </div>

    <section data-personalizavel="financeiro.estagiarios.bloco_total_por_estagiario" class="mb-6 max-w-3xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-3 font-semibold text-titulo">Total por estagiário</h2>
        <ul class="space-y-1 text-base">
            @forelse ($totais as $estagiarioId => $total)
                <li class="flex justify-between rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span>{{ $estagiarios->firstWhere('id', $estagiarioId)?->name ?? 'Estagiário removido' }}</span>
                    <span class="tabular-nums font-semibold">R$ {{ number_format($total, 2, ',', '.') }}</span>
                </li>
            @empty
                <li class="px-3 py-2 text-texto-suave">Nenhum salário de estagiário no período.</li>
            @endforelse
        </ul>
    </section>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[40rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th class="px-4 py-3 font-medium">Estagiário</th>
                    <th class="px-4 py-3 font-medium">Competência</th>
                    <th class="px-4 py-3 font-medium">Descrição</th>
                    <th class="px-4 py-3 font-medium">Situação</th>
                    <th class="px-4 py-3 text-right font-medium">Valor</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lancamentos as $lancamento)
                    <tr class="hover:bg-areia-clara">
                        <td class="px-4 py-3">{{ $lancamento->estagiario?->name }}</td>
                        <td class="px-4 py-3">{{ $lancamento->data_competencia?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $lancamento->descricao }}</td>
                        <td class="px-4 py-3">{{ $lancamento->situacao->rotulo() }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">R$ {{ number_format((float) $lancamento->valor, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-texto-secundario">Nada no período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
