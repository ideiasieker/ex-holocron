@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
@endphp

<x-layouts.app titulo="Atendimento">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <p class="max-w-2xl text-texto-secundario">
            Registro do que foi conversado com o contato. A proposta aceita abre o caso.
        </p>

        @can('atendimento.criar')
            <a href="{{ route('atendimentos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo atendimento</a>
        @endcan
    </div>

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
            <label for="modalidade" class="mb-1 block text-base font-medium">Modalidade</label>
            <select id="modalidade" name="modalidade" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                <option value="presencial" @selected(($filtros['modalidade'] ?? '') === 'presencial')>Presencial</option>
                <option value="virtual" @selected(($filtros['modalidade'] ?? '') === 'virtual')>Virtual</option>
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
            <label for="gravacao" class="mb-1 block text-base font-medium">Gravação</label>
            <select id="gravacao" name="gravacao" @change="$root.submit()" class="{{ $seletor }}">
                <option value="">Todas</option>
                <option value="pendente" @selected(($filtros['gravacao'] ?? '') === 'pendente')>Pendente</option>
            </select>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
        <div>
            <label for="de" class="mb-1 block text-base font-medium">De</label>
            <input id="de" type="date" name="de" value="{{ $filtros['de'] ?? '' }}" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        </div>
        <div>
            <label for="ate" class="mb-1 block text-base font-medium">Até</label>
            <input id="ate" type="date" name="ate" value="{{ $filtros['ate'] ?? '' }}" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
        </div>
        <div>
            <label for="por_pagina" class="mb-1 block text-base font-medium">Por página</label>
            <select id="por_pagina" name="por_pagina" @change="$root.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                @foreach ([10, 25, 50, 100] as $opcao)
                    <option value="{{ $opcao }}" @selected((int) ($filtros['por_pagina'] ?? 25) === $opcao)>{{ $opcao }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <p class="mb-3 text-base text-texto-secundario">
        {{ $atendimentos->total() }} {{ $atendimentos->total() === 1 ? 'atendimento' : 'atendimentos' }}
    </p>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="w-full min-w-[56rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Data</th>
                    <th scope="col" class="px-4 py-3 font-medium">Contato</th>
                    <th scope="col" class="px-4 py-3 font-medium">Assunto</th>
                    <th scope="col" class="px-4 py-3 font-medium">Modalidade</th>
                    <th scope="col" class="px-4 py-3 font-medium">Responsáveis</th>
                    <th scope="col" class="px-4 py-3 font-medium">Situação</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($atendimentos as $atendimento)
                    @php
                        $principal = $atendimento->contatos->firstWhere('pivot.principal', true) ?? $atendimento->contatos->first();
                        $outros = $atendimento->contatos->count() - 1;
                        $aceita = $atendimento->propostaAceita();
                        $ultima = $atendimento->ultimaProposta();
                    @endphp
                    <tr class="border-t border-borda hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-4 py-3">
                            <a href="{{ route('atendimentos.show', $atendimento) }}" class="hover:underline">{{ $atendimento->realizado_em?->format('d/m/Y H:i') ?? 'Sem data' }}</a>
                        </td>
                        <td class="px-4 py-3 font-semibold text-titulo">
                            {{ $principal?->nome ?? 'Sem contato' }}
                            @if ($outros > 0)
                                <span class="text-base font-normal text-texto-secundario">e mais {{ $outros }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-texto-secundario">{{ \Illuminate\Support\Str::limit($atendimento->descricao, 100) }}<x-etiquetas-chips :etiquetas="$atendimento->etiquetas" /></td>
                        <td class="px-4 py-3">{{ $atendimento->modalidade->rotulo() }}</td>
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
