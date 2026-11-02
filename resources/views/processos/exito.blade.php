<x-layouts.app titulo="Honorário de êxito">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <p class="mb-4 text-base text-texto-secundario">{{ $processo->numeroCnjFormatado() ?? $processo->objeto }}</p>

    <form method="POST" action="{{ route('processos.exito.update', $processo) }}" class="grid gap-4 rounded-card bg-superficie p-6 shadow-suave md:grid-cols-2">
        @csrf
        @if ($errors->any())
            <p class="md:col-span-2 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
        @endif
        <div>
            <label for="percentual_exito" class="mb-1 block text-base font-medium">Percentual do êxito (%)</label>
            <input id="percentual_exito" name="percentual_exito" type="number" step="0.01" min="0" max="100" required value="{{ old('percentual_exito', $processo->percentual_exito) }}" class="{{ $campo }}">
        </div>
        <div>
            <label for="valor_executado" class="mb-1 block text-base font-medium">Valor executado (R$)</label>
            <input id="valor_executado" name="valor_executado" type="number" step="0.01" min="0" required value="{{ old('valor_executado', $processo->valor_executado) }}" class="{{ $campo }}">
        </div>
        <div>
            <label for="mandado_pagamento_em" class="mb-1 block text-base font-medium">Data do mandado de pagamento</label>
            <input id="mandado_pagamento_em" name="mandado_pagamento_em" type="date" required value="{{ old('mandado_pagamento_em', $processo->mandado_pagamento_em?->toDateString()) }}" class="{{ $campo }}">
        </div>
        <p class="md:col-span-2 text-base text-texto-secundario">Ao informar o mandado, o honorário de êxito é lançado no Financeiro uma única vez. O percentual não pode ser alterado depois disso.</p>
        <div class="flex justify-end md:col-span-2">
            <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar honorário de êxito</button>
        </div>
    </form>
</x-layouts.app>
