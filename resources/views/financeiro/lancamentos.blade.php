@php $real = fn ($valor): string => 'R$ '.number_format((float) $valor, 2, ',', '.'); @endphp

<x-layouts.app titulo="Lançamentos">
    <div class="mb-4 flex flex-wrap justify-end gap-3">
        <a href="{{ route('financeiro.estagiarios') }}" class="self-center text-base text-acento-forte hover:underline">Remuneração de estagiários</a>
        <x-exportar /></div>
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <form method="GET" action="{{ route('financeiro.lancamentos') }}" class="flex flex-wrap items-end gap-3" x-data>
            @foreach (['modo', 'data', 'de', 'ate'] as $campo)
                @if (request($campo))<input type="hidden" name="{{ $campo }}" value="{{ request($campo) }}">@endif
            @endforeach
            <input name="q" value="{{ request('q') }}" placeholder="Buscar descrição" aria-label="Buscar descrição" class="rounded-pill bg-superficie px-3 py-2 text-base outline-none">
            <select name="tipo" aria-label="Tipo" class="rounded-pill bg-superficie px-3 py-2 text-base outline-none" onchange="this.form.submit()">
                <option value="">Receitas e despesas</option>
                @foreach (\App\Enums\TipoLancamento::cases() as $tipo)
                    <option value="{{ $tipo->value }}" @selected(request('tipo') === $tipo->value)>{{ $tipo->rotulo() }}</option>
                @endforeach
            </select>
            <x-filtro-multiplo rotulo="Caixa" nome="caixa" :opcoes="$caixas->mapWithKeys(fn ($c) => [(string) $c->id => $c->nome])->all()" :selecionadas="array_map('strval', (array) request('caixa', []))" />
            <x-filtro-multiplo rotulo="Situação" nome="situacao" :opcoes="['pago' => 'Pago', 'a_pagar' => 'A pagar', 'vencido' => 'Vencidos']" :selecionadas="(array) request('situacao', [])" />
        </form>
        @can('financeiro.criar')
            <a data-personalizavel="financeiro.botao_novo" href="{{ route('financeiro.lancamentos.novo') }}" class="ml-auto rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">+ Novo lançamento</a>
        @endcan
    </div>

    <x-periodo-barra rota="financeiro.lancamentos" :modo="$modo" :periodo="$periodo" />

    <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-card bg-superficie p-4 shadow-suave"><p class="text-base text-texto-secundario">Receitas</p><p class="text-xl font-semibold text-titulo">{{ $real($receitas) }}</p></div>
        <div class="rounded-card bg-superficie p-4 shadow-suave"><p class="text-base text-texto-secundario">Despesas</p><p class="text-xl font-semibold text-titulo">{{ $real($despesas) }}</p></div>
        <div class="rounded-card bg-superficie p-4 shadow-suave"><p class="text-base text-texto-secundario">Resultado</p><p class="text-xl font-semibold text-titulo">{{ $real($receitas - $despesas) }}</p></div>
    </div>

    <section class="rounded-card bg-superficie p-4 shadow-suave">
        <ul class="space-y-1 text-base">
            @forelse ($lancamentos as $lancamento)
                <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span class="w-24 text-texto-secundario">{{ $lancamento->data_competencia->format('d/m/Y') }}</span>
                    <a href="{{ route('financeiro.lancamentos.show', $lancamento) }}" class="min-w-64 flex-1 hover:underline">
                        {{ $lancamento->descricao }}
                        @if ($lancamento->total_parcelas)<span class="text-base text-texto-secundario">({{ $lancamento->parcela }}/{{ $lancamento->total_parcelas }})</span>@endif
                        @if ($lancamento->honorario)<span class="rounded-pill bg-acento-suave px-2 text-base">honorário</span>@endif
                    </a>
                    <span class="text-base text-texto-secundario">{{ $lancamento->contato?->nome }}</span>
                    <span class="w-32 text-base">{{ $lancamento->situacao->rotulo() }}</span>
                    <span @class(['w-32 text-right font-medium', 'text-red-700' => $lancamento->tipo === \App\Enums\TipoLancamento::Despesa])>{{ $lancamento->tipo === \App\Enums\TipoLancamento::Despesa ? '− ' : '' }}{{ $real($lancamento->valor) }}</span>
                </li>
            @empty
                <li class="text-texto-suave">Nenhum lançamento no período.</li>
            @endforelse
        </ul>
        <div class="mt-4">{{ $lancamentos->links() }}</div>
    </section>
</x-layouts.app>
