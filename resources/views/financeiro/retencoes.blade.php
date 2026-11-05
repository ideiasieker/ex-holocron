@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
@endphp

<x-layouts.app titulo="Regras de retenção">
    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave p-4 text-base text-acento-forte">{{ session('status') }}</p>
    @endif

    {{-- Descrição: a retenção vale para as receitas de todos os caixas e é transferida, já aprovada, para o caixa de destino. --}}
    <p class="mb-6 text-base text-texto-secundario">Cada receita lançada, em qualquer caixa, retém o percentual e transfere o valor para o caixa de destino. Lançamentos já feitos não mudam.</p>

    <section class="mb-8 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Nova regra de retenção</h2>
        <form method="POST" action="{{ route('financeiro.retencoes.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            <div class="md:col-span-2"><label for="nome" class="{{ $rotulo }}">Nome</label><input id="nome" name="nome" value="{{ old('nome') }}" required maxlength="120" class="{{ $campo }}"></div>
            <div><label for="percentual" class="{{ $rotulo }}">Percentual (%)</label><input id="percentual" name="percentual" type="number" step="0.01" min="0.01" max="100" value="{{ old('percentual') }}" required class="{{ $campo }}"></div>
            <div>
                <label for="caixa_destino_id" class="{{ $rotulo }}">Caixa de destino</label>
                <select id="caixa_destino_id" name="caixa_destino_id" required class="{{ $campo }}">
                    <option value="">Escolha</option>
                    @foreach ($caixas as $caixa)<option value="{{ $caixa->id }}" @selected((int) old('caixa_destino_id') === $caixa->id)>{{ $caixa->nome }}</option>@endforeach
                </select>
            </div>
            <div><label for="vigencia_inicio" class="{{ $rotulo }}">Vale a partir de</label><input id="vigencia_inicio" name="vigencia_inicio" type="date" value="{{ old('vigencia_inicio', today()->format('Y-m-d')) }}" required class="{{ $campo }}"></div>
            <div><label for="vigencia_fim" class="{{ $rotulo }}">Até (opcional)</label><input id="vigencia_fim" name="vigencia_fim" type="date" value="{{ old('vigencia_fim') }}" class="{{ $campo }}"></div>
            <label class="flex items-center gap-2 text-base md:col-span-2">
                <input type="hidden" name="excluir_salarios" value="0">
                <input type="checkbox" name="excluir_salarios" value="1" @checked(old('excluir_salarios', true)) class="size-4 accent-acento-forte">
                Excluir salários (lançamentos com categoria marcada como salário)
            </label>
            <div class="md:col-span-2"><button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Criar regra</button></div>
        </form>
    </section>

    <section class="space-y-3">
        @forelse ($regras as $regra)
            <article class="rounded-card bg-superficie p-4 shadow-suave">
                <details>
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2 text-base">
                        <span class="font-medium text-titulo">{{ $regra->nome }}</span>
                        <span class="text-texto-secundario">{{ number_format((float) $regra->percentual, 2, ',', '.') }}% → {{ $regra->caixaDestino?->nome }} · a partir de {{ $regra->vigencia_inicio->format('d/m/Y') }}{{ $regra->vigencia_fim ? ' até '.$regra->vigencia_fim->format('d/m/Y') : '' }}{{ $regra->ativo ? '' : ' · inativa' }}</span>
                    </summary>

                    <form method="POST" action="{{ route('financeiro.retencoes.update', $regra) }}" class="mt-4 grid gap-4 md:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <div class="md:col-span-2"><label class="{{ $rotulo }}">Nome</label><input name="nome" value="{{ $regra->nome }}" required maxlength="120" class="{{ $campo }}"></div>
                        <div><label class="{{ $rotulo }}">Percentual (%)</label><input name="percentual" type="number" step="0.01" min="0.01" max="100" value="{{ $regra->percentual }}" required class="{{ $campo }}"></div>
                        <div>
                            <label class="{{ $rotulo }}">Caixa de destino</label>
                            <select name="caixa_destino_id" required class="{{ $campo }}">
                                @foreach ($caixas as $caixa)<option value="{{ $caixa->id }}" @selected($regra->caixa_destino_id === $caixa->id)>{{ $caixa->nome }}</option>@endforeach
                            </select>
                        </div>
                        <div><label class="{{ $rotulo }}">Vale a partir de</label><input name="vigencia_inicio" type="date" value="{{ $regra->vigencia_inicio->format('Y-m-d') }}" required class="{{ $campo }}"></div>
                        <div><label class="{{ $rotulo }}">Até (opcional)</label><input name="vigencia_fim" type="date" value="{{ $regra->vigencia_fim?->format('Y-m-d') }}" class="{{ $campo }}"></div>
                        <label class="flex items-center gap-2 text-base md:col-span-2">
                            <input type="hidden" name="excluir_salarios" value="0">
                            <input type="checkbox" name="excluir_salarios" value="1" @checked($regra->excluir_salarios) class="size-4 accent-acento-forte">
                            Excluir salários
                        </label>
                        <label class="flex items-center gap-2 text-base md:col-span-2">
                            <input type="hidden" name="ativo" value="0">
                            <input type="checkbox" name="ativo" value="1" @checked($regra->ativo) class="size-4 accent-acento-forte">
                            Regra ativa
                        </label>
                        <div class="md:col-span-2"><button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar</button></div>
                    </form>

                    <form method="POST" action="{{ route('financeiro.retencoes.excluir', $regra) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="min-w-64 flex-1"><label class="{{ $rotulo }}">Motivo da exclusão</label><input name="motivo" required maxlength="500" class="{{ $campo }}"></div>
                        <button type="submit" class="rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir regra</button>
                    </form>
                </details>
            </article>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma regra de retenção cadastrada.</p>
        @endforelse
    </section>
</x-layouts.app>
