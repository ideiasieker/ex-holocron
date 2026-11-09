@php
    $editando = $evento->exists;
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $vinculoAtual = $vinculo ? (object) $vinculo : null;
    $tiposVinculo = [
        'processo' => ['rotulo' => 'Processo', 'url' => route('processos.buscar'), 'vazio' => 'Nenhum processo encontrado.'],
        'atendimento' => ['rotulo' => 'Atendimento', 'url' => route('atendimentos.buscar'), 'vazio' => 'Nenhum atendimento encontrado.'],
    ];
    $diaInteiro = (bool) old('dia_inteiro', $evento->dia_inteiro);
@endphp

<x-layouts.app :titulo="$editando ? 'Editar evento' : 'Adicionar Evento'">
    <x-slot:acoes>
        <x-etiquetas em="evento" form-id="form-evento" :selecionadas="$evento->exists ? $evento->etiquetas->pluck('id')->all() : []" />
    </x-slot:acoes>

    @if ($errors->any())
        <div class="mb-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="form-evento" method="POST" action="{{ $editando ? route('eventos.update', $evento) : route('eventos.store') }}"
        x-data="{ vinculo: @js($vinculoTipo), diaInteiro: @js($diaInteiro) }" class="space-y-6">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-4">
                    <label for="titulo" class="{{ $rotulo }}">Título</label>
                    <input id="titulo" name="titulo" required maxlength="255" value="{{ old('titulo', $evento->titulo) }}" placeholder="Ex.: reunião com o cliente" class="{{ $campo }}">
                </div>
                <label class="flex items-center gap-2 text-base sm:col-span-4">
                    <input type="hidden" name="dia_inteiro" value="0">
                    <input type="checkbox" name="dia_inteiro" value="1" x-model="diaInteiro" class="accent-acento-forte">
                    Dia inteiro
                </label>
                <div class="sm:col-span-2">
                    <label for="inicio" class="{{ $rotulo }}">Início</label>
                    <input id="inicio" name="inicio" :type="diaInteiro ? 'date' : 'datetime-local'" required
                        value="{{ old('inicio', $diaInteiro ? $evento->inicio?->format('Y-m-d') : $evento->inicio?->format('Y-m-d\TH:i')) }}" class="{{ $campo }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="fim" class="{{ $rotulo }}">Fim <span class="font-normal text-texto-secundario">(opcional)</span></label>
                    <input id="fim" name="fim" :type="diaInteiro ? 'date' : 'datetime-local'"
                        value="{{ old('fim', $diaInteiro ? $evento->fim?->format('Y-m-d') : $evento->fim?->format('Y-m-d\TH:i')) }}" class="{{ $campo }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="contato_id" class="{{ $rotulo }}">Contato <span class="font-normal text-texto-secundario">(quem deve comparecer)</span></label>
                    <select id="contato_id" name="contato_id" class="{{ $campo }}">
                        <option value="">Nenhum</option>
                        @foreach ($contatos as $contato)
                            <option value="{{ $contato->id }}" @selected((int) old('contato_id', $evento->contato_id) === $contato->id)>{{ $contato->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label for="local" class="{{ $rotulo }}">Local</label>
                    <input id="local" name="local" maxlength="255" value="{{ old('local', $evento->local) }}" class="{{ $campo }}">
                </div>
                {{-- Botão do Meet para qualquer usuário (D-23d). O link automático vem com a integração Google (Fase 4). --}}
                <div class="sm:col-span-2">
                    <div class="mb-1 flex items-center justify-between">
                        <label for="link_meet" class="text-base font-medium">Link do Google Meet</label>
                        <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="text-base text-titulo hover:underline"><x-icone nome="video" pequeno class="inline align-[-0.15em]" /> Criar reunião no Meet</a>
                    </div>
                    <input id="link_meet" name="link_meet" type="url" maxlength="255" value="{{ old('link_meet', $evento->link_meet) }}" placeholder="https://meet.google.com/..." class="{{ $campo }}">
                </div>
                <div class="sm:col-span-4">
                    <label for="descricao" class="{{ $rotulo }}">Descrição</label>
                    <textarea id="descricao" name="descricao" rows="3" maxlength="10000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('descricao', $evento->descricao) }}</textarea>
                </div>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Vínculo</h2>
                <div class="mb-4 flex flex-wrap gap-4 text-base">
                    <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="nenhum" x-model="vinculo" class="accent-acento-forte"> Sem vínculo</label>
                    <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="novo_atendimento" x-model="vinculo" class="accent-acento-forte"> Novo atendimento (com o contato escolhido acima)</label>
                    @foreach ($tiposVinculo as $tipo => $config)
                        <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="{{ $tipo }}" x-model="vinculo" class="accent-acento-forte"> {{ $config['rotulo'] }}</label>
                    @endforeach
                </div>
                @foreach ($tiposVinculo as $tipo => $config)
                    <div x-show="vinculo === '{{ $tipo }}'" x-cloak>
                        <x-seletor-contato :nome="'vinculo_'.$tipo" :rotulo="$config['rotulo']" :contato="$vinculoTipo === $tipo ? $vinculoAtual : null" :url="$config['url']" :vazio="$config['vazio']" />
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

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $editando ? 'Salvar' : 'Agendar' }}</button>
            <a href="{{ $editando ? route('eventos.show', $evento) : route('agenda.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
