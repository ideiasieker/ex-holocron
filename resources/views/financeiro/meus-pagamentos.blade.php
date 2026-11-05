@php $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.'); @endphp

<x-layouts.app titulo="Meus pagamentos" sem-titulo>
    <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">Já pago</p>
            <p class="text-xl font-semibold text-green-700">{{ $real($pago) }}</p>
        </div>
        <div class="rounded-card bg-superficie p-4 shadow-suave">
            <p class="text-base text-texto-secundario">A pagar</p>
            <p class="text-xl font-semibold text-texto-secundario">{{ $real($aPagar) }}</p>
        </div>
    </div>

    {{-- Acerto do mês: dia do piso, dia da divisão parcial e último dia, conforme a regra de rateio. --}}
    <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave" aria-labelledby="titulo-previsao">
        <h2 id="titulo-previsao" class="mb-3 font-semibold text-titulo">Acerto do mês: {{ $referencia->format('m/Y') }}</h2>
        @forelse ($previsao as $parte)
            <p class="flex justify-between border-b border-borda py-2 text-base last:border-0">
                <span>{{ \Carbon\Carbon::parse($parte['data'])->format('d/m/Y') }} · {{ $parte['descricao'] }}</span>
                <span class="font-medium text-titulo">{{ $real($parte['valor']) }}</span>
            </p>
        @empty
            <p class="text-base text-texto-suave">Nada rateado neste mês.</p>
        @endforelse
    </section>

    <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave">
        <form method="GET" action="{{ route('financeiro.meus-pagamentos') }}" class="flex flex-wrap items-end gap-3 text-base">
            <div>
                <label for="filtro-mes" class="mb-1 block font-medium">Mês</label>
                <select id="filtro-mes" name="mes" class="rounded-pill bg-areia-clara px-3 py-2 outline-none">
                    <option value="">Todos</option>
                    @foreach (range(1, 12) as $mes)
                        <option value="{{ $mes }}" @selected((int) ($filtros['mes'] ?? 0) === $mes)>{{ str_pad((string) $mes, 2, '0', STR_PAD_LEFT) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filtro-ano" class="mb-1 block font-medium">Ano</label>
                <input id="filtro-ano" name="ano" type="number" min="2000" max="2100" value="{{ $filtros['ano'] ?? now()->year }}" class="w-28 rounded-pill bg-areia-clara px-3 py-2 outline-none">
            </div>
            <div>
                <label for="filtro-data" class="mb-1 block font-medium">Data específica</label>
                <input id="filtro-data" name="data" type="date" value="{{ $filtros['data'] ?? '' }}" class="rounded-pill bg-areia-clara px-3 py-2 outline-none">
            </div>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Filtrar</button>
        </form>
    </section>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[40rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr class="border-b border-borda">
                    <th scope="col" class="px-4 py-3 font-medium">Competência</th>
                    <th scope="col" class="px-4 py-3 font-medium">Lançamento</th>
                    <th scope="col" class="px-4 py-3 font-medium">Categoria</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">Minha parte</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @forelse ($linhas as $linha)
                    @php($pagoLinha = $linha->situacao === \App\Enums\SituacaoRateio::Pago)
                    <tr @class(['hover:bg-areia-clara', 'text-green-700' => $pagoLinha, 'text-texto-secundario' => ! $pagoLinha])>
                        <td class="whitespace-nowrap px-4 py-3">{{ $linha->lancamento?->data_competencia?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $linha->lancamento?->descricao ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $linha->lancamento?->categoria ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $real($linha->valor_aplicado) }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $linha->situacao->rotulo() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-texto-secundario">Nenhum pagamento neste período.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $linhas->links() }}</div>
</x-layouts.app>
