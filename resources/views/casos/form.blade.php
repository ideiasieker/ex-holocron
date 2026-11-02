@php
    $editando = $caso->exists;
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $valor = fn (string $nome) => old($nome, $caso->{$nome} instanceof \BackedEnum ? $caso->{$nome}->value : $caso->{$nome});
@endphp

<x-layouts.app :titulo="$editando ? 'Editar caso' : 'Novo caso'">
    @if ($errors->any())
        <div class="mb-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">
            <p class="font-medium">Confira os campos:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ $editando ? route('casos.update', $caso) : route('casos.store') }}"
        x-data="{ nivel: @js($valor('nivel_acesso') ?? 'publico') }"
        class="space-y-6"
    >
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                @if ($editando)
                    <h2 class="mb-1 font-semibold text-titulo">Situação</h2>
                    <p class="mb-4 text-base text-texto-secundario">Concluído e arquivado continuam visíveis na lista. Cada mudança vai para o histórico.</p>
                    <select id="situacao" name="situacao" class="{{ $campo }}">
                        @foreach ($situacoes as $situacao)
                            <option value="{{ $situacao->value }}" @selected($valor('situacao') === $situacao->value)>{{ $situacao->rotulo() }}</option>
                        @endforeach
                    </select>
                    <p class="mt-4 text-base text-texto-secundario">Os envolvidos são incluídos e retirados na ficha do caso.</p>
                @else
                    <h2 class="mb-1 font-semibold text-titulo">Cliente</h2>
                    <p class="mb-4 text-base text-texto-secundario">Caso aberto direto, sem atendimento. Os outros envolvidos são incluídos na ficha, depois de salvar.</p>
                    <x-seletor-contato nome="cliente_id" rotulo="Cliente" :contato="$cliente" />
                    <x-polo-do-cliente />
                    @can('contatos.criar')
                        <p class="text-base text-texto-secundario">
                            Não achou? <a href="{{ route('contatos.create') }}" target="_blank" rel="noopener" class="text-acento-forte hover:underline">Cadastre o contato</a> em outra aba e busque de novo.
                        </p>
                    @endcan
                @endif
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Área e responsáveis</h2>

                <label for="area_id" class="{{ $rotulo }}">Área</label>
                <select id="area_id" name="area_id" class="{{ $campo }} mb-4">
                    <option value="">—</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected((int) $valor('area_id') === $area->id)>{{ $area->nome }}</option>
                    @endforeach
                </select>

                <fieldset>
                    <legend class="{{ $rotulo }}">Responsáveis</legend>
                    <div class="grid gap-1 sm:grid-cols-2">
                        @foreach ($usuarios as $usuario)
                            <label class="flex items-center gap-2 text-base">
                                <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $responsaveis, true)) class="accent-acento-forte">
                                {{ $usuario->name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </section>
        </div>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <label for="descricao" class="mb-1 block font-semibold text-titulo">Descrição</label>
            <p class="mb-2 text-base text-texto-secundario">Vira o objeto do processo na conversão e é a base dos poderes da procuração e do contrato.</p>
            <textarea id="descricao" name="descricao" rows="6" required maxlength="20000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ $valor('descricao') }}</textarea>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-1 font-semibold text-titulo">Quem pode ver</h2>
                <p class="mb-4 text-base text-texto-secundario">Na conversão, o acesso passa ao processo sem mudança.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nivel_acesso" class="{{ $rotulo }}">Acesso</label>
                        <select id="nivel_acesso" name="nivel_acesso" x-model="nivel" class="{{ $campo }}">
                            @foreach ($niveis as $nivel)
                                <option value="{{ $nivel->value }}">{{ $nivel->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="nivel === 'equipe'" x-cloak>
                        <label for="equipe_id" class="{{ $rotulo }}">Equipe</label>
                        <select id="equipe_id" name="equipe_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($equipes as $equipe)
                                <option value="{{ $equipe->id }}" @selected((int) $valor('equipe_id') === $equipe->id)>{{ $equipe->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-1 font-semibold text-titulo">Regra de rateio</h2>
                <p class="mb-4 text-base text-texto-secundario">Sem regra, pagamentos e rateios do caso ficam bloqueados. Passa ao processo na conversão.</p>
                @can('gerir-regras-rateio')
                    <select id="regra_rateio_id" name="regra_rateio_id" class="{{ $campo }}">
                        @if ($caso->regra_rateio_id === null)
                            <option value="">Pendente</option>
                        @endif
                        @foreach ($regras as $regra)
                            <option value="{{ $regra->id }}" @selected((int) $valor('regra_rateio_id') === $regra->id)>{{ $regra->nome }}</option>
                        @endforeach
                    </select>
                @else
                    <p class="text-base">{{ $caso->regra_rateio_id ? 'Escolhida' : 'Pendente' }} <span class="text-texto-secundario">· escolhida pelo administrador</span></p>
                @endcan
            </section>
        </div>

        <x-etiquetas em="processo" :selecionadas="$caso->exists ? $caso->etiquetas->pluck('id')->all() : []" />

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $editando ? 'Salvar' : 'Abrir caso' }}</button>
            <a href="{{ $editando ? route('casos.show', $caso) : route('casos.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
