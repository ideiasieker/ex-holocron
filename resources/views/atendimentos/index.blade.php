@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $botaoAcao = 'inline-flex items-center rounded-pill bg-areia-clara px-3 py-1 text-base font-medium text-titulo hover:bg-acento-suave';
@endphp

<x-layouts.app titulo="Atendimento" sem-titulo>
    {{-- Busca contínua (especificação 8.8): recarrega a página 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route('atendimentos.index') }}"
        class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
        x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
    >
        <div class="min-w-64 flex-1">
            <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
            <input
                id="q"
                name="q"
                x-ref="termo"
                value="{{ $filtros['q'] ?? '' }}"
                placeholder="Nome do contato ou assunto"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input.debounce.300ms="enviar()"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
        </div>

        <div>
            <label for="responsavel" class="mb-1 block text-base font-medium">Responsável</label>
            <select id="responsavel" name="responsavel" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                @foreach ($usuarios as $usuario)
                    <option value="{{ $usuario->id }}" @selected((int) ($filtros['responsavel'] ?? 0) === $usuario->id)>{{ $usuario->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="resultado" class="mb-1 block text-base font-medium">Resultado</label>
            <select id="resultado" name="resultado" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todos</option>
                <option value="sem_resultado" @selected(($filtros['resultado'] ?? '') === 'sem_resultado')>Sem resultado</option>
                @foreach ($resultados as $resultado)
                    <option value="{{ $resultado->value }}" @selected(($filtros['resultado'] ?? '') === $resultado->value)>{{ $resultado->rotulo() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="de" class="mb-1 block text-base font-medium">De</label>
            <input id="de" type="date" name="de" value="{{ $filtros['de'] ?? '' }}" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        </div>
        <div>
            <label for="ate" class="mb-1 block text-base font-medium">Até</label>
            <input id="ate" type="date" name="ate" value="{{ $filtros['ate'] ?? '' }}" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        </div>

        <noscript><button data-personalizavel="atendimentos.lista.botao_buscar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
        <x-filtro-etiqueta :etiquetas="$etiquetas" :atuais="$filtros['etiquetas'] ?? []" icone />
    </form>


    @if ($pendencias->isNotEmpty())
        <section data-personalizavel="atendimentos.lista.bloco_em_aberto_compromissos_sem_atendimento_registrado" class="mb-6 rounded-card bg-superficie p-4 shadow-suave" aria-labelledby="pendencias">
            <h2 id="pendencias" class="mb-3 text-lg font-semibold text-titulo">Em aberto: compromissos sem atendimento registrado</h2>
            <div class="overflow-x-auto">
                <table class="lista-cartoes w-full text-left text-base">
                    <thead class="text-base uppercase tracking-wide text-texto-secundario">
                        <tr class="border-b border-borda">
                            <th scope="col" class="px-4 py-2 font-medium">Data</th>
                            <th scope="col" class="px-4 py-2 font-medium">Contato</th>
                            <th scope="col" class="px-4 py-2 font-medium">Compromisso</th>
                            <th scope="col" class="px-4 py-2 font-medium">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-borda">
                        @foreach ($pendencias as $pendencia)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2 tabular-nums">{{ $pendencia->inicio->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2 font-semibold text-titulo">
                                    {{ $pendencia->contato->nome }}
                                    @if ($telefone = $pendencia->contato->telefonePrincipal()?->numeroFormatado())
                                        <span class="font-normal text-texto-secundario">· {{ $telefone }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2">{{ $pendencia->titulo }}</td>
                                <td class="whitespace-nowrap px-4 py-2">
                                    <div class="flex items-center gap-2">
                                        @can('atendimento.criar')
                                            <a href="{{ route('atendimentos.create', ['evento' => $pendencia->id]) }}" class="{{ $botaoAcao }}">Registrar atendimento</a>
                                        @endcan
                                        @can('agenda.editar')
                                            <form method="POST" action="{{ route('eventos.situacao', $pendencia) }}" class="flex items-center gap-2">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="situacao" value="cancelado">
                                                <input name="motivo_cancelamento" required maxlength="500" placeholder="Motivo do cancelamento" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                                <button type="submit" class="rounded-pill px-3 py-1 text-base text-red-700 hover:bg-red-50">Cancelar</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">
            {{ $atendimentos->total() }} {{ $atendimentos->total() === 1 ? 'atendimento' : 'atendimentos' }}
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <x-exportar />
            @can('atendimento.criar')
                <a data-personalizavel="atendimentos.botao_novo" href="{{ route('atendimentos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo atendimento</a>
            @endcan
        </div>
    </div>

    <div data-personalizavel="atendimentos.tabela" class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[56rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr class="border-b border-borda">
                    <x-coluna-ordenavel campo="data" rotulo="Data" />
                    <x-coluna-ordenavel campo="contato" rotulo="Contato" />
                    <x-coluna-ordenavel campo="assunto" rotulo="Assunto" />
                    <x-coluna-ordenavel campo="responsaveis" rotulo="Responsáveis" />
                    <x-coluna-ordenavel campo="situacao" rotulo="Situação" />
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @forelse ($atendimentos as $atendimento)
                    @php
                        $principal = $atendimento->contatos->firstWhere('pivot.principal', true) ?? $atendimento->contatos->first();
                        $outros = $atendimento->contatos->count() - 1;
                        $aceita = $atendimento->propostaAceita();
                        $ultima = $atendimento->ultimaProposta();
                    @endphp
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('atendimentos.show', $atendimento) }}" class="hover:underline">{{ $atendimento->realizado_em?->format('d/m/Y H:i') ?? 'Sem data' }}</a>
                        </td>
                        <td class="px-4 py-3 font-semibold text-titulo">
                            @can('atendimento.editar')
                                <a href="{{ route('atendimentos.edit', $atendimento) }}" class="hover:underline" title="Editar atendimento">{{ $principal?->nome ?? 'Sem contato' }}</a>
                            @else
                                {{ $principal?->nome ?? 'Sem contato' }}
                            @endcan
                            @if ($outros > 0)
                                <span class="text-base font-normal text-texto-secundario">e mais {{ $outros }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-texto-secundario">{{ \Illuminate\Support\Str::limit($atendimento->descricao, 100) }}<x-etiquetas-chips :etiquetas="$atendimento->etiquetas" /></td>
                        <td class="px-4 py-3">{{ $atendimento->responsaveis->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-2">
                                @if ($atendimento->gravacaoPendente())
                                    <span class="rounded-pill bg-amber-100 px-3 py-1 text-base font-medium text-amber-800">Gravação pendente</span>
                                @endif
                                @if ($aceita)
                                    <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">Proposta aceita</span>
                                @elseif ($ultima?->enviada_em)
                                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">Proposta enviada</span>
                                @endif
                                @if ($atendimento->resultado)
                                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $atendimento->resultado->rotulo() }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex items-center gap-2">
                                @can('financeiro.criar')
                                    <a href="{{ route('contratos.create', array_filter(['tipo' => 'contrato', 'contato_id' => $principal?->id])) }}" class="{{ $botaoAcao }}">Gerar contrato</a>
                                    <a href="{{ route('contratos.create', array_filter(['tipo' => 'procuracao', 'contato_id' => $principal?->id])) }}" class="{{ $botaoAcao }}">Gerar procuração</a>
                                @endcan
                                @can('processos.criar')
                                    <form method="POST" action="{{ route('atendimentos.processo.store', $atendimento) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="{{ $botaoAcao }}">Transformar em processo (Fazer)</button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">Nenhum atendimento encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $atendimentos->links() }}</div>
</x-layouts.app>
