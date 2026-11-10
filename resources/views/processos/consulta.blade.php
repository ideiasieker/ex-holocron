@php
    $rotulo = 'mb-1 block text-base font-medium';
    $campo = 'w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $opcoesTribunais = collect($tribunais)->map(fn ($tribunal) => ['value' => $tribunal, 'label' => $tribunal])->values()->all();
    $opcoesUfs = collect($ufs)->map(fn ($uf) => ['value' => $uf, 'label' => $uf])->values()->all();
    $modoInicial = in_array('oab', old('tipos', []), true) ? 'oab' : (old('tipos') ? 'cnj' : 'individual');
@endphp


<x-layouts.app titulo="Consultar processos">
    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>
            Consulta nos tribunais por OAB ou número CNJ. Nada é gravado: o cadastro e o vínculo só acontecem quando você confirma no formulário do processo.
        </p>
        @if ($principal)
            <p class="mt-2 text-base">
                Vínculos para o processo <a href="{{ route('processos.show', $principal) }}" class="font-medium text-titulo hover:underline">{{ $principal->numeroCnjFormatado() ?? 'extrajudicial' }}</a>.
            </p>
        @endif
    </div>

    {{-- Um bloco com os três tipos de busca. Cada tipo mostra só os seus campos e envia para o seu endereço. --}}
    <form method="POST" class="mb-6 grid gap-4 rounded-card bg-superficie p-4 shadow-suave print:hidden"
          x-data="{ modo: @js($modoInicial) }"
          x-bind:action="{ individual: @js(route('processos.consulta.individual.store')), cnj: @js(route('processos.consulta.lote.store')), oab: @js(route('processos.consulta.lote.store')) }[modo]">
        @csrf
        @if ($principal)
            <input type="hidden" name="principal" value="{{ $principal->codigo_publico }}">
        @endif

        <h2 class="font-semibold text-titulo">Nova consulta</h2>

        <div role="radiogroup" aria-label="Tipo de consulta" class="flex flex-wrap gap-2">
            @foreach (['individual' => 'Processo individual (tribunal e número)', 'cnj' => 'Números CNJ (lote)', 'oab' => 'OAB (lote)'] as $valor => $rotuloModo)
                <label class="cursor-pointer rounded-pill px-4 py-2 text-base" :class="modo === '{{ $valor }}' ? 'bg-ativo font-medium text-white' : 'bg-areia-clara text-texto hover:bg-acento-suave'">
                    <input type="radio" value="{{ $valor }}" x-model="modo" class="sr-only">
                    {{ $rotuloModo }}
                </label>
            @endforeach
        </div>

        <template x-if="modo === 'individual'">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <x-combobox name="tribunal" id="tribunal_individual" label="Tribunal ou órgão" placeholder="Digite o tribunal" :obrigatorio="true"
                        :opcoes="$opcoesTribunais" :valor="old('tribunal', '')" />
                    @error('tribunal') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="numero_individual" class="{{ $rotulo }}">Número CNJ</label>
                    <input id="numero_individual" name="numero" required value="{{ old('numero') }}" placeholder="0000000-00.0000.0.00.0000" class="{{ $campo }}">
                    @error('numero') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </template>

        <template x-if="modo === 'cnj'">
            <div>
                <input type="hidden" name="tipos[]" value="cnj">
                <label for="numeros" class="{{ $rotulo }}">Número CNJ (até 40, separados por vírgula ou quebra de linha)</label>
                <textarea id="numeros" name="numeros" rows="3" class="{{ $campo }}" placeholder="0000000-00.0000.0.00.0000, 0000000-00.0000.0.00.0000">{{ old('numeros') }}</textarea>
                @error('numeros') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                @error('tipos') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
            </div>
        </template>

        <template x-if="modo === 'oab'">
            <div class="grid gap-4 sm:grid-cols-4">
                <input type="hidden" name="tipos[]" value="oab">
                <div class="sm:col-span-2">
                    <label for="oab" class="{{ $rotulo }}">Número da OAB</label>
                    <input id="oab" name="oab" value="{{ old('oab') }}" inputmode="numeric" maxlength="20" class="{{ $campo }}">
                    @error('oab') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <x-combobox name="uf" id="uf" label="UF" placeholder="Digite a UF" vazio="—" :opcoes="$opcoesUfs" :valor="old('uf', '')" />
                    @error('uf') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="inicio" class="{{ $rotulo }}">De</label>
                    <input id="inicio" type="date" name="inicio" value="{{ old('inicio', now('America/Sao_Paulo')->subDays(180)->toDateString()) }}" class="{{ $campo }}">
                    @error('inicio') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="fim" class="{{ $rotulo }}">Até</label>
                    <input id="fim" type="date" name="fim" value="{{ old('fim', now('America/Sao_Paulo')->toDateString()) }}" class="{{ $campo }}">
                    @error('fim') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-4">
                    <x-combobox name="tribunal" id="tribunal_lote" label="Filtrar por tribunal (opcional)" placeholder="Digite o tribunal" vazio="Todos os tribunais" :opcoes="$opcoesTribunais" :valor="old('tribunal', '')" />
                    @error('tribunal') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>
        </template>

        <div>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Consultar</button>
        </div>
    </form>

    @if ($lote !== null)
        @unless ($lote['concluido'])
            <meta http-equiv="refresh" content="5">
        @endunless

        <p class="mb-4 text-base text-texto-secundario">
            @if ($lote['concluido'])
                Consulta concluída. Nada foi gravado: o cadastro só acontece quando você confirma em "Cadastrar processo".
            @else
                Consultando os números em segundo plano. Esta tela atualiza sozinha a cada 5 segundos.
            @endif
        </p>

        @include('processos.partes.consulta-resultados', $lote)
    @endif

    <section class="mt-8 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Minhas consultas</h2>
        @if ($consultas->isEmpty())
            <p class="text-base text-texto-secundario">Nenhuma consulta feita ainda.</p>
        @else
            <ul class="divide-y divide-borda text-base">
                @foreach ($consultas as $consulta)
                    <li class="flex flex-wrap justify-between gap-2 py-2">
                        <a href="{{ route('processos.consulta', ['lote' => $consulta->codigo_publico]) }}" class="text-titulo hover:underline">
                            {{ $consulta->created_at->format('d/m/Y H:i') }} · {{ in_array('cnj', $consulta->tipos, true) ? 'CNJ' : '' }}{{ in_array('oab', $consulta->tipos, true) ? ' OAB' : '' }}
                        </a>
                        <span class="text-texto-suave">{{ in_array($consulta->status, ['concluida', 'interrompida'], true) ? ($consulta->status === 'interrompida' ? 'Interrompida (limite do DataJud)' : 'Concluída') : 'Em andamento' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
