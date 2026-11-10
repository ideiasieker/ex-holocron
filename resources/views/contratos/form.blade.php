<x-layouts.app titulo="Gerador de contratos">
    @php
        $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
        $areaTexto = 'block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    @endphp

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    {{-- Em andamento: o contrato já cadastrado, com a prévia para conferir e confirmar. --}}
    @if ($contratoPendente)
        <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-2 font-semibold text-titulo">{{ $contratoPendente->tipo === 'procuracao' ? 'Procuração' : 'Contrato' }} de {{ $contratoPendente->contato?->nome }}</h2>
            @if ($contratoPendente->previa_docx_item_id)
                <p class="mb-3 text-base">Prévia: {{ $contratoPendente->previa_nome }}</p>
                <div class="flex flex-wrap items-center gap-3">
                    @if ($contratoPendente->previa_pdf_web_url)
                        <a href="{{ $contratoPendente->previa_pdf_web_url }}" target="_blank" rel="noopener" class="font-medium text-titulo underline">Abrir o PDF em nova aba</a>
                    @endif
                    <form method="POST" action="{{ route('contratos.previa.confirmar', $contratoPendente) }}">
                        @csrf
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Confirmar e gerar documento final</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('contratos.previa', $contratoPendente) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <label class="text-base">Modelo
                        <select name="modelo_id" required class="{{ $campo }}">
                            <option value="">Escolha</option>
                            @foreach ($modelos->where('tipo', $contratoPendente->tipo) as $modelo)
                                <option value="{{ $modelo->id }}">{{ $modelo->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit" class="rounded-pill bg-acento-suave px-4 py-2 text-base font-medium text-titulo hover:bg-acento">Gerar prévia para conferir</button>
                </form>
            @endif
        </section>
    @endif

    <form method="POST" action="{{ route('contratos.store') }}" class="grid gap-4 rounded-card bg-superficie p-6 shadow-suave md:grid-cols-2"
          x-data="{
              atendimentos: @js($atendimentosMapa),
              atendimentoId: '{{ old('atendimento_id', $atendimentoSelecionado?->id) }}',
              contatoId: '{{ old('contato_id', $preenchimento['contato_id'] ?? null) }}',
              valorInicial: '{{ old('valor_inicial', $preenchimento['valor_inicial'] ?? null) }}',
              escolher(id) {
                  this.atendimentoId = id;
                  const dados = this.atendimentos[id];
                  if (dados) {
                      this.contatoId = dados.contato_id ?? this.contatoId;
                      this.valorInicial = dados.valor ?? '';
                  }
              },
              get selecionado() { return this.atendimentos[this.atendimentoId] ?? null; }
          }">
        @csrf

        <div class="md:col-span-2">
            <label for="atendimento" class="mb-1 block text-base font-medium">Atendimento (preenche cliente, valor e cláusulas)</label>
            <select id="atendimento" name="atendimento_id" x-model="atendimentoId" @change="escolher($event.target.value)" class="{{ $campo }}">
                <option value="">Sem atendimento</option>
                @foreach ($atendimentos as $atendimentoOpcao)
                    <option value="{{ $atendimentoOpcao->id }}">{{ $atendimentoOpcao->descricao ?: 'Atendimento #'.$atendimentoOpcao->id }}</option>
                @endforeach
            </select>
        </div>

        <template x-if="selecionado">
            <div class="space-y-1 rounded-card bg-areia-clara p-4 text-base md:col-span-2">
                <p><span class="font-medium">Forma de pagamento:</span> <span x-text="selecionado.forma ?? '—'"></span></p>
                <p><span class="font-medium">Poderes para a procuração:</span> <span x-text="selecionado.poderes || '—'"></span></p>
                <p><span class="font-medium">Cláusulas do contrato:</span> <span x-text="selecionado.clausulas || '—'"></span></p>
            </div>
        </template>

        <div>
            <label for="contato_id" class="mb-1 block text-base font-medium">Cliente</label>
            <select id="contato_id" name="contato_id" x-model="contatoId" required class="{{ $campo }}">
                <option value="">Escolha</option>
                @foreach ($contatos as $contato)<option value="{{ $contato->id }}">{{ $contato->nome }}</option>@endforeach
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
            <input id="valor_inicial" name="valor_inicial" type="number" step="0.01" min="0" x-model="valorInicial" class="{{ $campo }}">
        </div>
        <div>
            <label for="quantidade_parcelas" class="mb-1 block text-base font-medium">Quantidade de parcelas</label>
            <input id="quantidade_parcelas" name="quantidade_parcelas" type="number" min="0" max="60" value="{{ old('quantidade_parcelas', 0) }}" class="{{ $campo }}">
        </div>
        <div>
            <label for="valor_parcela" class="mb-1 block text-base font-medium">Valor de cada parcela (R$)</label>
            <input id="valor_parcela" name="valor_parcela" type="number" step="0.01" min="0" value="{{ old('valor_parcela') }}" class="{{ $campo }}">
        </div>
        <div>
            <label for="dia_vencimento" class="mb-1 block text-base font-medium">Dia de vencimento (mensal)</label>
            <input id="dia_vencimento" name="dia_vencimento" type="number" min="1" max="28" value="{{ old('dia_vencimento') }}" placeholder="Ex.: 10" class="{{ $campo }}">
        </div>
        <div>
            <label for="modelo_id" class="mb-1 block text-base font-medium">Modelo</label>
            <select id="modelo_id" name="modelo_id" class="{{ $campo }}">
                <option value="">Só cadastrar, sem prévia</option>
                @foreach ($modelos as $modelo)<option value="{{ $modelo->id }}" @selected(old('modelo_id') == $modelo->id)>{{ $modelo->nome }} ({{ $modelo->tipo }})</option>@endforeach
            </select>
        </div>
        <div class="md:col-span-2">
            <label for="processos" class="mb-1 block text-base font-medium">Processos (opcional; Ctrl para escolher mais de um)</label>
            <select id="processos" name="processos[]" multiple size="6" class="{{ $areaTexto }} h-auto py-2">
                @foreach ($processos as $processo)<option value="{{ $processo->id }}">{{ $processo->numeroCnjFormatado() ?? $processo->objeto }} · {{ $processo->contatos->first()?->nome }}</option>@endforeach
            </select>
        </div>
        <div class="flex justify-end gap-3 md:col-span-2">
            <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar e gerar prévia</button>
        </div>
    </form>
</x-layouts.app>
