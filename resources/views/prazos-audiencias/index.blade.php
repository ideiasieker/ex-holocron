@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $abas = [
        'prazos' => 'Prazos',
        'audiencias' => 'Audiências',
        'remarcacoes' => 'Pedidos de remarcação ('.$remarcacoes->count().')',
    ];
    $decide = auth()->user()->can('aprovar-remarcacao');
@endphp

<x-layouts.app titulo="Prazos e Audiências">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    <section class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($indicadores as $rotulo => $quantidade)
            <div class="rounded-card bg-superficie p-4 shadow-suave">
                <p class="text-base text-texto-secundario">{{ $rotulo }}</p>
                <p @class(['text-2xl font-semibold', 'text-red-700' => $rotulo === 'Prazos atrasados' && $quantidade > 0, 'text-titulo' => ! ($rotulo === 'Prazos atrasados' && $quantidade > 0)])>{{ $quantidade }}</p>
            </div>
        @endforeach
    </section>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <nav class="flex flex-wrap gap-2" aria-label="Abas">
            @foreach ($abas as $chave => $rotulo)
                <a href="{{ route('prazos-audiencias.index', ['aba' => $chave]) }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-acento font-medium text-titulo' => $aba === $chave, 'bg-superficie hover:bg-acento-suave' => $aba !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>
        @can('prazos_audiencias.criar')
            <div class="ml-auto flex gap-2">
                <a data-lightbox href="{{ route('prazos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Novo prazo</a>
                <a data-lightbox href="{{ route('audiencias.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Nova audiência</a>
            </div>
        @endcan
    </div>

    @error('decisao')
        <p class="mb-4 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    @if ($aba !== 'remarcacoes')
        {{-- Busca contínua (especificação 8.8) e filtros --}}
        <form
            method="GET"
            action="{{ route('prazos-audiencias.index') }}"
            class="mb-6 flex flex-wrap items-end gap-3 rounded-card bg-superficie p-4 shadow-suave"
            x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }"
        >
            <input type="hidden" name="aba" value="{{ $aba }}">
            <div class="min-w-64 flex-1">
                <label for="q" class="mb-1 block text-base font-medium">Buscar</label>
                <input id="q" name="q" x-ref="termo" value="{{ $filtros['q'] ?? '' }}" placeholder="{{ $aba === 'prazos' ? 'Descrição, número do processo ou parte' : 'Local, número do processo ou parte' }}" autocomplete="off"
                    @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                    @input.debounce.300ms="enviar()" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
            </div>
            <div>
                <label for="de" class="mb-1 block text-base font-medium">De</label>
                <input id="de" name="de" type="date" value="{{ $filtros['de'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
            </div>
            <div>
                <label for="ate" class="mb-1 block text-base font-medium">Até</label>
                <input id="ate" name="ate" type="date" value="{{ $filtros['ate'] ?? '' }}" @change="$root.submit()" class="{{ $seletor }}">
            </div>
            <x-filtro-etiqueta :etiquetas="$etiquetas" :atual="$filtros['etiqueta'] ?? null" />
            <div>
                <label for="responsavel" class="mb-1 block text-base font-medium">Responsável</label>
                <select id="responsavel" name="responsavel" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todos</option>
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected(($filtros['responsavel'] ?? '') === (string) $usuario->id)>{{ $usuario->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($aba === 'prazos')
                <div>
                    <label for="estado" class="mb-1 block text-base font-medium">Estado</label>
                    <select id="estado" name="estado" @change="$root.submit()" class="{{ $seletor }}">
                        <option value="abertos" @selected(($filtros['estado'] ?? 'abertos') === 'abertos')>Abertos</option>
                        <option value="todos" @selected(($filtros['estado'] ?? '') === 'todos')>Todos</option>
                        @foreach ($estados as $estado)
                            <option value="{{ $estado->id }}" @selected(($filtros['estado'] ?? '') === (string) $estado->id)>{{ $estado->nome }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div>
                    <label for="situacao" class="mb-1 block text-base font-medium">Situação</label>
                    <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                        @foreach ($situacoesAudiencia as $situacao)
                            <option value="{{ $situacao->value }}" @selected(($filtros['situacao'] ?? 'designada') === $situacao->value)>{{ $situacao->rotulo() }}</option>
                        @endforeach
                        <option value="todas" @selected(($filtros['situacao'] ?? '') === 'todas')>Todas</option>
                    </select>
                </div>
            @endif
            <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
        </form>
    @endif

    @if ($aba === 'prazos')
        <section class="space-y-2">
            @forelse ($prazos as $prazo)
                @php
                    $venceHoje = $prazo->estaEm(\App\Enums\SituacaoPrazo::Aberto) && $prazo->data_fim->isToday();
                @endphp
                <a href="{{ route('prazos.show', $prazo) }}" class="flex flex-wrap items-center gap-x-6 gap-y-1 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="w-28">
                        <p @class(['font-semibold', 'text-red-700' => $prazo->estaAtrasado() || $venceHoje, 'text-titulo' => ! ($prazo->estaAtrasado() || $venceHoje)])>{{ $prazo->data_fim->format('d/m/Y') }}</p>
                        @if ($prazo->estaAtrasado())
                            <p class="text-base font-medium text-red-700">Atrasado</p>
                        @elseif ($venceHoje)
                            <p class="text-base font-medium text-red-700">Vence hoje</p>
                        @endif
                    </div>
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $prazo->descricao }}</p>
                        <p class="text-base text-texto-secundario">{{ $prazo->processo?->numeroCnjFormatado() ?? 'Processo extrajudicial' }}</p>
                    </div>
                    <p class="w-40 truncate text-base">{{ $prazo->responsavel?->name }}</p>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $prazo->estado?->nome }}</span>
                    @if ($prazo->versao > 1)
                        <span class="text-base text-texto-secundario">versão {{ $prazo->versao }}</span>
                    @endif
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum prazo encontrado.</p>
            @endforelse
        </section>
        <div class="mt-6">{{ $prazos->links() }}</div>
    @elseif ($aba === 'audiencias')
        <section class="space-y-2">
            @forelse ($audiencias as $audiencia)
                <a href="{{ route('audiencias.show', $audiencia) }}" class="flex flex-wrap items-center gap-x-6 gap-y-1 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="w-36">
                        <p class="font-semibold text-titulo">{{ $audiencia->data_hora->format('d/m/Y') }}</p>
                        <p class="text-base text-texto-secundario">{{ $audiencia->data_hora->format('H:i') }} · {{ $audiencia->modalidade->rotulo() }}</p>
                    </div>
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $audiencia->tipo->rotulo() }}</p>
                        <p class="text-base text-texto-secundario">
                            {{ $audiencia->processo ? ($audiencia->processo->numeroCnjFormatado() ?? 'Processo extrajudicial') : 'Caso · '.\Illuminate\Support\Str::limit((string) $audiencia->caso?->descricao, 50) }}
                            {{ $audiencia->local ? ' · '.$audiencia->local : '' }}
                        </p>
                    </div>
                    <p class="w-40 truncate text-base">{{ $audiencia->responsaveis->pluck('name')->implode(', ') }}</p>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $audiencia->situacao->rotulo() }}</span>
                    <x-etiquetas-chips :etiquetas="$audiencia->etiquetas" />
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma audiência encontrada.</p>
            @endforelse
        </section>
        <div class="mt-6">{{ $audiencias->links() }}</div>
    @else
        {{-- Pedidos de remarcação: qualquer um pede; só quem decide aprova ou recusa (D-85a). --}}
        <section class="space-y-3">
            @forelse ($remarcacoes as $solicitacao)
                @php $referencia = $solicitacao->referencia; $ePrazo = $referencia instanceof \App\Models\Prazo; @endphp
                <article class="rounded-card bg-superficie p-6 shadow-suave">
                    <p class="mb-1 font-medium">
                        <a href="{{ $ePrazo ? route('prazos.show', $referencia) : route('audiencias.show', $referencia) }}" class="text-acento-forte hover:underline">
                            {{ $ePrazo ? 'Prazo: '.$referencia->descricao : 'Audiência de '.$referencia->data_hora->format('d/m/Y H:i') }}
                        </a>
                    </p>
                    @include('prazos-audiencias.partes.proposta', ['solicitacao' => $solicitacao, 'ePrazo' => $ePrazo, 'usuarios' => $usuarios])
                    <p class="text-base">Motivo: {{ $solicitacao->motivo }}</p>
                    <p class="mt-1 text-base text-texto-secundario">Pedido por {{ $solicitacao->solicitante?->name }} em {{ $solicitacao->created_at->format('d/m/Y H:i') }}</p>
                    @if ($decide)
                        @include('prazos-audiencias.partes.decidir', ['solicitacao' => $solicitacao])
                    @endif
                </article>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum pedido de remarcação pendente.</p>
            @endforelse
        </section>
    @endif
</x-layouts.app>
