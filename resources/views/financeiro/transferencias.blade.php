<x-layouts.app titulo="Transferências entre caixas">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <section data-personalizavel="financeiro.transferencias.bloco_solicitar_transferencia" class="mb-6 max-w-3xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Solicitar transferência</h2>
        <form method="POST" action="{{ route('financeiro.transferencias.store') }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            <label class="text-base"><span class="mb-1 block font-medium">Caixa de origem</span>
                <select name="caixa_origem_id" required class="{{ $campo }}">
                    @foreach ($caixas as $caixa)<option value="{{ $caixa->id }}">{{ $caixa->nome }}</option>@endforeach
                </select></label>
            <label class="text-base"><span class="mb-1 block font-medium">Caixa de destino</span>
                <select name="caixa_destino_id" required class="{{ $campo }}">
                    @foreach ($caixas as $caixa)<option value="{{ $caixa->id }}">{{ $caixa->nome }}</option>@endforeach
                </select></label>
            <label class="text-base"><span class="mb-1 block font-medium">Valor (R$)</span>
                <input name="valor" type="number" step="0.01" min="0.01" required class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Data</span>
                <input name="data" type="date" required value="{{ now()->toDateString() }}" class="{{ $campo }}"></label>
            <label class="text-base md:col-span-2"><span class="mb-1 block font-medium">Descrição</span>
                <input name="descricao" required maxlength="255" class="{{ $campo }}"></label>
            <div class="md:col-span-2">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Solicitar</button>
            </div>
        </form>
    </section>

    <section data-personalizavel="financeiro.transferencias.bloco_aguardando_aprovacao" class="mb-6 max-w-3xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Aguardando aprovação</h2>
        <ul class="space-y-2 text-base">
            @forelse ($pendentes as $transferencia)
                <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span class="w-24 shrink-0 text-texto-secundario">{{ $transferencia->data->format('d/m/Y') }}</span>
                    <span class="flex-1">{{ $transferencia->origem->nome }} → {{ $transferencia->destino->nome }}: {{ $transferencia->descricao }}</span>
                    <span class="tabular-nums">R$ {{ number_format((float) $transferencia->valor, 2, ',', '.') }}</span>
                    <span class="text-texto-secundario">por {{ $transferencia->solicitante->name }}</span>
                    @if ($admin)
                        <form method="POST" action="{{ route('financeiro.transferencias.aprovar', $transferencia) }}">@csrf<button class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo"><x-icone nome="aprovar" pequeno class="inline align-[-0.15em]" /> Aprovar</button></form>
                        <form method="POST" action="{{ route('financeiro.transferencias.recusar', $transferencia) }}">@csrf<button class="rounded-pill bg-superficie px-3 py-1 text-base ring-1 ring-acento"><x-icone nome="recusar" pequeno class="inline align-[-0.15em]" /> Recusar</button></form>
                    @endif
                </li>
            @empty
                <li class="px-3 py-2 text-texto-suave">Nenhuma transferência aguardando.</li>
            @endforelse
        </ul>
    </section>

    <section data-personalizavel="financeiro.transferencias.bloco_decididas" class="max-w-3xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Decididas</h2>
        <ul class="space-y-2 text-base">
            @forelse ($historico as $transferencia)
                <li class="flex flex-wrap gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span class="w-24 shrink-0 text-texto-secundario">{{ $transferencia->data->format('d/m/Y') }}</span>
                    <span class="flex-1">{{ $transferencia->origem->nome }} → {{ $transferencia->destino->nome }}: {{ $transferencia->descricao }}</span>
                    <span class="tabular-nums">R$ {{ number_format((float) $transferencia->valor, 2, ',', '.') }}</span>
                    <span class="text-texto-secundario">{{ $transferencia->situacao === 'aprovada' ? 'Aprovada' : 'Recusada' }}</span>
                </li>
            @empty
                <li class="px-3 py-2 text-texto-suave">Nenhuma transferência decidida.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.app>
