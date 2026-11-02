@php
    $editando = $tarefa->exists;
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $valor = fn (string $nome) => old($nome, $tarefa->{$nome} instanceof \BackedEnum ? $tarefa->{$nome}->value : $tarefa->{$nome});
    $vinculoAtual = $vinculo ? (object) $vinculo : null;
    $tipos = [
        'processo' => ['rotulo' => 'Processo', 'url' => route('processos.buscar'), 'vazio' => 'Nenhum processo encontrado.'],
        'caso' => ['rotulo' => 'Caso', 'url' => route('casos.buscar'), 'vazio' => 'Nenhum caso encontrado.'],
        'atendimento' => ['rotulo' => 'Atendimento', 'url' => route('atendimentos.buscar'), 'vazio' => 'Nenhum atendimento encontrado.'],
    ];
@endphp

<x-layouts.app :titulo="$editando ? 'Editar tarefa' : 'Nova tarefa'">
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

    @if ($anterior)
        <p class="mb-6 rounded-card bg-superficie shadow-suave p-4 text-base text-acento-forte">
            Próxima tarefa depois de "{{ $anterior->descricao }}". Vínculo, lista e responsáveis vêm da anterior.
        </p>
    @endif

    <form
        method="POST"
        action="{{ $editando ? route('tarefas.update', $tarefa) : route('tarefas.store') }}"
        x-data="{ vinculo: @js($vinculoTipo), novaLista: @js(filled(old('lista_nova'))) }"
        class="space-y-6"
    >
        @csrf
        @if ($editando)
            @method('PUT')
        @endif
        @if ($anterior)
            <input type="hidden" name="tarefa_anterior_id" value="{{ $anterior->id }}">
        @endif

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-4">
                    <label for="descricao" class="{{ $rotulo }}">Tarefa</label>
                    <input id="descricao" name="descricao" required maxlength="255" value="{{ $valor('descricao') }}" class="{{ $campo }}">
                </div>
                <div>
                    <label for="data" class="{{ $rotulo }}">Data</label>
                    <input id="data" name="data" type="date" required value="{{ old('data', $tarefa->data?->format('Y-m-d')) }}" class="{{ $campo }}">
                </div>
                <div>
                    <label for="prioridade" class="{{ $rotulo }}">Prioridade</label>
                    <select id="prioridade" name="prioridade" class="{{ $campo }}">
                        @foreach ($prioridades as $prioridade)
                            <option value="{{ $prioridade->value }}" @selected($valor('prioridade') === $prioridade->value)>{{ $prioridade->rotulo() }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- Lista é agrupador livre criado pelo usuário (núcleo D-49). --}}
                <div class="sm:col-span-2">
                    <div class="mb-1 flex items-center justify-between">
                        <label for="lista_id" class="text-base font-medium">Lista</label>
                        <button type="button" class="text-base text-acento-forte hover:underline" @click="novaLista = ! novaLista" x-text="novaLista ? 'Escolher uma lista' : 'Criar lista nova'"></button>
                    </div>
                    <select id="lista_id" name="lista_id" x-show="! novaLista" :disabled="novaLista" class="{{ $campo }}">
                        <option value="">—</option>
                        @foreach ($listas as $lista)
                            <option value="{{ $lista->id }}" @selected((int) $valor('lista_id') === $lista->id)>{{ $lista->nome }}</option>
                        @endforeach
                    </select>
                    <input x-show="novaLista" x-cloak :disabled="! novaLista" name="lista_nova" maxlength="80" value="{{ old('lista_nova') }}" placeholder="Nome da lista" aria-label="Nome da lista nova" class="{{ $campo }}">
                </div>
                <div class="sm:col-span-4">
                    <label for="detalhes" class="{{ $rotulo }}">Detalhes <span class="font-normal text-texto-secundario">(opcional)</span></label>
                    <textarea id="detalhes" name="detalhes" rows="3" maxlength="10000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ $valor('detalhes') }}</textarea>
                </div>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Vínculo: processo, caso, atendimento ou nenhum (núcleo D-42, D-43). --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Vínculo</h2>
                <div class="mb-4 flex flex-wrap gap-4 text-base">
                    <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="nenhum" x-model="vinculo" class="accent-acento-forte"> Sem vínculo</label>
                    @foreach ($tipos as $tipo => $config)
                        <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="{{ $tipo }}" x-model="vinculo" class="accent-acento-forte"> {{ $config['rotulo'] }}</label>
                    @endforeach
                </div>
                @foreach ($tipos as $tipo => $config)
                    <div x-show="vinculo === '{{ $tipo }}'" x-cloak>
                        <x-seletor-contato
                            :nome="'vinculo_'.$tipo"
                            :rotulo="$config['rotulo']"
                            :contato="$vinculoTipo === $tipo ? $vinculoAtual : null"
                            :url="$config['url']"
                            :vazio="$config['vazio']"
                        />
                    </div>
                @endforeach
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Responsáveis</h2>
                <div class="grid gap-1 sm:grid-cols-2">
                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-2 text-base">
                            <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $responsaveis, true)) class="accent-acento-forte">
                            {{ $usuario->name }}
                        </label>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <x-etiquetas em="tarefa" :selecionadas="$tarefa->exists ? $tarefa->etiquetas->pluck('id')->all() : []" />
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $editando ? 'Salvar' : 'Criar tarefa' }}</button>
            <a href="{{ $editando ? route('tarefas.show', $tarefa) : route('tarefas.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
