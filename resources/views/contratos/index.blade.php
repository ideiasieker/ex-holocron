<x-layouts.app titulo="Gerador">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">{{ $contratos->total() }} {{ $contratos->total() === 1 ? 'documento' : 'documentos' }}</p>
        @can('financeiro.criar')
            <a data-personalizavel="contratos.botao_novo" href="{{ route('contratos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">+ Novo contrato</a>
        @endcan
    </div>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif

    <div data-personalizavel="contratos.tabela" class="overflow-x-auto rounded-card bg-superficie shadow-suave">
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
                            <span class="rounded-pill px-3 py-1 text-base font-medium {{ $contrato->situacao === 'assinado' ? 'bg-acento-suave text-acento-forte' : 'bg-areia-clara' }}">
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
                                    <button type="submit" class="rounded-pill bg-areia-clara px-3 py-1 text-base font-medium text-acento-forte hover:bg-acento-suave">Gerar documento</button>
                                </form>
                            @endcan
                            @can('financeiro.criar')
                                <form method="POST" action="{{ route('contratos.processos.vincular', $contrato) }}" class="mb-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input name="processo" required placeholder="Número CNJ do processo" class="w-40 rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                    <button type="submit" class="rounded-pill bg-superficie px-3 py-1 text-base ring-1 ring-acento hover:bg-acento-suave">Vincular processo</button>
                                </form>
                            @endcan
                            @if ($contrato->situacao !== 'assinado')
                                @can('financeiro.criar')
                                    <form method="POST" action="{{ route('contratos.assinar', $contrato) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="date" name="data_assinatura" required value="{{ now()->toDateString() }}" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                        <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo">Registrar assinatura</button>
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
