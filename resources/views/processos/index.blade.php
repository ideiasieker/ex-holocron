@php
    $seletor = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none';
    $colunasOrdenaveis = ['numero' => 'Número CNJ', 'acao' => 'Ação', 'area' => 'Área', 'tribunal' => 'Tribunal', 'tipo' => 'Tipo', 'situacao' => 'Situação', 'etapa' => 'Etapa'];
    $ordemAtual = $filtros['ordem'] ?? null;
    $direcaoAtual = $filtros['direcao'] ?? 'asc';
@endphp

<x-layouts.app titulo="Processos">
    {{-- Barra de busca: seta (filtros avançados), busca, etiquetas e status (ativos ou encerrados). Busca contínua: recarrega 300 ms depois da última tecla, a partir do 2º caractere. --}}
    <form
        method="GET"
        action="{{ route('processos.index') }}"
        class="relative z-30 mb-6 flex flex-wrap items-center gap-3 rounded-card bg-superficie p-4 shadow-suave print:hidden"
        x-data="{ avancado: false, termo: @js($filtros['q'] ?? ''), sugestoes: [], aberto: false, timer: null, buscarSugestoes() { clearTimeout(this.timer); const texto = this.termo.trim(); if (texto.length < 2) { this.sugestoes = []; this.aberto = false; return; } this.timer = setTimeout(async () => { const resposta = await fetch('{{ route('processos.buscar') }}?q=' + encodeURIComponent(texto), { credentials: 'same-origin' }); const dados = await resposta.json(); this.sugestoes = dados.resultados; this.aberto = this.sugestoes.length > 0; }, 250); }, escolher(sugestao) { this.termo = sugestao.nome; this.aberto = false; this.$nextTick(() => this.$root.submit()); } }"
    >
        <button
            type="button"
            @click="avancado = ! avancado"
            :aria-expanded="avancado"
            aria-controls="filtros-avancados"
            aria-label="Filtros avançados"
            title="Filtros avançados"
            class="rounded-pill bg-areia-clara px-3 py-2 text-base text-titulo hover:bg-acento-suave"
        >
            <span aria-hidden="true" :class="avancado && 'inline-block rotate-180'">▼</span>
        </button>

        <div class="relative min-w-64 flex-1" @click.outside="aberto = false">
            <label for="q" class="sr-only">Buscar</label>
            {{-- Digitar mostra sugestões abaixo; escolher uma aplica o filtro; Enter exibe os resultados. --}}
            <input
                id="q"
                name="q"
                x-model="termo"
                placeholder="Número CNJ, parte ou tipo de ação"
                autocomplete="off"
                @if (filled($filtros['q'] ?? null)) autofocus onfocus="this.setSelectionRange(this.value.length, this.value.length)" @endif
                @input="buscarSugestoes()"
                @keydown.escape="aberto = false"
                class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"
            >
            <ul x-show="aberto" x-cloak class="absolute left-0 right-0 z-30 mt-1 max-h-72 overflow-y-auto rounded-card bg-superficie p-1 shadow-suave ring-1 ring-borda">
                <template x-for="sugestao in sugestoes" :key="sugestao.id">
                    <li>
                        <button type="button" @click="escolher(sugestao)" class="block w-full rounded-pill px-3 py-2 text-left text-base hover:bg-areia-clara">
                            <span class="block font-medium text-titulo" x-text="sugestao.nome"></span>
                            <span class="block text-texto-secundario" x-text="sugestao.detalhe"></span>
                        </button>
                    </li>
                </template>
            </ul>
        </div>

        <x-filtro-etiqueta :etiquetas="$etiquetas" :atuais="$filtros['etiquetas'] ?? []" icone />

        <div>
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" onchange="this.form.submit()" class="{{ $seletor }}">
                <option value="" @selected(($filtros['status'] ?? '') === '')>Todos</option>
                <option value="ativos" @selected(($filtros['status'] ?? '') === 'ativos')>Ativos</option>
                <option value="encerrados" @selected(($filtros['status'] ?? '') === 'encerrados')>Encerrados</option>
            </select>
        </div>


        {{-- Filtros avançados. A primeira linha tem dois blocos: movimentação e período (à esquerda) e busca (à direita). --}}
        <div id="filtros-avancados" x-show="avancado" x-cloak x-data="{ periodo: @js($filtros['mov_periodo'] ?? '') }" class="basis-full grid gap-4 rounded-card bg-areia-clara p-4 lg:grid-cols-2">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="natureza" class="mb-1 block text-base font-medium">Caso ou processo</label>
                    <select id="natureza" name="natureza" class="rounded-pill bg-superficie ring-1 ring-borda px-3 py-2 text-base outline-none w-full">
                        <option value="">Todos</option>
                        <option value="caso" @selected(($filtros['natureza'] ?? '') === 'caso')>Caso</option>
                        <option value="processo" @selected(($filtros['natureza'] ?? '') === 'processo')>Processo</option>
                    </select>
                </div>
                <div>
                    <label for="mov_tipo" class="mb-1 block text-base font-medium">Movimentação</label>
                    <select id="mov_tipo" name="mov_tipo" class="rounded-pill bg-superficie ring-1 ring-borda px-3 py-2 text-base outline-none w-full">
                        <option value="">Todas</option>
                        <option value="ultima_movimentacao" @selected(($filtros['mov_tipo'] ?? '') === 'ultima_movimentacao')>Última movimentação</option>
                        <option value="sem_movimentacao" @selected(($filtros['mov_tipo'] ?? '') === 'sem_movimentacao')>Sem movimentação</option>
                        <option value="cadastrados" @selected(($filtros['mov_tipo'] ?? '') === 'cadastrados')>Cadastrados</option>
                        <option value="distribuidos" @selected(($filtros['mov_tipo'] ?? '') === 'distribuidos')>Distribuídos</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:col-span-2">
                    <div>
                        <label for="mov_de" class="mb-1 block text-base font-medium">De</label>
                        <input id="mov_de" type="date" name="mov_de" value="{{ $filtros['mov_de'] ?? '' }}" class="rounded-pill bg-superficie ring-1 ring-borda px-3 py-2 text-base outline-none w-full">
                    </div>
                    <div>
                        <label for="mov_ate" class="mb-1 block text-base font-medium">Até</label>
                        <input id="mov_ate" type="date" name="mov_ate" value="{{ $filtros['mov_ate'] ?? '' }}" class="rounded-pill bg-superficie ring-1 ring-borda px-3 py-2 text-base outline-none w-full">
                    </div>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2" x-data="{ por: @js($filtros['buscar_por'] ?? '') }">
                <div>
                    <label for="buscar_por" class="mb-1 block text-base font-medium">Buscar por</label>
                    <select id="buscar_por" name="buscar_por" x-model="por" class="rounded-pill bg-superficie ring-1 ring-borda px-3 py-2 text-base outline-none w-full">
                        <option value="">Selecione</option>
                        <option value="responsavel" @selected(($filtros['buscar_por'] ?? '') === 'responsavel')>Responsável</option>
                        <option value="cliente" @selected(($filtros['buscar_por'] ?? '') === 'cliente')>Cliente</option>
                        <option value="equipe" @selected(($filtros['buscar_por'] ?? '') === 'equipe')>Equipe</option>
                    </select>
                </div>
                <div>
                    <label for="buscar_termo" class="mb-1 block text-base font-medium" x-text="({ responsavel: 'Digite o nome do Responsável', cliente: 'Escolha o cliente', equipe: 'Escolha a equipe' })[por] ?? 'Busca'">Busca</label>
                    <input id="buscar_termo" name="buscar_termo" maxlength="100" value="{{ $filtros['buscar_termo'] ?? '' }}" class="block w-full rounded-pill bg-superficie px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 lg:col-span-2">
                <div>
                    <label for="grau" class="mb-1 block text-base font-medium">Grau do processo</label>
                    <select id="grau" name="grau" class="rounded-pill bg-superficie ring-1 ring-borda px-3 py-2 text-base outline-none">
                        <option value="">Todos</option>
                        <option value="1grau" @selected(($filtros['grau'] ?? '') === '1grau')>1º Grau</option>
                        <option value="2grau" @selected(($filtros['grau'] ?? '') === '2grau')>2º Grau</option>
                        <option value="superior" @selected(($filtros['grau'] ?? '') === 'superior')>Superior</option>
                        <option value="supremo" @selected(($filtros['grau'] ?? '') === 'supremo')>Supremo</option>
                    </select>
                </div>


            </div>
            <div class="lg:col-span-2 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Aplicar</button>
            </div>
        </div>

        @if ($ordemAtual)
            <input type="hidden" name="ordem" value="{{ $ordemAtual }}">
            <input type="hidden" name="direcao" value="{{ $direcaoAtual }}">
        @endif

        <noscript><button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
    </form>

    {{-- Linha abaixo dos filtros: exportação e novo processo. --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">
            @if ($processos->total() > 0)
                Exibindo {{ $processos->firstItem() }}–{{ $processos->lastItem() }} de {{ $processos->total() }} {{ $processos->total() === 1 ? 'processo' : 'processos' }}
            @else
                0 processos
            @endif
        </p>
        <div class="flex flex-wrap items-center gap-3">
        {{-- Estrela: liga e desliga o filtro de processos importantes. --}}
        <a href="{{ request()->fullUrlWithQuery(['importantes' => ($filtros['importantes'] ?? false) ? null : 1, 'page' => null]) }}"
            title="Só processos importantes" aria-label="Só processos importantes"
            aria-pressed="{{ ($filtros['importantes'] ?? false) ? 'true' : 'false' }}"
            @class(['rounded-pill px-2 py-1 text-lg leading-none hover:bg-areia-clara', 'text-yellow-400' => ($filtros['importantes'] ?? false), 'text-texto-suave' => ! ($filtros['importantes'] ?? false)])>★</a>
        {{-- Processos sem área (cadastro incompleto). --}}
        <a href="{{ request()->fullUrlWithQuery(['incompletos' => ($filtros['incompletos'] ?? false) ? null : 1, 'page' => null]) }}" aria-pressed="{{ ($filtros['incompletos'] ?? false) ? 'true' : 'false' }}" class="rounded-pill px-3 py-1 text-base hover:bg-areia-clara {{ ($filtros['incompletos'] ?? false) ? 'font-semibold text-titulo' : 'text-texto-secundario' }}">Incompletos</a>
        <x-exportar :imprimir="true" />
        @can('processos.criar')
            <a href="{{ route('processos.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Novo processo</a>
        @endcan
        </div>
    </div>

    <div data-atualizavel class="overflow-x-auto rounded-card bg-superficie shadow-suave print:shadow-none">
        <table class="lista-cartoes w-full min-w-[60rem] text-left text-base">
            <thead class="text-base font-bold uppercase tracking-wide text-texto-secundario">
                <tr class="border-b border-borda">
                    <th scope="col" class="w-10 px-3 py-3"><span class="sr-only">Selecionar</span></th>
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'estrela', 'rotulo' => '', 'acessivel' => 'Favorito'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'consulta', 'rotulo' => '', 'acessivel' => 'Vínculo com o DataJud'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'etiquetas', 'rotulo' => '', 'acessivel' => 'Etiquetas'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'titulo', 'rotulo' => 'Processo'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'cliente', 'rotulo' => 'Cliente/Pasta'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'foro', 'rotulo' => 'Ação/Foro'])
                    @include('processos.partes.cabecalho-ordenavel', ['chave' => 'movimentacao', 'rotulo' => 'Últ. mov.'])
                    <th scope="col" class="w-12 px-3 py-3"><span class="sr-only">Editar</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-borda">
                @forelse ($processos as $processo)
                    @php
                        $cliente = $processo->contatos->firstWhere('pivot.principal', true) ?? $processo->contatos->first();
                        $numero = $processo->numeroCnjFormatado();
                        $ultimaMovimentacao = $processo->andamentos()->latest('data')->first();
                    @endphp
                    <tr class="hover:bg-areia-clara">
                        <td class="px-3 py-3">
                            <input type="checkbox" name="selecionados[]" value="{{ $processo->id }}" aria-label="Selecionar {{ $numero ?? 'processo extrajudicial' }}" class="accent-acento-forte">
                        </td>
                        <td class="px-3 py-3">
                            <form method="POST" action="{{ route('processos.importante', $processo) }}">
                                @csrf
                                <button type="submit"
                                    title="{{ $processo->importante ? 'Favorito (clique para desmarcar)' : 'Marcar como favorito' }}"
                                    aria-pressed="{{ $processo->importante ? 'true' : 'false' }}"
                                    @class(['text-lg leading-none', 'text-yellow-400' => $processo->importante, 'text-texto-suave hover:text-yellow-400' => ! $processo->importante])>★</button>
                            </form>
                        </td>
                        {{-- Vínculo com o DataJud (Wi-Fi): verde quando vinculado, sem cor quando não. Só processos judiciais com CNJ. --}}
                        <td class="px-3 py-3">
                            @if ($processo->monitoramento)
                                {{-- Troca sem recarregar a página: o envio é feito em segundo plano e o ícone muda na hora. --}}
                                <form method="POST" action="{{ route('processos.monitoramento', $processo) }}"
                                    x-data="{ ativo: @js((bool) $processo->monitoramento->ativo), enviando: false }"
                                    @submit.prevent="
                                        enviando = true;
                                        const dados = new FormData($el);
                                        dados.set('vinculado', ativo ? '0' : '1');
                                        fetch($el.action, { method: 'POST', body: dados, credentials: 'same-origin' })
                                            .then((resposta) => { if (resposta.ok) { ativo = ! ativo; } })
                                            .finally(() => { enviando = false; });
                                    ">
                                    @csrf
                                    <input type="hidden" name="vinculado" value="{{ $processo->monitoramento->ativo ? '0' : '1' }}">
                                    <button type="submit" :disabled="enviando"
                                        :title="ativo ? 'Vinculado ao DataJud (clique para desvincular)' : 'Não vinculado ao DataJud (clique para vincular)'"
                                        :aria-label="ativo ? 'Vinculado ao DataJud (clique para desvincular)' : 'Não vinculado ao DataJud (clique para vincular)'"
                                        class="rounded-pill p-1 hover:bg-areia-clara"
                                        :class="ativo ? 'text-green-700' : 'text-texto'">
                                        <x-icone nome="wifi" pequeno class="text-current" />
                                    </button>
                                </form>
                            @endif
                        </td>
                        {{-- Etiquetas (só o ícone): logo depois do Wi-Fi. --}}
                        <td class="px-3 py-3">
                            @can('processos.editar')
                                <form method="POST" action="{{ route('processos.etiquetas', $processo) }}">
                                    @csrf
                                    <x-etiquetas em="processo" :selecionadas="$processo->etiquetas->pluck('id')->all()" :salvar-ao-alterar="true" apenas-icone />
                                </form>
                            @endcan
                        </td>
                        {{-- Processo: título (+4px, 600), situação e número copiável, e as etiquetas (-4px, negrito). --}}
                        <td class="px-3 py-3">
                            <a href="{{ route('processos.show', $processo) }}" class="block text-[calc(1rem_+_4px)] font-bold text-titulo hover:underline">{{ $cliente?->nome ?? 'Sem cliente' }} — {{\App\Support\NomeProprio::normalizar($processo->tipo_acao ?: 'Ação sem nome', \App\Enums\TipoPessoa::Fisica) }}</a>
                            <div x-data="{ copiado: false }" class="mt-0.5 flex flex-wrap items-center gap-2 text-base">
                                <span>{{ $processo->situacao === \App\Enums\SituacaoProcesso::Ativo ? 'Processo ativo' : 'Processo encerrado' }}</span>
                                <span class="text-texto-suave" aria-hidden="true">|</span>
                                <button type="button" title="Copiar número" class="whitespace-nowrap text-titulo underline hover:no-underline"
                                    @click="navigator.clipboard.writeText(@js($numero ?? '')); copiado = true; setTimeout(() => copiado = false, 1500)">{{ $numero ?? 'Extrajudicial' }}</button>
                                    @unless ($processo->area_id)
                                        <span class="ml-2 rounded-pill bg-areia-clara px-2 py-0.5 text-sm text-texto-secundario">Incompleto</span>
                                    @endunless
                                <span x-show="copiado" x-cloak class="text-base text-titulo">copiado</span>
                            </div>
                            @if ($processo->etiquetas->isNotEmpty())
                                <div class="mt-0.5">
                                    <x-etiquetas-chips :etiquetas="$processo->etiquetas" />
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            @if ($cliente)
                                <a data-lightbox href="{{ route('contatos.show', $cliente) }}" class="text-titulo hover:underline">{{ $cliente->nome }}</a>
                            @else
                                <span class="text-texto-suave">Sem cliente</span>
                            @endif
                            @if ($processo->codigo_pasta)
                                <div>
                                    <a data-lightbox href="{{ route('arquivos.index', $cliente ? ['contato' => $cliente->codigo_publico] : ['processo' => $processo->codigo_publico]) }}" class="text-base text-titulo hover:underline">Pasta {{ $processo->codigo_pasta }}</a>
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-3">
                            <div>{{ $processo->orgao_julgador ?: '—' }}</div>
                            <div class="text-base text-texto-secundario">{{ $processo->tribunal ?: '' }}</div>
                            <div class="mt-1 flex flex-wrap gap-2">
                                @if ($processo->vinculoDeOrigem)
                                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $processo->vinculoDeOrigem->tipo->rotulo() }}</span>
                                @endif
                                {{-- Vinculados visíveis para quem está vendo (D-66): quantos recursos, desdobramentos e apensos o processo tem. --}}
                                @php($vinculadosVisiveis = $processo->vinculados->filter(fn ($vinculo) => $vinculo->processo && $vinculo->processo->visivelPara(auth()->user())))
                                @foreach (\App\Enums\TipoVinculoProcesso::cases() as $tipoVinculo)
                                    @php($quantos = $vinculadosVisiveis->where('tipo', $tipoVinculo)->count())
                                    @if ($quantos > 0)
                                        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base">{{ $tipoVinculo === \App\Enums\TipoVinculoProcesso::Apenso ? 'Apensos' : $tipoVinculo->rotulo().'s' }}: {{ $quantos }}</span>
                                    @endif
                                @endforeach
                                @if ($processo->segredo_justica)
                                    <span class="rounded-pill bg-areia px-3 py-1 text-base">Segredo de justiça</span>
                                @elseif ($processo->acessoRestrito())
                                    <span class="rounded-pill bg-areia px-3 py-1 text-base">{{ $processo->nivel_acesso->rotulo() }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-3 py-3 text-center">
                            {{-- Só a data da última movimentação; sem movimentação, um hífen. --}}
                            @if ($ultimaMovimentacao)
                                <span class="whitespace-nowrap tabular-nums">{{ $ultimaMovimentacao->data->format('d/m/Y') }}</span>
                            @else
                                <span class="text-texto-suave">-</span>
                            @endif
                        </td>
                        {{-- Última coluna: etiquetas (só o ícone; inclui e remove ali) e o lápis, que abre a edição em página. --}}
                        <td class="px-3 py-3">
                            <div class="flex items-center justify-end gap-2">
                                @can('processos.editar')
                                    <a href="{{ route('processos.edit', $processo) }}" title="Editar processo" aria-label="Editar processo {{ $numero ?? 'extrajudicial' }}" class="shrink-0 rounded-pill p-1 text-texto-secundario hover:bg-acento-suave hover:text-titulo"><x-icone nome="editar" pequeno /></a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-3 py-6 text-center text-texto-secundario">Nenhum processo encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex justify-center print:hidden">{{ $processos->links() }}</div>

</x-layouts.app>
