{{-- Tarefa do atendimento (núcleo D-81). Recebe $atendimento, $principal, $usuarios e $dataSugerida. --}}
@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto';
    $escolhidos = array_map('intval', (array) old('responsaveis', $atendimento->responsaveis->pluck('id')->all()));
@endphp

<form method="POST" action="{{ route('atendimentos.tarefas.store', $atendimento) }}" class="grid gap-4 sm:grid-cols-2">
    @csrf
    <div class="sm:col-span-2">
        <label for="tarefa-descricao" class="mb-1 block text-sm font-medium">Tarefa</label>
        <input id="tarefa-descricao" name="descricao" required maxlength="255" value="{{ old('descricao', 'Retorno do atendimento'.($principal ? ' de '.$principal->nome : '')) }}" class="{{ $campo }}">
        @error('descricao', 'tarefa') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="tarefa-data" class="mb-1 block text-sm font-medium">Data</label>
        <input id="tarefa-data" name="data" type="date" required value="{{ old('data', $dataSugerida->format('Y-m-d')) }}" class="{{ $campo }}">
        @error('data', 'tarefa') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <fieldset>
        <legend class="mb-1 block text-sm font-medium">Responsáveis</legend>
        <div class="max-h-32 space-y-1 overflow-auto">
            @foreach ($usuarios as $usuario)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $escolhidos, true)) class="accent-acento-forte">
                    {{ $usuario->name }}
                </label>
            @endforeach
        </div>
        @error('responsaveis', 'tarefa') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </fieldset>

    <div class="sm:col-span-2">
        <label for="tarefa-detalhes" class="mb-1 block text-sm font-medium">Detalhes <span class="font-normal text-texto-secundario">(opcional)</span></label>
        <textarea id="tarefa-detalhes" name="detalhes" rows="2" maxlength="5000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto">{{ old('detalhes') }}</textarea>
    </div>

    <div class="sm:col-span-2">
        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Criar tarefa</button>
    </div>
</form>
