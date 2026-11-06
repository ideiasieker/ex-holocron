<x-layouts.app titulo="Recibo">
    <div class="mb-4 flex justify-end print:hidden">
        <button type="button" onclick="window.print()" title="Imprimir recibo" aria-label="Imprimir recibo" class="flex size-9 items-center justify-center rounded-pill bg-areia-clara text-titulo hover:bg-acento-suave"><x-icone nome="imprimir" /></button>
    </div>

    <article class="mx-auto max-w-2xl rounded-card border border-borda p-8 text-base text-texto print:border-0 print:p-0">
        <header class="mb-6 border-b border-borda pb-4">
            <p class="text-lg font-bold text-titulo">{{ $escritorio->nome }}</p>
            @if ($escritorio->endereco)<p>{{ $escritorio->endereco }}</p>@endif
            @if ($escritorio->oab)<p>OAB {{ $escritorio->oab }}</p>@endif
        </header>

        <h1 class="mb-4 text-center text-lg font-bold uppercase text-titulo">Recibo nº {{ $lancamento->id }}</h1>

        <dl class="grid gap-3 sm:grid-cols-2">
            <div>
                <dt class="text-texto-secundario">Recebi de</dt>
                <dd class="font-medium text-titulo">{{ $lancamento->contato?->nome ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-texto-secundario">Valor</dt>
                <dd class="font-medium text-titulo">R$ {{ number_format((float) ((float) $lancamento->valor_pago > 0 ? $lancamento->valor_pago : $lancamento->valor), 2, ',', '.') }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-texto-secundario">Referente a</dt>
                <dd class="font-medium text-titulo">{{ $lancamento->descricao }}</dd>
            </div>
            @if ($lancamento->processo)
                <div class="sm:col-span-2">
                    <dt class="text-texto-secundario">Processo</dt>
                    <dd class="text-titulo">{{ $lancamento->processo->numeroCnjFormatado() ?? $lancamento->processo->objeto }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-texto-secundario">Data do pagamento</dt>
                <dd class="text-titulo">{{ $lancamento->data_pagamento?->format('d/m/Y') ?? '—' }}</dd>
            </div>
        </dl>

        <p class="mt-10 text-center text-texto-secundario">Data: ____ / ____ / ________</p>
        <p class="mt-10 text-center text-titulo">______________________________________<br>{{ $escritorio->advogado_responsavel ?: $escritorio->nome }}</p>
    </article>
</x-layouts.app>
