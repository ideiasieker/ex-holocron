@php
    $editando = $atendimento->exists;
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $areaTexto = 'block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $valor = fn (string $nome) => old($nome, $atendimento->{$nome} instanceof \BackedEnum ? $atendimento->{$nome}->value : $atendimento->{$nome});
@endphp

<x-layouts.app :titulo="$editando ? 'Editar atendimento' : 'Novo atendimento'">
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
        action="{{ $editando ? route('atendimentos.update', $atendimento) : route('atendimentos.store') }}"
        x-data="{ modalidade: @js($valor('modalidade')) }"
        class="space-y-6"
    >
        @csrf
        @isset($eventoId)
            <input type="hidden" name="evento_id" value="{{ $eventoId }}">
        @endisset
        @if ($editando)
            @method('PUT')
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Contatos: vários, com um principal para comunicações (D-78). --}}
            <section
                class="rounded-card bg-superficie p-6 shadow-suave"
                x-data="participantesAtendimento(@js(route('contatos.buscar')), @js($contatosIniciais), @js($principal))"
                @click.outside="aberto = false"
            >
                <h2 class="mb-1 font-semibold text-titulo">Contatos</h2>
                <p class="mb-4 text-base text-texto-secundario">O principal recebe as comunicações e entra como cliente no caso aberto pelo aceite da proposta.</p>

                <ul class="mb-3 space-y-2">
                    <template x-for="contato in contatos" :key="contato.id">
                        <li class="flex items-center gap-3 rounded-pill bg-areia-clara px-3 py-2 text-base">
                            <input type="hidden" name="contatos[]" :value="contato.id">
                            <label class="flex flex-1 items-center gap-2">
                                <input type="radio" name="contato_principal" :value="contato.id" x-model.number="principal" class="accent-acento-forte">
                                <span x-text="contato.nome"></span>
                                <span x-show="principal === contato.id" class="rounded-pill bg-acento-suave px-2 text-base text-titulo">principal</span>
                            </label>
                            <button type="button" class="text-base text-red-700 hover:underline" @click="remover(contato.id)"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Tirar</button>
                        </li>
                    </template>
                    <li x-show="contatos.length === 0" class="text-base text-texto-suave">Nenhum contato escolhido.</li>
                </ul>

                <div class="relative">
                    <label for="busca-contato" class="{{ $rotulo }}">Incluir contato</label>
                    <input
                        id="busca-contato"
                        x-model="termo"
                        @input.debounce.300ms="buscar()"
                        @keydown.escape="aberto = false"
                        @keydown.enter.prevent
                        autocomplete="off"
                        placeholder="Digite ao menos 2 letras"
                        class="{{ $campo }}"
                    >
                    <span x-show="carregando" class="absolute right-3 top-8 text-base text-texto-suave">buscando…</span>

                    <ul x-show="aberto" x-cloak class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-card bg-superficie p-1 shadow-suave">
                        <template x-for="item in resultados" :key="item.id">
                            <li>
                                <button type="button" class="block w-full rounded-pill px-3 py-2 text-left text-base hover:bg-acento-suave" @click="escolher(item)">
                                    <span x-text="item.nome"></span>
                                    <span class="block text-base text-texto-secundario" x-text="item.detalhe"></span>
                                </button>
                            </li>
                        </template>
                        <li x-show="resultados.length === 0" class="px-3 py-2 text-base text-texto-secundario">Nenhum contato encontrado.</li>
                    </ul>
                </div>

                @can('contatos.criar')
                    <p class="mt-2 text-base text-texto-secundario">
                        Não achou? <a href="{{ route('contatos.create') }}" target="_blank" rel="noopener" class="text-titulo hover:underline">Cadastre o contato</a> em outra aba e busque de novo.
                    </p>
                @endcan
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Quando e como</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="realizado_em" class="{{ $rotulo }}">Data e hora</label>
                        <input id="realizado_em" name="realizado_em" type="datetime-local" required value="{{ old('realizado_em', $atendimento->realizado_em?->format('Y-m-d\TH:i')) }}" class="{{ $campo }}">
                    </div>

                    <div>
                        <label for="modalidade" class="{{ $rotulo }}">Modalidade</label>
                        <select id="modalidade" name="modalidade" x-model="modalidade" class="{{ $campo }}">
                            @foreach ($modalidades as $modalidade)
                                <option value="{{ $modalidade->value }}">{{ $modalidade->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="area_id" class="{{ $rotulo }}">Área</label>
                        <select id="area_id" name="area_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected((int) $valor('area_id') === $area->id)>{{ $area->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Link do Meet: botão para qualquer usuário (D-23d). O link automático vem com a integração Google (Fase 4). --}}
                <div x-show="modalidade === 'virtual'" x-cloak class="mt-4 grid gap-4">
                    <div>
                        <div class="mb-1 flex items-center justify-between">
                            <label for="link_meet" class="text-base font-medium">Link do Google Meet</label>
                            <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="text-base text-titulo hover:underline"><x-icone nome="video" pequeno class="inline align-[-0.15em]" /> Criar reunião no Meet</a>
                        </div>
                        <p class="mb-2 text-base text-texto-secundario">Sem link preenchido, o Holocron cria a reunião automaticamente ao salvar, com a data e hora do atendimento, e convida os responsáveis.</p>
                        <input id="link_meet" name="link_meet" type="url" value="{{ $valor('link_meet') }}" placeholder="https://meet.google.com/..." class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="link_gravacao" class="{{ $rotulo }}">Link da gravação</label>
                        <input id="link_gravacao" name="link_gravacao" type="url" value="{{ $valor('link_gravacao') }}" placeholder="https://..." class="{{ $campo }}">
                        <p class="mt-1 text-base text-texto-secundario">Sem a gravação, o administrador é avisado 2 dias úteis depois.</p>
                    </div>
                </div>

                <div class="mt-4">
                    <x-seletor-multiplo
                        nome="responsaveis"
                        rotulo="Responsáveis"
                        :opcoes="$usuarios->map(fn ($usuario) => ['id' => $usuario->id, 'nome' => $usuario->name])"
                        :selecionados="$responsaveis"
                    />
                </div>
            </section>
        </div>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <label for="descricao" class="mb-1 block font-semibold text-titulo">O que foi conversado</label>
            <textarea id="descricao" name="descricao" rows="8" required maxlength="20000" class="{{ $areaTexto }}">{{ $valor('descricao') }}</textarea>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Resultado <span class="text-base font-normal text-texto-secundario">(opcional)</span></h2>
                <label for="resultado" class="{{ $rotulo }}">Resultado</label>
                <select id="resultado" name="resultado" class="{{ $campo }} mb-4">
                    <option value="">—</option>
                    @foreach ($resultados as $resultado)
                        <option value="{{ $resultado->value }}" @selected($valor('resultado') === $resultado->value)>{{ $resultado->rotulo() }}</option>
                    @endforeach
                </select>
                <label for="resultado_detalhe" class="{{ $rotulo }}">Detalhe</label>
                <textarea id="resultado_detalhe" name="resultado_detalhe" rows="3" maxlength="5000" class="{{ $areaTexto }}">{{ $valor('resultado_detalhe') }}</textarea>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Para o contrato e a procuração</h2>
                <label for="poderes_procuracao" class="{{ $rotulo }}">Poderes para a procuração</label>
                <textarea id="poderes_procuracao" name="poderes_procuracao" rows="3" maxlength="10000" class="{{ $areaTexto }} mb-4">{{ $valor('poderes_procuracao') }}</textarea>
                <label for="clausulas_contrato" class="{{ $rotulo }}">Cláusulas do contrato</label>
                <textarea id="clausulas_contrato" name="clausulas_contrato" rows="3" maxlength="10000" class="{{ $areaTexto }}">{{ $valor('clausulas_contrato') }}</textarea>
            </section>
        </div>

        <x-etiquetas em="atendimento" :selecionadas="$atendimento->exists ? $atendimento->etiquetas->pluck('id')->all() : []" />

        @if (! $editando)
            {{-- Documentos pedidos e registro: preenchidos aqui e gravados junto com o atendimento. --}}
            <section class="rounded-card bg-superficie p-4 shadow-suave" x-data="{ documentos: [''] }">
                <h2 class="mb-2 font-semibold text-titulo">Documentos pedidos</h2>
                <template x-for="(documento, indice) in documentos" :key="indice">
                    <div class="mb-2 flex gap-2">
                        <input name="documentos[]" x-model="documentos[indice]" maxlength="255" placeholder="Nome do documento" class="block min-w-0 flex-1 rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                        <button type="button" x-show="documentos.length > 1" @click="documentos.splice(indice, 1)" class="rounded-pill px-3 py-1 text-base text-texto-secundario hover:bg-areia-clara">Remover</button>
                    </div>
                </template>
                <button type="button" @click="documentos.push('')" class="rounded-pill px-3 py-1 text-base text-titulo hover:bg-acento-suave">+ Adicionar documento</button>
            </section>

            <section class="rounded-card bg-superficie p-4 shadow-suave">
                <h2 class="mb-2 font-semibold text-titulo">Registro</h2>
                <textarea name="registro" rows="3" maxlength="10000" placeholder="Anotações do atendimento" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('registro') }}</textarea>
            </section>

            {{-- Proposta: mesmos campos da ficha. Só é gravada se o valor for preenchido. --}}
            <section class="rounded-card bg-superficie p-4 shadow-suave">
                <h2 class="mb-3 font-semibold text-titulo">Proposta</h2>
                <div class="grid gap-3 md:grid-cols-2">
                    <label class="block text-base">
                        <span class="mb-1 block font-medium">Tipo de honorário</span>
                        <select name="proposta_tipo_honorario" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                            <option value="">Escolha</option>
                            @foreach (\App\Enums\TipoHonorario::cases() as $tipoHonorario)
                                <option value="{{ $tipoHonorario->value }}" @selected(old('proposta_tipo_honorario') === $tipoHonorario->value)>{{ $tipoHonorario->rotulo() }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-base">
                        <span class="mb-1 block font-medium">Valor (R$)</span>
                        <input name="proposta_valor" value="{{ old('proposta_valor') }}" placeholder="1.500,00" maxlength="20" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                    </label>
                    <label class="block text-base">
                        <span class="mb-1 block font-medium">Forma de pagamento</span>
                        <select name="proposta_forma_pagamento_id" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                            <option value="">Escolha</option>
                            @foreach ($formasPagamento ?? [] as $forma)
                                <option value="{{ $forma->id }}" @selected(old('proposta_forma_pagamento_id') == $forma->id)>{{ $forma->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-base md:col-span-2">
                        <span class="mb-1 block font-medium">Condições</span>
                        <textarea name="proposta_condicoes" rows="2" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('proposta_condicoes') }}</textarea>
                    </label>
                </div>
            </section>

            {{-- Tarefa: só é criada se a descrição for preenchida. --}}
            <section class="rounded-card bg-superficie p-4 shadow-suave">
                <h2 class="mb-3 font-semibold text-titulo">Tarefa</h2>
                <div class="grid gap-3 md:grid-cols-2">
                    <label class="block text-base md:col-span-2">
                        <span class="mb-1 block font-medium">Descrição</span>
                        <input name="tarefa_descricao" value="{{ old('tarefa_descricao') }}" maxlength="255" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                    </label>
                    <label class="block text-base">
                        <span class="mb-1 block font-medium">Data</span>
                        <input type="date" name="tarefa_data" value="{{ old('tarefa_data') }}" min="{{ today()->toDateString() }}" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                    </label>
                    <div class="block text-base">
                        <span class="mb-1 block font-medium">Responsáveis</span>
                        <div class="flex max-h-40 flex-wrap gap-x-4 gap-y-1 overflow-y-auto">
                            @foreach ($usuarios as $usuario)
                                <label class="flex items-center gap-1"><input type="checkbox" name="tarefa_responsaveis[]" value="{{ $usuario->id }}" @checked(in_array((string) $usuario->id, array_map('strval', (array) old('tarefa_responsaveis', [])), true)) class="accent-acento-forte"> {{ $usuario->name }}</label>
                            @endforeach
                        </div>
                    </div>
                    <label class="block text-base md:col-span-2">
                        <span class="mb-1 block font-medium">Detalhes</span>
                        <textarea name="tarefa_detalhes" rows="2" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('tarefa_detalhes') }}</textarea>
                    </label>
                </div>
            </section>
        @endif
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $editando ? 'Salvar' : 'Registrar atendimento' }}</button>
            <a href="{{ $editando ? route('atendimentos.show', $atendimento) : route('atendimentos.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
            <p class="text-base text-texto-secundario">A proposta e as tarefas ficam na ficha, depois de salvar.</p>
        </div>
    </form>
</x-layouts.app>
