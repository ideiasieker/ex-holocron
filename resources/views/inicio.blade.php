<x-layouts.app titulo="Área de Trabalho">
    {{-- Três colunas: tarefas (metade da largura), andamento processual e agenda e dados. --}}
    <div class="grid gap-6 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)]">
        {{-- Tarefas: filtros por responsável e situação (vazio = todos). Cada tarefa tem 3 colunas: ações, dados e ícones. --}}
        <section data-personalizavel="inicio.tarefas" class="rounded-card bg-superficie p-6 shadow-suave">
            <div class="mb-4 flex items-center">
                <h2 class="flex-1 text-base font-bold uppercase text-texto-secundario">Tarefas</h2>
                <a href="{{ route('tarefas.index') }}" class="text-base text-acento-forte hover:underline"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver todas</a>
            </div>

            {{-- Bloco de filtros. --}}
            <form method="GET" action="{{ route('inicio') }}" class="mb-4 flex flex-wrap items-center gap-2 rounded-card border border-gray-300 bg-superficie p-3 text-base md:flex-nowrap">
                <input type="hidden" name="filtrado" value="1">
                @include('inicio.partes.parametros-ocultos', ['excecoes' => ['filtrado', 'responsavel', 'situacao', 'periodo_modo', 'de', 'ate']])
                <span class="whitespace-nowrap font-medium text-titulo">Filtrar por:</span>

                @include('inicio.partes.filtro', [
                    'rotulo' => 'Responsável',
                    'nome' => 'responsavel',
                    'opcoes' => $responsaveisFiltro,
                    'marcados' => $filtrosTarefas['responsaveis'],
                ])

                @include('inicio.partes.filtro', [
                    'rotulo' => 'Status',
                    'nome' => 'situacao',
                    'opcoes' => $situacoesFiltro,
                    'marcados' => $filtrosTarefas['situacoes'],
                ])
                <details class="relative shrink-0">
                    <summary class="cursor-pointer list-none rounded-pill bg-areia-clara px-3 py-1.5 text-center whitespace-nowrap text-titulo">
                        Data
                    </summary>
                    <div class="absolute left-0 z-10 mt-2 min-w-max space-y-1 whitespace-nowrap rounded-card bg-superficie p-3 shadow-suave ring-1 ring-borda">
                        @foreach ($periodosFiltro as $valor => $texto)
                            <label class="flex items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                                <input type="radio" name="periodo_modo" value="{{ $valor }}" @checked($filtrosTarefas['periodo']['modo'] === $valor) class="accent-acento-forte">
                                {{ $texto }}
                            </label>
                        @endforeach

                        <div class="grid grid-cols-2 gap-2 px-3 pt-2 text-texto-secundario">
                            <label>De
                                <input type="date" name="de" value="{{ $filtrosTarefas['periodo']['de'] }}" class="mt-1 block w-full rounded-pill bg-areia-clara px-3 py-2 text-titulo outline-none">
                            </label>
                            <label>Até
                                <input type="date" name="ate" value="{{ $filtrosTarefas['periodo']['ate'] }}" class="mt-1 block w-full rounded-pill bg-areia-clara px-3 py-2 text-titulo outline-none">
                            </label>
                        </div>
                        <hr class="my-1 border-borda">
                        <button type="submit" data-personalizavel="inicio.botao_aplicar" class="block w-full rounded-pill bg-gray-200 px-4 py-2 text-left font-medium text-titulo hover:bg-gray-300">Aplicar</button>
                    </div>
                </details>
            </form>

            <p class="mb-4 text-base text-texto-secundario">
                Mostrando <span class="text-base font-bold text-titulo">{{ $tarefas->count() }}</span> de <span class="text-base font-bold text-titulo">{{ $totalTarefas }}</span> tarefas.
                Você tem <span class="text-base font-bold text-red-700">{{ $tarefasAtrasadas }}</span> tarefas atrasadas.
            </p>

            <ul class="space-y-1 text-base">
                @forelse ($tarefas as $tarefa)
                    @php
                        $processo = $tarefa->processo;
                        $cliente = $processo?->contatos->firstWhere('pivot.principal', true) ?? $processo?->contatos->first();
                    @endphp
                    <li class="group grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-3 rounded-card px-3 py-3 {{ $tarefa->classeDeFundo() }}">
                        {{-- Coluna 1: dia da semana, data por extenso e prioridade (ícone e texto, 4px menor). --}}
                        <div class="flex w-36 shrink-0 flex-col items-start gap-1 text-left">
                            <span class="text-base font-medium {{ $tarefa->classeDoTitulo() }}">{{ ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'][$tarefa->data?->dayOfWeek ?? 0] }}</span>
                            <span class="text-base font-medium {{ $tarefa->classeDoTitulo() }}">{{ $tarefa->data?->format('d/m/Y') }}</span>
                            <span class="inline-flex items-center gap-1.5 text-base text-texto-secundario" title="Prioridade {{ $tarefa->prioridade->rotulo() }}">
                                <span class="inline-flex size-4 items-center justify-center rounded-full text-base font-bold leading-none {{ $tarefa->prioridade->classesDoIcone() }}" aria-hidden="true">!</span>
                                Prioridade {{ $tarefa->prioridade->rotulo() }}
                            </span>
                        </div>

                        {{-- Coluna 2: título; pasta e processo; responsável e etiquetas. --}}
                        <div class="min-w-0">
                            <div class="flex items-baseline gap-3">
                                <a data-lightbox href="{{ route('tarefas.show', $tarefa) }}" class="min-w-0 flex-1 truncate text-base font-medium {{ $tarefa->classeDoTitulo() }} hover:underline">{{ $tarefa->descricao }}</a>
                            </div>

                            <div class="mt-1 flex flex-wrap items-center gap-x-3 text-base">
                                @if ($processo?->codigo_pasta)
                                    <a data-lightbox href="{{ route('arquivos.index', $cliente ? ['contato' => $cliente->codigo_publico] : ['processo' => $processo->codigo_publico]) }}" class="font-medium text-acento-forte hover:underline">{{ $processo->codigo_pasta }}</a>
                                @endif
                                @if ($processo)
                                    <a href="{{ route('processos.show', $processo) }}" class="min-w-0 truncate text-texto hover:underline">{{ $processo->tipo_acao ?: ($processo->numeroCnjFormatado() ?? 'Processo sem nome') }}</a>
                                @endif
                            </div>

                            {{-- Pedido do usuário: esta linha (responsável e etiquetas) fica 2px menor que o padrão (referência 1rem). --}}
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-[calc(1rem_-_2px)]">
                                <span class="rounded-pill bg-gray-200 px-3 py-0.5 text-titulo">{{ $tarefa->responsaveis->pluck('name')->implode(', ') ?: 'Sem responsável' }}</span>
                                <span><x-etiquetas-chips :etiquetas="$tarefa->etiquetas" /></span>
                            </div>
                        </div>

                        {{-- Coluna 3: check de feito e ícone de concluído. --}}
                        @include('tarefas.partes.acoes', [
                            'tarefa' => $tarefa,
                            'voltar' => request()->getRequestUri(),
                        ])
                    </li>
                @empty
                    <li class="px-3 py-2 text-texto-suave">Nenhuma tarefa com esses filtros.</li>
                @endforelse
            </ul>
        </section>

        {{-- Movimentação processual: só o título por enquanto. --}}
        <section data-personalizavel="inicio.movimentacao" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-movimentacao">
            <div class="mb-4 flex items-center">
                <h2 id="titulo-movimentacao" class="flex-1 text-base font-bold uppercase text-titulo">Movimentação processual</h2>
            </div>

            <div class="max-h-[38rem] overflow-y-auto"><table class="lista-cartoes w-full text-base">
                <thead>
                    <tr class="text-left text-texto-secundario">
                        <th scope="col" class="whitespace-nowrap pb-2 pr-2 font-medium">Data</th>
                        <th scope="col" class="pb-2 font-medium">Processo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300">
                    @forelse ($movimentacoes as $movimentacao)
                        @php
                            $numero = $movimentacao['processo']->numeroCnjFormatado() ?? 'Processo sem número';
                        // Publicação não lida e publicação tratada (ou descartada) têm cores diferentes. Andamentos seguem sem cor.
                        $publicacaoDaLinha = $movimentacao['publicacao'];
                        $tratada = $publicacaoDaLinha !== null && $publicacaoDaLinha->situacao !== \App\Enums\SituacaoPublicacao::NaoTratada;
                        $naoLida = $publicacaoDaLinha !== null && ! $tratada;
                        @endphp
                        <tr @class([
                            'hover:bg-gray-200' => ! $naoLida && ! $tratada,
                            'bg-acento-suave hover:bg-acento-suave/70' => $naoLida,
                            'bg-superficie text-texto-secundario hover:bg-areia-clara' => $tratada,
                        ])>
                            <td class="whitespace-nowrap py-2 pr-2 tabular-nums text-titulo">{{ $movimentacao['data']->format('d/m/Y') }}</td>
                            <td class="py-2">
                                @if ($movimentacao['pode_ver'])
                                    <a href="{{ route('processos.show', $movimentacao['processo']) }}" class="whitespace-nowrap font-medium text-acento-forte hover:underline">{{ $numero }}</a>
                                @else
                                    <span class="whitespace-nowrap text-titulo">{{ $numero }}</span>
                                @endif

                                {{-- Ícone abre a publicação do DJEN em lightbox. Não lida: olho. Tratada: tarefa. Só para linhas que vêm de publicação, e só para quem pode abri-la. --}}
                                @if ($publicacaoDaLinha !== null)
                                    @can('publicacoes.acessar')
                                        <a data-lightbox data-lightbox-titulo="Movimentação processual" href="{{ route('publicacoes.show', $publicacaoDaLinha) }}" class="ml-2 inline-flex align-[-0.15em] {{ $naoLida ? 'text-acento-forte hover:text-titulo' : 'text-texto-secundario hover:text-titulo' }}" aria-label="{{ $naoLida ? 'Ver publicação não lida do DJEN' : 'Ver publicação tratada do DJEN' }}">
                                            <x-icone :nome="$naoLida ? 'ver' : 'tarefa'" pequeno />
                                        </a>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="py-2 text-texto-suave">Nenhuma movimentação registrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>

        {{-- Terceira coluna: gráfico de indicadores e lista de eventos da agenda, no mesmo período e usuário. --}}
        <div class="space-y-6">
            @include('inicio.partes.indicadores', ['indicadores' => $indicadores])
            @include('inicio.partes.agenda', ['agenda' => $agenda])
        </div>
    </div>
</x-layouts.app>
