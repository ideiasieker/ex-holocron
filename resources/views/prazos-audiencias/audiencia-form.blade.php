@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $vinculoAtual = $vinculo ? (object) $vinculo : null;
    $escolhidos = array_map('intval', (array) old('responsaveis', [auth()->id()]));
@endphp

<x-layouts.app titulo="Nova Audiência">
    <x-slot:acoes>
        <x-etiquetas em="audiencia" form-id="form-audiencia" />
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

    <form id="form-audiencia" method="POST" action="{{ route('audiencias.store') }}" x-data="{ vinculo: @js($tipoVinculo), repetir: @js((int) old('ocorrencias', 1) > 1) }" class="space-y-6">
        @csrf
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Processo ou caso</h2>
                <div class="mb-4 flex gap-4 text-base">
                    <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="processo" x-model="vinculo" class="accent-acento-forte"> Processo</label>
                    <label class="flex items-center gap-2"><input type="radio" name="vinculo_tipo" value="caso" x-model="vinculo" class="accent-acento-forte"> Caso</label>
                </div>
                <div x-show="vinculo === 'processo'">
                    <x-seletor-contato nome="vinculo_processo" rotulo="Processo" :contato="$tipoVinculo === 'processo' ? $vinculoAtual : null" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                </div>
                <div x-show="vinculo === 'caso'" x-cloak>
                    <x-seletor-contato nome="vinculo_caso" rotulo="Caso" :contato="$tipoVinculo === 'caso' ? $vinculoAtual : null" :url="route('casos.buscar')" vazio="Nenhum caso encontrado." />
                </div>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Responsáveis</h2>
                <div class="grid gap-1 sm:grid-cols-2">
                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-2 text-base">
                            <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $escolhidos, true)) class="accent-acento-forte">
                            {{ $usuario->name }}
                        </label>
                    @endforeach
                </div>
            </section>
        </div>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="grid gap-4 sm:grid-cols-4">
                <div>
                    <label for="tipo" class="{{ $rotulo }}">Tipo</label>
                    <select id="tipo" name="tipo" class="{{ $campo }}">
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->value }}" @selected(old('tipo') === $tipo->value)>{{ $tipo->rotulo() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="data_hora" class="{{ $rotulo }}">Data e hora</label>
                    <input id="data_hora" name="data_hora" type="datetime-local" required value="{{ old('data_hora') }}" class="{{ $campo }}">
                </div>
                <div>
                    <label for="modalidade" class="{{ $rotulo }}">Modalidade</label>
                    <select id="modalidade" name="modalidade" class="{{ $campo }}">
                        @foreach ($modalidades as $modalidade)
                            <option value="{{ $modalidade->value }}" @selected(old('modalidade') === $modalidade->value)>{{ $modalidade->rotulo() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="orgao" class="{{ $rotulo }}">Órgão</label>
                    <input id="orgao" name="orgao" maxlength="255" value="{{ old('orgao') }}" placeholder="Ex.: 3ª Vara Cível" class="{{ $campo }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="local" class="{{ $rotulo }}">Local</label>
                    <input id="local" name="local" maxlength="255" value="{{ old('local') }}" class="{{ $campo }}">
                </div>
                <div class="sm:col-span-2">
                    <label for="link" class="{{ $rotulo }}">Link da sala virtual</label>
                    <input id="link" name="link" type="url" maxlength="255" value="{{ old('link') }}" placeholder="https://" class="{{ $campo }}">
                </div>
                <div class="sm:col-span-4">
                    <label for="observacoes" class="{{ $rotulo }}">Observações</label>
                    <textarea id="observacoes" name="observacoes" rows="2" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('observacoes') }}</textarea>
                </div>
            </div>

            {{-- Recorrente: cada ocorrência é uma audiência própria (D-35). --}}
            <label class="mt-4 flex items-center gap-2 text-base">
                <input type="checkbox" x-model="repetir" class="accent-acento-forte">
                Audiência recorrente
            </label>
            <div x-show="repetir" x-cloak class="mt-3 flex flex-wrap items-end gap-4">
                <div>
                    <label for="ocorrencias" class="{{ $rotulo }}">Quantas audiências</label>
                    <input id="ocorrencias" name="ocorrencias" type="number" min="1" max="52" :disabled="! repetir" value="{{ old('ocorrencias', 4) }}" class="{{ $campo }} w-32">
                </div>
                <div>
                    <label for="intervalo_dias" class="{{ $rotulo }}">A cada (dias)</label>
                    <input id="intervalo_dias" name="intervalo_dias" type="number" min="1" max="365" :disabled="! repetir" value="{{ old('intervalo_dias', 7) }}" class="{{ $campo }} w-32">
                </div>
                <p class="text-base text-texto-secundario">Cada ocorrência tem situação e resultado próprios.</p>
            </div>
        </section>


        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar audiência</button>
            <a href="{{ route('prazos-audiencias.index', ['aba' => 'audiencias']) }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
