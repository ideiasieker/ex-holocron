@php
    $rotulo = 'mb-1 block text-base font-medium';
    $campo = 'w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
@endphp

<x-layouts.app titulo="Adicionar processo">
    <div class="mb-6 max-w-3xl text-texto-secundario">
        <p>Cadastro rápido a partir da consulta. Falta a área: o processo fica marcado como incompleto até alguém completar o cadastro.</p>
    </div>

    <form method="POST" action="{{ route('processos.adicionar.store') }}" class="grid max-w-3xl gap-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        <input type="hidden" name="numero" value="{{ $numero }}">
        <input type="hidden" name="tribunal" value="{{ $tribunal }}">
        <input type="hidden" name="orgao_julgador" value="{{ $orgaoJulgador }}">
        <input type="hidden" name="data_distribuicao" value="{{ $dataDistribuicao }}">

        <div class="grid gap-1 rounded-card bg-areia-clara p-4 text-base">
            <span><strong>Número:</strong> {{ $numero }}</span>
            <span><strong>Tribunal:</strong> {{ $tribunal ?? '—' }}</span>
            <span><strong>Órgão julgador:</strong> {{ $orgaoJulgador ?? '—' }}</span>
        </div>

        <div>
            <label for="titulo" class="{{ $rotulo }}">Título</label>
            <input id="titulo" name="titulo" required maxlength="255" value="{{ old('titulo') }}" placeholder="Ex.: MARCIO x TOMAS" class="{{ $campo }}">
            @error('titulo') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="instancia" class="{{ $rotulo }}">Instância</label>
            <select id="instancia" name="instancia" class="{{ $campo }}">
                @foreach (\App\Enums\InstanciaProcesso::cases() as $instancia)
                    <option value="{{ $instancia->value }}" @selected(old('instancia', \App\Enums\InstanciaProcesso::PrimeiroGrau->value) === $instancia->value)>{{ $instancia->rotulo() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="cliente" class="{{ $rotulo }}">Cliente</label>
            <input id="cliente" name="cliente" required maxlength="255" value="{{ old('cliente') }}" placeholder="Nome do contato (se já existir, é usado; se não, é criado)" class="{{ $campo }}">
            @error('cliente') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </div>

        @if (session('opcoes_cliente'))
            <fieldset>
                <legend class="{{ $rotulo }}">Qual destes contatos é o cliente?</legend>
                <div class="grid gap-2 text-base">
                    @foreach (session('opcoes_cliente') as $codigo => $rotuloOpcao)
                        <label class="flex items-center gap-2"><input type="radio" name="cliente_codigo" value="{{ $codigo }}" required class="accent-acento-forte"> {{ $rotuloOpcao }}</label>
                    @endforeach
                </div>
                @error('cliente_codigo') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
            </fieldset>
        @endif

        <div>
            <label for="pasta" class="{{ $rotulo }}">Pasta</label>
            <input id="pasta" name="pasta" maxlength="30" value="{{ old('pasta') }}" class="{{ $campo }}">
        </div>

        <fieldset>
            <legend class="{{ $rotulo }}">Responsáveis</legend>
            <div class="flex flex-wrap gap-4 text-base">
                @foreach ($usuarios as $usuario)
                    <label class="flex items-center gap-2"><input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, (array) old('responsaveis', [auth()->id()]))) class="accent-acento-forte"> {{ $usuario->name }}</label>
                @endforeach
            </div>
            @error('responsaveis') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
        </fieldset>

        <label class="flex items-center gap-2 text-base">
            <input type="checkbox" name="ir_para_ficha" value="1" @checked(old('ir_para_ficha', true)) class="accent-acento-forte"> Ir para a ficha do processo ao salvar
        </label>

        <div class="flex gap-3">
            <a href="{{ route('processos.consulta') }}" class="rounded-pill px-4 py-2 text-base text-texto-secundario hover:underline">Descartar</a>
            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Adicionar</button>
        </div>
    </form>
</x-layouts.app>
