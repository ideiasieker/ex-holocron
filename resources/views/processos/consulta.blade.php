@php
    $rotulo = 'mb-1 block text-base font-medium';
    $campo = 'w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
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

    <section class="mb-6 rounded-card bg-superficie p-4 shadow-suave print:hidden">
        <h2 class="mb-3 font-semibold text-titulo">Busca individual</h2>
        <form method="POST" action="{{ route('processos.consulta.individual.store') }}" class="grid gap-4 sm:grid-cols-3">
            @csrf
            <div>
                <label for="tribunal_individual" class="{{ $rotulo }}">Tribunal ou órgão</label>
                <select id="tribunal_individual" name="tribunal" required class="{{ $campo }}">
                    <option value="">Escolha</option>
                    @foreach ($tribunais as $tribunal)
                        <option value="{{ $tribunal }}" @selected(old('tribunal') === $tribunal)>{{ $tribunal }}</option>
                    @endforeach
                </select>
                @error('tribunal') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label for="numero_individual" class="{{ $rotulo }}">Número CNJ</label>
                <input id="numero_individual" name="numero" required value="{{ old('numero') }}" placeholder="0000000-00.0000.0.00.0000" class="{{ $campo }}">
                @error('numero') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Consultar processo</button>
            </div>
        </form>
    </section>
    <form method="POST" action="{{ route('processos.consulta.lote.store') }}" class="mb-6 grid gap-4 rounded-card bg-superficie p-4 shadow-suave print:hidden"
          x-data="{ tipos: @js(old('tipos', ['cnj'])) }">
        @csrf
        @if ($principal)
            <input type="hidden" name="principal" value="{{ $principal->codigo_publico }}">
        @endif

        <fieldset class="flex flex-wrap gap-6">
            <legend class="{{ $rotulo }}">Tipos de consulta</legend>
            <label class="flex items-center gap-2 text-base"><input type="checkbox" name="tipos[]" value="cnj" x-model="tipos"> Número CNJ</label>
            <label class="flex items-center gap-2 text-base"><input type="checkbox" name="tipos[]" value="oab" x-model="tipos"> OAB</label>
            @error('tipos') <p class="w-full text-base text-red-700">{{ $message }}</p> @enderror
        </fieldset>

        <div x-show="tipos.includes('cnj')" x-cloak>
            <label for="numeros" class="{{ $rotulo }}">Número CNJ (até 40, separados por vírgula ou quebra de linha)</label>
            <textarea id="numeros" name="numeros" rows="3" class="{{ $campo }}" placeholder="0000000-00.0000.0.00.0000, 0000000-00.0000.0.00.0000">{{ old('numeros') }}</textarea>
            @error('numeros') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-4" x-show="tipos.includes('oab')" x-cloak>
            <div class="sm:col-span-2">
                <label for="oab" class="{{ $rotulo }}">Número da OAB</label>
                <input id="oab" name="oab" value="{{ old('oab') }}" inputmode="numeric" maxlength="20" class="{{ $campo }}">
                @error('oab') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="uf" class="{{ $rotulo }}">UF</label>
                <select id="uf" name="uf" class="{{ $campo }}">
                    <option value="">—</option>
                    @foreach ($ufs as $uf)
                        <option value="{{ $uf }}" @selected(old('uf') === $uf)>{{ $uf }}</option>
                    @endforeach
                </select>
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
        </div>

        <div>
            <label for="tribunal_lote" class="{{ $rotulo }}">Filtrar por tribunal (opcional)</label>
            <select id="tribunal_lote" name="tribunal" class="{{ $campo }}">
                <option value="">Todos os tribunais</option>
                @foreach ($tribunais as $tribunal)
                    <option value="{{ $tribunal }}" @selected(old('tribunal') === $tribunal)>{{ $tribunal }}</option>
                @endforeach
            </select>
            @error('tribunal') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>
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
                        <a href="{{ route('processos.consulta.lote', $consulta->codigo_publico) }}" class="text-titulo hover:underline">
                            {{ $consulta->created_at->format('d/m/Y H:i') }} · {{ in_array('cnj', $consulta->tipos, true) ? 'CNJ' : '' }}{{ in_array('oab', $consulta->tipos, true) ? ' OAB' : '' }}
                        </a>
                        <span class="text-texto-suave">{{ in_array($consulta->status, ['concluida', 'interrompida'], true) ? ($consulta->status === 'interrompida' ? 'Interrompida (limite do DataJud)' : 'Concluída') : 'Em andamento' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
