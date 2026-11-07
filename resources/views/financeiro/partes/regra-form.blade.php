@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $itens = old('itens', $regra?->itens->map(fn ($item) => [
        'usuario_id' => $item->beneficiario_tipo === \App\Enums\TipoBeneficiario::Usuario ? $item->beneficiario_id : null,
        'contato_id' => $item->beneficiario_tipo === \App\Enums\TipoBeneficiario::Contato ? $item->beneficiario_id : null,
        'percentual' => number_format((float) $item->percentual, 2, ',', ''),
        'responsavel' => $item->beneficiario_tipo === \App\Enums\TipoBeneficiario::Responsavel,
    ])->all() ?? []);
    $itens = array_pad(array_values($itens), max(5, count($itens) + 1), []);
@endphp

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ $regra ? route('financeiro.regras.update', $regra) : route('financeiro.regras.store') }}" class="max-w-4xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        @if ($regra) @method('PUT') @endif

        {{-- Todos os campos editáveis, inclusive na edição. Já congelados nos lançamentos, os valores não mudam. --}}
        <div class="space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2"><label for="nome" class="mb-1 block text-base font-medium">Nome</label><input id="nome" name="nome" value="{{ old('nome', $regra?->nome) }}" required maxlength="255" placeholder="ex.: Criminal padrão" class="{{ $campo }}"></div>
                <div>
                    <label for="escopo" class="mb-1 block text-base font-medium">Escopo</label>
                    <select id="escopo" name="escopo" class="{{ $campo }}">
                        @foreach (\App\Enums\EscopoRegraRateio::cases() as $escopo)<option value="{{ $escopo->value }}" @selected(old('escopo', $regra?->escopo?->value) === $escopo->value)>{{ $escopo->rotulo() }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="area_id" class="mb-1 block text-base font-medium">Área (escopo por área)</label>
                    <select id="area_id" name="area_id" class="{{ $campo }}">
                        <option value="">—</option>
                        @foreach ($areas as $area)<option value="{{ $area->id }}" @selected((int) old('area_id', $regra?->area_id) === $area->id)>{{ $area->nome }}</option>@endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 text-base md:col-span-2">
                    <input type="checkbox" name="excluir_salarios" value="1" @checked(old('excluir_salarios', $regra?->excluir_salarios ?? false)) class="size-4 accent-acento-forte">
                    Excluir salários da base de cálculo (lançamentos com categoria marcada como salário)
                </label>
                <div>
                    <label for="caixa_id" class="mb-1 block text-base font-medium">Caixa (escopo por caixa)</label>
                    <select id="caixa_id" name="caixa_id" class="{{ $campo }}">
                        <option value="">—</option>
                        @foreach ($caixas ?? [] as $caixa)<option value="{{ $caixa->id }}" @selected((int) old('caixa_id', $regra?->caixa_id) === $caixa->id)>{{ $caixa->nome }}</option>@endforeach
                    </select>
                </div>
                <div><label for="vigencia_inicio" class="mb-1 block text-base font-medium">Vale a partir de</label><input id="vigencia_inicio" name="vigencia_inicio" type="date" value="{{ old('vigencia_inicio', $regra?->vigencia_inicio?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required class="{{ $campo }}"></div>
            </div>
            <p class="text-base text-texto-secundario">Mudar a regra só afeta lançamentos futuros; os já congelados não mudam (D07).</p>
        </div>

        <fieldset>
            <legend class="mb-2 text-base font-medium">Beneficiários (a soma precisa dar 100%)</legend>
            <div class="space-y-3">
                @foreach ($itens as $indice => $item)
                    <div class="grid items-end gap-3 rounded-card bg-superficie shadow-suave p-3 md:grid-cols-[1fr_1fr_7rem_9rem]">
                        <div>
                            <label for="itens-{{ $indice }}-usuario" class="mb-1 block text-base">Usuário</label>
                            <select id="itens-{{ $indice }}-usuario" name="itens[{{ $indice }}][usuario_id]" class="{{ $campo }} bg-superficie">
                                <option value="">—</option>
                                @foreach ($usuarios as $usuario)<option value="{{ $usuario->id }}" @selected((int) ($item['usuario_id'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>@endforeach
                            </select>
                        </div>
                        <x-seletor-contato :nome="'itens['.$indice.'][contato_id]'" rotulo="ou quem indicou (contato)" :contato="filled($item['contato_id'] ?? null) ? \App\Models\Contato::query()->find($item['contato_id']) : null" />
                        <div><label for="itens-{{ $indice }}-percentual" class="mb-1 block text-base">%</label><input id="itens-{{ $indice }}-percentual" name="itens[{{ $indice }}][percentual]" value="{{ $item['percentual'] ?? '' }}" inputmode="decimal" placeholder="50" class="{{ $campo }} bg-superficie"></div>
                        <div class="flex items-center gap-2 pb-2 text-base"><input type="checkbox" id="itens-{{ $indice }}-responsavel" name="itens[{{ $indice }}][responsavel]" value="1" @checked(! empty($item['responsavel'])) class="accent-acento-forte"><label for="itens-{{ $indice }}-responsavel">Responsável do processo (sem escolher usuário)</label></div>
                        <div>
                            <label for="itens-{{ $indice }}-piso" class="mb-1 block text-base">Garantia mensal (R$)</label>
                            <input id="itens-{{ $indice }}-piso" name="itens[{{ $indice }}][piso_mensal]" value="{{ $item['piso_mensal'] ?? '' }}" placeholder="2.000,00" class="{{ $campo }} bg-superficie" inputmode="decimal">
                        </div>
                        <div>
                            <label for="itens-{{ $indice }}-caixa-piso" class="mb-1 block text-base">Caixa que paga a diferença</label>
                            <select id="itens-{{ $indice }}-caixa-piso" name="itens[{{ $indice }}][caixa_piso_id]" class="{{ $campo }} bg-superficie">
                                <option value="">—</option>
                                @foreach (\App\Models\Caixa::query()->where('ativo', true)->orderBy('nome')->get() as $caixaPiso)
                                    <option value="{{ $caixaPiso->id }}" @selected((int) ($item['caixa_piso_id'] ?? 0) === $caixaPiso->id)>{{ $caixaPiso->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endforeach
            </div>
        </fieldset>

        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar regra</button>
        <a href="{{ route('configuracoes.financeiro.index') }}" class="ml-3 text-base text-titulo hover:underline"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
    </form>
