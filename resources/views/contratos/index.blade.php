<x-layouts.app titulo="Gerador">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">{{ $contratos->total() }} {{ $contratos->total() === 1 ? 'documento' : 'documentos' }}</p>
        @can('financeiro.criar')
            <a href="{{ route('contratos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">+ Novo contrato</a>
        @endcan
    </div>


    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[48rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <x-coluna-ordenavel campo="cliente" rotulo="Cliente" />
                    <x-coluna-ordenavel campo="tipo" rotulo="Tipo" />
                    <x-coluna-ordenavel campo="inicial" rotulo="Inicial" />
                    <x-coluna-ordenavel campo="parcelas" rotulo="Parcelas" />
                    <x-coluna-ordenavel campo="situacao" rotulo="Situação" />
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($contratos as $contrato)
                    <tr class="hover:bg-areia-clara">
                        <td class="px-4 py-3 font-semibold text-titulo">{{ $contrato->contato?->nome ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $contrato->tipo === 'procuracao' ? 'Procuração' : 'Contrato' }}</td>
                        <td class="px-4 py-3">{{ $contrato->valor_inicial ? 'R$ '.number_format((float) $contrato->valor_inicial, 2, ',', '.') : '—' }}</td>
                        <td class="px-4 py-3">{{ $contrato->quantidade_parcelas ? $contrato->quantidade_parcelas.'x de R$ '.number_format((float) $contrato->valor_parcela, 2, ',', '.') : '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-pill px-3 py-1 text-base font-medium {{ $contrato->situacao === 'assinado' ? 'bg-acento-suave text-titulo' : 'bg-areia-clara' }}">
                                {{ $contrato->situacao === 'assinado' ? 'Assinado em '.$contrato->data_assinatura?->format('d/m/Y') : 'Aguardando assinatura' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @can('financeiro.criar')
                                <form method="POST" action="{{ route('contratos.gerar', $contrato) }}" class="mb-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="modelo_id" required class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                        <option value="">Modelo</option>
                                        @foreach ($modelos->where('tipo', $contrato->tipo) as $modelo)
                                            <option value="{{ $modelo->id }}">{{ $modelo->nome }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-pill bg-areia-clara px-3 py-1 text-base font-medium text-titulo hover:bg-acento-suave">Gerar documento</button>
                                </form>
                                <form method="POST" action="{{ route('contratos.previa', $contrato) }}" class="mb-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <select name="modelo_id" required class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                        <option value="">Modelo</option>
                                        @foreach ($modelos->where('tipo', $contrato->tipo) as $modelo)
                                            <option value="{{ $modelo->id }}">{{ $modelo->nome }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-titulo hover:bg-acento">Gerar prévia para conferir</button>
                                </form>
                                @php($previa = $contrato->previa_docx_item_id ? ["nome" => $contrato->previa_nome, "pdf_web_url" => $contrato->previa_pdf_web_url] : null)
                                @if ($previa)
                                    <div class="mb-2 flex flex-wrap items-center gap-2 text-base">
                                        <span>Prévia: {{ $previa['nome'] }}</span>
                                        @if (! empty($previa['pdf_web_url']))
                                            <a href="{{ $previa['pdf_web_url'] }}" target="_blank" rel="noopener" class="font-medium text-titulo underline">Abrir o PDF em nova aba</a>
                                        @endif
                                        <form method="POST" action="{{ route('contratos.previa.confirmar', $contrato) }}">
                                            @csrf
                                            <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo hover:bg-acento-texto">Confirmar e gerar documento final</button>
                                        </form>
                                    </div>
                                @endif
                            @endcan
                            @can('financeiro.criar')
                                <form method="POST" action="{{ route('contratos.processos.vincular', $contrato) }}" class="mb-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="processo" required placeholder="Número CNJ do processo" class="w-40 rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                    <button type="submit" class="rounded-pill bg-areia-clara px-3 py-1 text-base  hover:bg-acento-suave">Vincular processo</button>
                                </form>
                            @endcan
                            @if ($contrato->situacao !== 'assinado')
                                @can('financeiro.criar')
                                    <form method="POST" action="{{ route('contratos.assinar', $contrato) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="date" name="data_assinatura" required value="{{ now()->toDateString() }}" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo">Registrar assinatura</button>
                                    </form>
                                    <form method="POST" action="{{ route('contratos.assinado.enviar', $contrato) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <label class="text-base">Via assinada (PDF)
                                            <input type="file" name="arquivo" accept="application/pdf" required class="text-base">
                                        </label>
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo">Enviar via assinada</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">Nenhum contrato cadastrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $contratos->links() }}</div>
</x-layouts.app>
