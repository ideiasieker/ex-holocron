<x-layouts.app titulo="Novo contrato">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <form method="POST" action="{{ route('contratos.store') }}" class="grid gap-4 rounded-card bg-superficie p-6 shadow-suave md:grid-cols-2">
        @csrf
        @if ($errors->any())
            <p class="md:col-span-2 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="md:col-span-2">
            <label for="atendimento" class="mb-1 block text-base font-medium">Atendimento (opcional, preenche com a última proposta)</label>
            <select id="atendimento" name="atendimento_id" class="{{ $campo }}" onchange="window.location = '{{ route('contratos.create') }}?atendimento=' + this.value">
                <option value="">Sem atendimento</option>
                @foreach ($atendimentos as $atendimentoOpcao)
                    <option value="{{ $atendimentoOpcao->id }}" @selected(optional($atendimentoSelecionado)->id === $atendimentoOpcao->id)>{{ $atendimentoOpcao->descricao ?: 'Atendimento #'.$atendimentoOpcao->id }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="contato_id" class="mb-1 block text-base font-medium">Cliente</label>
            <select id="contato_id" name="contato_id" required class="{{ $campo }}">
                <option value="">Escolha</option>
                @foreach ($contatos as $contato)<option value="{{ $contato->id }}" @selected((old('contato_id', request('contato_id', $preenchimento['contato_id'] ?? null))) == $contato->id)>{{ $contato->nome }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="tipo" class="mb-1 block text-base font-medium">Documento</label>
            <select id="tipo" name="tipo" required class="{{ $campo }}">
                <option value="contrato" @selected(old('tipo', request('tipo')) === 'contrato')>Contrato de prestação de serviços</option>
                <option value="procuracao" @selected(old('tipo', request('tipo')) === 'procuracao')>Procuração</option>
            </select>
        </div>
        <div>
            <label for="valor_inicial" class="mb-1 block text-base font-medium">Valor da inicial (R$)</label>
            <input id="valor_inicial" name="valor_inicial" type="number" step="0.01" min="0" value="{{ old('valor_inicial', $preenchimento['valor_inicial'] ?? null) }}" class="{{ $campo }}">
        </div>
        <div>
            <label for="quantidade_parcelas" class="mb-1 block text-base font-medium">Quantidade de parcelas</label>
            <input id="quantidade_parcelas" name="quantidade_parcelas" type="number" min="0" max="60" value="{{ old('quantidade_parcelas', 0) }}" class="{{ $campo }}">
        </div>
        <div>
            <label for="valor_parcela" class="mb-1 block text-base font-medium">Valor de cada parcela (R$)</label>
            <input id="valor_parcela" name="valor_parcela" type="number" step="0.01" min="0" value="{{ old('valor_parcela') }}" class="{{ $campo }}">
        </div>
        <div class="md:col-span-2">
            <label for="processos" class="mb-1 block text-base font-medium">Processos (opcional; Ctrl para escolher mais de um)</label>
            <select id="processos" name="processos[]" multiple size="6" class="{{ $campo }} h-auto py-2">
                @foreach ($processos as $processo)<option value="{{ $processo->id }}">{{ $processo->numeroCnjFormatado() ?? $processo->objeto }} · {{ $processo->contatos->first()?->nome }}</option>@endforeach
            </select>
        </div>
        <div class="flex justify-end md:col-span-2">
            <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar contrato</button>
        </div>
    </form>
</x-layouts.app>
