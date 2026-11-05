@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $processoAtual = $processo ? (object) ['id' => $processo->id, 'nome' => \App\Http\Controllers\TarefaController::nomeDoVinculo($processo)] : null;
@endphp

<x-layouts.app titulo="Novo prazo">
    @if ($errors->any())
        <div class="mb-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <p class="mb-6 max-w-2xl text-texto-secundario">Prazo lançado à mão. O prazo que vem de uma publicação é criado no tratamento dela.</p>

    <form method="POST" action="{{ route('prazos.store') }}" class="space-y-6">
        @csrf
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <x-seletor-contato nome="processo_id" rotulo="Processo" :contato="$processoAtual" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />

            <div class="grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-3">
                    <label for="descricao" class="{{ $rotulo }}">Descrição</label>
                    <input id="descricao" name="descricao" required maxlength="255" value="{{ old('descricao') }}" placeholder="Ex.: contestação" class="{{ $campo }}">
                </div>
                <div>
                    <label for="tipo" class="{{ $rotulo }}">Tipo</label>
                    <select id="tipo" name="tipo" class="{{ $campo }}">
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->value }}" @selected(old('tipo', 'legal') === $tipo->value)>{{ $tipo->rotulo() }}</option>
                        @endforeach
                    </select>
                </div>
                @include('prazos-audiencias.partes.contagem', ['valores' => []])
            </div>
        </section>

        <x-etiquetas em="prazo" />

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar prazo</button>
            <a data-personalizavel="prazos.prazo_form.botao_cancelar" href="{{ route('prazos-audiencias.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
