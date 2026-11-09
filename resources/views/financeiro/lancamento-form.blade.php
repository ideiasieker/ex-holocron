@php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

<x-layouts.app titulo="Novo lançamento">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('financeiro.lancamentos.store') }}" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave" x-data="{ tipo: @js(old('tipo', 'receita')), n: {{ (int) old('parcelas', 1) }} }">
        @csrf
        <div class="flex flex-wrap gap-4 text-base">
            @foreach (\App\Enums\TipoLancamento::cases() as $tipo)
                <label class="flex items-center gap-2"><input type="radio" name="tipo" value="{{ $tipo->value }}" x-model="tipo" class="accent-acento-forte"> {{ $tipo->rotulo() }}</label>
            @endforeach
            <label class="flex items-center gap-2" x-show="tipo === 'receita'"><input type="checkbox" name="honorario" value="1" @checked(old('honorario')) class="accent-acento-forte"> É honorário (entra no rateio)</label>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2"><label for="descricao" class="mb-1 block text-base font-medium">Descrição</label><input id="descricao" name="descricao" value="{{ old('descricao') }}" required maxlength="255" class="{{ $campo }}"></div>
            <div><label for="valor" class="mb-1 block text-base font-medium">Valor total (R$)</label><input id="valor" name="valor" value="{{ old('valor') }}" required inputmode="decimal" placeholder="2.500,00" class="{{ $campo }}"></div>
            <div><label for="parcelas" class="mb-1 block text-base font-medium">Parcelas</label><input id="parcelas" name="parcelas" type="number" min="1" max="24" value="{{ old('parcelas', 1) }}" x-model.number="n" class="{{ $campo }}"></div>
            <div class="md:col-span-2" x-show="n > 1" x-cloak>
                <p class="mb-2 text-base text-texto-secundario">Confira as parcelas. Deixe em branco para dividir igualmente e usar datas mensais a partir do vencimento.</p>
                <div class="space-y-2">
                    @for ($parcela = 1; $parcela <= 24; $parcela++)
                        <div class="grid grid-cols-3 gap-3" x-show="n >= {{ $parcela }}">
                            <span class="self-center text-base">{{ $parcela }}ª parcela</span>
                            <input name="parcelas_data[]" type="date" value="{{ old('parcelas_data.'.($parcela - 1)) }}" class="{{ $campo }}" aria-label="Data da {{ $parcela }}ª parcela">
                            <input name="parcelas_valor[]" value="{{ old('parcelas_valor.'.($parcela - 1)) }}" placeholder="Valor" inputmode="decimal" class="{{ $campo }}" aria-label="Valor da {{ $parcela }}ª parcela">
                        </div>
                    @endfor
                </div>
            </div>
            <div><label for="data_competencia" class="mb-1 block text-base font-medium">Competência</label><input id="data_competencia" name="data_competencia" type="date" value="{{ old('data_competencia', today()->format('Y-m-d')) }}" required class="{{ $campo }}"></div>
            <div><label for="data_vencimento" class="mb-1 block text-base font-medium">Vencimento (1ª parcela)</label><input id="data_vencimento" name="data_vencimento" type="date" value="{{ old('data_vencimento') }}" class="{{ $campo }}"></div>
            <div><label for="estagiario_id" class="mb-1 block text-base font-medium">Estagiário (só em salários)</label><select id="estagiario_id" name="estagiario_id" class="{{ $campo }}"><option value="">—</option>@foreach ($estagiarios ?? [] as $pessoa)<option value="{{ $pessoa->id }}" @selected(old('estagiario_id') == $pessoa->id)>{{ $pessoa->name }}</option>@endforeach</select></div>
            <div><label for="categoria" class="mb-1 block text-base font-medium">Categoria</label><select id="categoria" name="categoria" class="{{ $campo }}"><option value="">—</option>@foreach ($categorias ?? [] as $cat)<option value="{{ $cat->nome }}" @selected(old("categoria") === $cat->nome)>{{ $cat->nome }}</option>@endforeach</select></div>
            <div>
                <label for="area_id" class="mb-1 block text-base font-medium">Área</label>
                <select id="area_id" name="area_id" class="{{ $campo }}">
                    <option value="">—</option>
                    @foreach ($areas as $area)<option value="{{ $area->id }}" @selected((int) old('area_id') === $area->id)>{{ $area->nome }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="caixa_id" class="mb-1 block text-base font-medium">Caixa</label>
                <select id="caixa_id" name="caixa_id" class="{{ $campo }}">
                    <option value="">—</option>
                    @foreach ($caixas ?? [] as $caixa)<option value="{{ $caixa->id }}" @selected((int) old('caixa_id') === $caixa->id)>{{ $caixa->nome }}</option>@endforeach
                </select>
            </div>
        </div>

            <div>
                <label for="meio_pagamento_id" class="mb-1 block text-base font-medium">Meio de pagamento</label>
                <select id="meio_pagamento_id" name="meio_pagamento_id" class="{{ $campo }}">
                    <option value="">—</option>
                    @foreach ($formasPagamento ?? [] as $forma)<option value="{{ $forma->id }}" @selected((int) old('meio_pagamento_id') === $forma->id)>{{ $forma->nome }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="forma_pagamento_id" class="mb-1 block text-base font-medium">Forma de pagamento (combinada com o cliente)</label>
                <select id="forma_pagamento_id" name="forma_pagamento_id" class="{{ $campo }}">
                    <option value="">—</option>
                    @foreach ($formasCobranca ?? [] as $forma)<option value="{{ $forma->id }}" @selected((int) old('forma_pagamento_id') === $forma->id)>{{ $forma->nome }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="valor_recebido" class="mb-1 block text-base font-medium">Valor recebido (sem taxas bancárias ou de crédito)</label>
                <input id="valor_recebido" name="valor_recebido" value="{{ old('valor_recebido') }}" placeholder="Em branco = mesmo valor cobrado" class="{{ $campo }}">
            </div>
        <x-seletor-contato nome="contato_id" rotulo="Cliente ou contato" />
        <x-seletor-contato nome="processo_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />

        @if ($escolheRegra)
            <div x-show="tipo === 'receita'">
                <label for="regra_rateio_id" class="mb-1 block text-base font-medium">Regra de rateio</label>
                <select id="regra_rateio_id" name="regra_rateio_id" class="{{ $campo }}">
                    <option value="">A do processo</option>
                    @foreach ($regras as $regra)<option value="{{ $regra->id }}">{{ $regra->nome }}</option>@endforeach
                </select>
                <p class="mt-1 text-base text-texto-secundario">Honorário sem regra fica bloqueado para pagamento até a escolha (D19).</p>
            </div>
        @endif

        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Lançar</button>
    </form>
</x-layouts.app>
