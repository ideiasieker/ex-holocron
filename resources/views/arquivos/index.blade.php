<x-layouts.app titulo="Arquivos">
<style>
    /* Gerenciador de Arquivos: paleta azul vale só para este módulo (decisão de 07/11/2026). */
    .gerenciador-arquivos { --acento-arq: #0f6cbd; --acento-arq-hover: #115ea3; --selecao-arq: #e5f1fb; }
    .gerenciador-arquivos .bg-acento { background-color: var(--acento-arq) !important; color: #ffffff !important; }
    .gerenciador-arquivos .bg-acento:hover { background-color: var(--acento-arq-hover) !important; }
    .gerenciador-arquivos .text-titulo:hover { color: var(--acento-arq); }
    .gerenciador-arquivos .bg-acento-suave, .gerenciador-arquivos .hover\:bg-acento-suave:hover { background-color: var(--selecao-arq) !important; }
    .gerenciador-arquivos :focus-visible { outline: 2px solid var(--acento-arq); outline-offset: 2px; }
    /* Aparência do protótipo Explorer SharePoint (07/11/2026): cinza claro, linhas finas e seleção azul. */
    .gerenciador-arquivos { --fluent-bg: #faf9f8; --fluent-line: #edebe9; --fluent-hover: #f3f2f1; --fluent-muted: #605e5c; --fluent-selecao: #eff6fc; background: var(--fluent-bg); border-radius: 6px; }
    .gerenciador-arquivos table thead th { font-size: 11.5px; letter-spacing: .05em; text-transform: uppercase; color: var(--fluent-muted); font-weight: 600; }
    .gerenciador-arquivos table tbody tr { border-top: 1px solid var(--fluent-line); }
    .gerenciador-arquivos table tbody tr:hover { background-color: var(--fluent-hover); }
    .gerenciador-arquivos table tbody tr:has(input[type="checkbox"]:checked) { background-color: var(--fluent-selecao); }
    .gerenciador-arquivos .rounded-card { border-radius: 6px; }
    .gerenciador-arquivos nav[aria-label="Pastas"] { border-radius: 6px; }
    .gerenciador-arquivos nav[aria-label="Pastas"]::before { content: 'Bibliotecas'; display: block; font-size: 11.5px; letter-spacing: .05em; text-transform: uppercase; color: var(--fluent-muted); font-weight: 600; margin: 4px 8px 8px; }
    .gerenciador-arquivos .shadow-suave { box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
    .gerenciador-arquivos nav[aria-label="Pastas"] li.bg-acento-suave { background-color: var(--fluent-selecao) !important; box-shadow: inset 3px 0 0 var(--acento-arq); }
</style>
<div class="gerenciador-arquivos">
@php
    $podeCompartilhar = auth()->user()->can('documentos.editar') || $veRaiz;
    $nomeDaEntidade = match (true) {
        $entidade instanceof \App\Models\Processo => 'Processo '.($entidade->numeroCnjFormatado() ?? 'extrajudicial').($entidade->codigo_pasta ? ' · '.$entidade->codigo_pasta : ''),
        $entidade instanceof \App\Models\Contato => $entidade->nome.($entidade->codigo_pasta ? ' · '.$entidade->codigo_pasta : ''),
        default => null,
    };
    // Na raiz de quem não vê tudo só se lista: nada é enviado nem criado ali (D60).
    $podeEnviar = ! $somenteLeitura && ! $raizVirtual && auth()->user()->can('documentos.criar');
    $podeEditar = ! $somenteLeitura && auth()->user()->can('documentos.editar');
    $tamanho = function (?int $bytes): string {
        if ($bytes === null) {
            return '';
        }

        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.').' MB' : max(1, (int) round($bytes / 1024)).' KB';
    };
    // Data na lista: criado ou atualizado. Quem alterou fica só nas versões.
    $quando = function (array $item): string {
        $atualizado = isset($item['lastModifiedDateTime']) ? \Illuminate\Support\Carbon::parse($item['lastModifiedDateTime'])->timezone('America/Sao_Paulo') : null;
        $criado = isset($item['createdDateTime']) ? \Illuminate\Support\Carbon::parse($item['createdDateTime'])->timezone('America/Sao_Paulo') : null;

        if ($atualizado === null) {
            return $criado ? 'Criado em '.$criado->format('d/m/Y H:i') : '';
        }

        return ($criado && $criado->diffInMinutes($atualizado) < 1 ? 'Criado em ' : 'Atualizado em ').$atualizado->format('d/m/Y H:i');
    };
    $office = fn (array $item): ?string => match (mb_strtolower(pathinfo((string) $item['name'], PATHINFO_EXTENSION))) {
        'doc', 'docx', 'docm', 'dot', 'dotx', 'rtf' => 'ms-word',
        'xls', 'xlsx', 'xlsm', 'xlsb' => 'ms-excel',
        'ppt', 'pptx', 'pptm' => 'ms-powerpoint',
        default => null,
    };
    $configuracao = $atual ? [
        'urlSessao' => route('arquivos.sessao'),
        'urlConcluido' => route('arquivos.concluido'),
        'urlPastas' => route('arquivos.pastas', $contexto),
        'urlNovaPastaJson' => route('arquivos.nova-pasta-json', $contexto),
        'urlIndex' => route('arquivos.index', $contexto),
        'token' => csrf_token(),
        'pasta' => $atual['id'],
        'contexto' => $contexto,
        'podeEnviar' => ! $somenteLeitura && $podeEditar,
        'caminho' => array_map(fn (array $p): array => ['id' => $p['id'], 'nome' => $p['name']], $caminho),
    ] : [];
@endphp

    @if (! empty($erroPasta ?? null))
        <p class="mb-6 rounded-card bg-superficie p-4 text-base text-red-700 ring-1 ring-red-200" role="alert">{{ $erroPasta }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if (! $pronto)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">
            O OneDrive ainda não está conectado. O administrador conecta em Configurações › Integrações › OneDrive.
        </p>
    @else
        {{-- Escolher cliente ou processo. Quem vê a raiz navega direto nela; o atalho fica recolhido. --}}
        <details class="mb-6 rounded-card bg-superficie p-4 shadow-suave" @if ($entidade && ! $base) open @endif>
            <summary class="cursor-pointer text-base font-medium text-titulo">Ir para a pasta de um cliente ou processo</summary>
            @if ($entidade)
                <a href="{{ route('arquivos.index') }}" class="mt-2 inline-block text-base text-titulo hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à pasta raiz</a>
            @endif
            <form method="GET" action="{{ route('arquivos.index') }}" class="mt-4 grid gap-4 lg:grid-cols-2">
                <div>
                    <x-seletor-contato nome="contato_id" rotulo="Cliente" :contato="$entidade instanceof \App\Models\Contato ? $entidade : null" />
                    <button type="submit" class="-mt-2 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="pasta" pequeno class="inline align-[-0.15em]" /> Abrir a pasta do cliente</button>
                </div>
                <div>
                    <x-seletor-contato nome="processo_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                    <button type="submit" class="-mt-2 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Abrir a pasta do processo</button>
                </div>
            </form>
        </details>

        @if ($somenteLeitura)
            <p class="mb-4 rounded-pill bg-amber-100 px-4 py-2 text-base text-amber-900">Este ambiente só lê o OneDrive: enviar, mover e criar pastas é feito em produção.</p>
        @endif

        @if ($entidade && ! $base)
            {{-- Ainda sem pasta --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-2 font-semibold text-titulo">{{ $nomeDaEntidade }}</h2>
                @if ($pastasDaEntidade->isNotEmpty())
                    {{-- Já existe cadastro de pasta, mas ela não foi encontrada no OneDrive. Não criar outra. --}}
                    <p class="mb-4 text-base text-texto-secundario">A pasta cadastrada para este cliente não foi encontrada no OneDrive. Para não criar uma duplicada, o administrador deve associar a pasta correta.</p>
                @else
                    <p class="mb-4 text-base text-texto-secundario">Ainda não tem pasta no OneDrive.</p>
                @endif
                @if ($podeEnviar && $pastasDaEntidade->isEmpty())
                    <form method="POST" action="{{ route('arquivos.pasta', $contexto) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        @if ($tipo === 'contato')
                            <div>
                                <label for="area_id" class="mb-1 block text-base font-medium">Área da pasta</label>
                                <select id="area_id" name="area_id" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id }}">{{ $area->nome }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Criar a pasta</button>
                    </form>
                @endif
                @if ($veRaiz)
                    <p class="mt-4 text-base">Já tem pasta no OneDrive (cliente antigo)?
                        <a href="{{ route('arquivos.index', [...$contexto, 'associar' => 1]) }}" class="font-medium text-titulo hover:underline">Associar uma pasta que já existe</a>
                    </p>
                @endif
            </section>
        @elseif (! $base)
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Escolha um cliente ou processo para abrir a pasta.</p>
        @elseif ($erro && ! $atual)
            <p class="rounded-card bg-superficie p-6 text-base text-red-700 shadow-suave">{{ $erro }}</p>
        @else
            @if ($associando)
                {{-- Modo de associar: navegue até a pasta e associe. --}}
                <section class="mb-4 flex flex-wrap items-center gap-3 rounded-card bg-superficie shadow-suave p-4">
                    <p class="flex-1 text-base">Associar a <strong>{{ $nomeDaEntidade }}</strong>: entre na pasta e escolha. Pasta aberta: <strong>{{ $atual['name'] }}</strong>.</p>
                    @if ($atual['id'] !== $base)
                        @foreach (['1' => 'Associar como atual', '0' => 'Associar como anterior'] as $comoAtual => $rotulo)
                            <form method="POST" action="{{ route('arquivos.associar', array_diff_key($contexto, ['associar' => 1])) }}">
                                @csrf
                                <input type="hidden" name="item" value="{{ $atual['id'] }}">
                                <input type="hidden" name="atual" value="{{ $comoAtual }}">
                                <button type="submit" class="rounded-pill {{ $comoAtual ? 'bg-ativo font-semibold text-white hover:bg-acento-texto' : 'bg-areia-clara  hover:bg-areia-clara' }} px-4 py-2 text-base">{{ $rotulo }}</button>
                            </form>
                        @endforeach
                    @endif
                    <a href="{{ route('arquivos.index', array_diff_key($contexto, ['associar' => 1])) }}" class="text-base text-titulo hover:underline"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
                </section>
            @elseif ($entidade && ($pastasDaEntidade->count() > 1 || $veRaiz))
                {{-- Pastas do cliente ou processo: a atual e as anteriores (R019, D185, DFF049 → N137). --}}
                <section class="mb-4 flex flex-wrap items-center gap-2 rounded-card bg-superficie p-3 shadow-suave">
                    <span class="text-base text-texto-secundario">Pastas:</span>
                    @foreach ($pastasDaEntidade as $associada)
                        <span class="inline-flex items-center gap-1 rounded-pill {{ in_array($associada->item_id, array_column($caminho, 'id'), true) ? 'bg-acento-suave' : 'bg-areia-clara' }} px-3 py-1 text-base">
                            <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $associada->item_id]) }}" class="hover:underline">📁 {{ $associada->nome }}</a>
                            @if ($associada->tipo === \App\Models\PastaOneDrive::PRINCIPAL)
                                <span class="text-base font-semibold text-titulo">atual</span>
                            @elseif ($veRaiz)
                                <form method="POST" action="{{ route('arquivos.associadas.atual', [...$contexto, 'pasta' => $associada->id]) }}">@csrf<button type="submit" class="text-base text-titulo hover:underline">tornar atual</button></form>
                            @endif
                            @if ($veRaiz)
                                <form method="POST" action="{{ route('arquivos.associadas.desassociar', [...$contexto, 'pasta' => $associada->id]) }}" onsubmit="return confirm(@js('Desassociar '.$associada->nome.'? A pasta continua no OneDrive.'))">@csrf @method('DELETE')<button type="submit" class="text-base text-texto-secundario hover:text-red-700" aria-label="Desassociar {{ $associada->nome }}">✕</button></form>
                            @endif
                        </span>
                    @endforeach
                    @if ($veRaiz)
                        <a href="{{ route('arquivos.index', [...$contexto, 'associar' => 1]) }}" class="ml-auto text-base text-titulo hover:underline">+ Associar pasta</a>
                    @endif
                </section>
            @endif

            {{-- Painel de pastas recolhível: a escolha fica salva no navegador. --}}
            <div x-data="{ painelAberto: localStorage.getItem('holocron.arquivos.painel') !== 'fechado' }"
                 x-effect="localStorage.setItem('holocron.arquivos.painel', painelAberto ? 'aberto' : 'fechado')">
            <div x-data="envioOneDrive(@js($configuracao))" @dragenter.prevent="if (temArquivos($event)) arrastandoArquivos = true" @dragover.prevent @dragleave="if (! $el.contains($event.relatedTarget)) arrastandoArquivos = false" @drop="arrastandoArquivos = false" :class="painelAberto ? 'lg:grid-cols-[18rem_1fr]' : 'lg:grid-cols-[1fr]'" class="grid gap-4">

                {{-- Formulário usado ao soltar um item sobre uma pasta. --}}
                <form method="POST" action="{{ route('arquivos.mover', $contexto) }}" x-ref="formMover" class="hidden">
                    @csrf
                    <input type="hidden" name="item">
                    <input type="hidden" name="destino">
                    <input type="hidden" name="pasta" value="{{ $atual['id'] }}">
                </form>

                {{-- Árvore de pastas --}}
                <nav x-show="painelAberto" x-cloak class="max-h-[75vh] overflow-auto rounded-card bg-superficie p-3 shadow-suave" aria-label="Pastas">
                    <ul class="space-y-0.5 text-base">
                        <template x-for="no in nos" :key="no.id">
                            <li class="flex items-center gap-1 rounded-pill pr-2"
                                :style="`padding-left: ${no.nivel * 0.9}rem`"
                                :class="{ 'bg-acento-suave': no.id === @js($atual['id']) || alvo === no.id }"
                                @dragover="sobre($event, no.id)" @dragleave="alvo = null" @drop="soltar($event, no.id, no.nome)">
                                <button type="button" class="w-5 shrink-0 text-base text-texto-secundario" @click="alternar(no)" :aria-label="no.aberto ? 'Fechar pasta' : 'Abrir pasta'" :class="{ 'invisible': ! no.temFilhas }">
                                    <span x-text="no.carregando ? '…' : (no.aberto ? '▾' : '▸')"></span>
                                </button>
                                <a :href="urlDaPasta(no.id)" class="flex-1 truncate py-1 hover:underline" :title="no.nome">📁 <span x-text="no.nome"></span></a>
                            </li>
                        </template>
                    </ul>

                    {{-- Espaço usado da conta: dentro do painel de pastas, para não virar uma coluna extra da tela. --}}
                    @if ($armazenamento)
                        <div class="mt-3 border-t border-borda pt-3 text-sm text-texto-secundario">
                            <div class="h-1.5 w-full overflow-hidden rounded-pill bg-areia-clara" role="progressbar" aria-label="Espaço usado" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $armazenamento['percentual'] }}">
                                <div class="h-full bg-acento" style="width: {{ $armazenamento['percentual'] }}%"></div>
                            </div>
                            <p class="mt-2">{{ $armazenamento['usado_texto'] }} de {{ $armazenamento['total_texto'] }} usados</p>
                        </div>
                    @endif
                </nav>

                {{-- Conteúdo da pasta --}}
                <section class="rounded-card bg-superficie p-6 shadow-suave"
                         :class="{ 'ring-2': alvo === 'aqui' }"
                         @dragover="sobre($event, 'aqui')" @dragleave.self="alvo = null" @drop="soltar($event, @js($atual['id']), @js($atual['name']))">
                    {{-- Barra de ferramentas (padrão do protótipo): painel, caminho e ações da pasta. --}}
                    <div class="mb-4 flex flex-wrap items-center gap-3">
                        <button type="button" @click="painelAberto = ! painelAberto" :aria-expanded="painelAberto ? 'true' : 'false'"
                            :title="painelAberto ? 'Ocultar painel de pastas' : 'Mostrar painel de pastas'"
                            class="rounded-pill border border-borda px-3 py-1.5 text-base hover:bg-areia-clara">
                            <span x-text="painelAberto ? 'Ocultar pastas' : 'Mostrar pastas'"></span>
                        </button>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-1 text-base text-texto-secundario">
                                @foreach ($caminho as $parte)
                                    @if (! $loop->first)<span aria-hidden="true">›</span>@endif
                                    @if ($loop->last)
                                        <span class="font-semibold text-texto">{{ $parte['name'] }}</span>
                                    @else
                                        <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $parte['id']]) }}" class="rounded-pill px-1 hover:underline"
                                           :class="{ 'bg-acento-suave': alvo === @js($parte['id']) }"
                                           @dragover.stop="sobre($event, @js($parte['id']))" @dragleave="alvo = null" @drop="soltar($event, @js($parte['id']), @js($parte['name']))">{{ $parte['name'] }}</a>
                                    @endif
                                @endforeach
                            </p>
                            @if ($nomeDaEntidade)
                                <p class="text-sm text-texto-secundario">{{ $nomeDaEntidade }}</p>
                            @endif
                        </div>
                        @if ($podeCompartilhar && ! $raizVirtual && ! $erro)
                            <a href="{{ route('arquivos.compartilhar', [...$contexto, 'item' => $atual['id'], 'pasta' => $atual['id']]) }}" class="rounded-pill border border-borda px-4 py-1.5 text-base hover:bg-areia-clara">Compartilhar</a>
                        @endif
                        @if ($podeEnviar && ! $erro)
                            <details class="relative">
                                <summary class="cursor-pointer list-none rounded-pill border border-borda px-4 py-1.5 text-base hover:bg-areia-clara">Nova pasta</summary>
                                <form method="POST" action="{{ route('arquivos.nova-pasta', $contexto) }}" class="absolute right-0 z-10 mt-2 flex w-80 gap-2 rounded-card bg-superficie p-3 shadow-suave">
                                    @csrf
                                    <input type="hidden" name="pasta" value="{{ $atual['id'] }}">
                                    <input name="nome" required maxlength="200" placeholder="Nome da pasta" aria-label="Nome da pasta" class="flex-1 rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                                    <button type="submit" class="rounded-pill bg-acento px-3 py-2 text-base font-semibold text-titulo">Criar</button>
                                </form>
                            </details>
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-pill bg-acento px-4 py-1.5 text-base font-semibold text-white hover:bg-acento-texto">
                                <input type="file" multiple class="sr-only" @change="enviar($event)" :disabled="enviando">
                                Enviar arquivos
                            </label>
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-pill border border-borda px-4 py-1.5 text-base hover:bg-areia-clara">
                                <input type="file" webkitdirectory multiple class="sr-only" @change="receberPasta($event)" :disabled="enviando">
                                Enviar pasta
                            </label>
                        @endif
                    </div>
                    @if ($erro)
                        <p class="mb-4 text-base text-red-700">{{ $erro }}</p>
                    @endif

                    <p x-show="enviando" x-cloak class="mb-2 text-base">Enviando… <span x-text="progresso"></span>%</p>
                    <p x-show="mensagem" x-cloak x-text="mensagem" class="mb-2 text-base text-red-700"></p>
                    <p x-show="conexaoPerdida" x-cloak role="status" class="mb-2 rounded-card bg-areia-clara px-4 py-2 text-base text-texto">Conexão perdida. Os envios com erro podem ser tentados de novo quando a conexão voltar.</p>

                    {{-- Lista no estilo do OneDrive: nome com ícone por tipo, modificado, tamanho e um menu de ações por item. --}}
                    <div x-data="{ selecionados: [], detalheId: null, termoBusca: '', filtroTipo: '', semResultado: false, modo: 'lista', rotulos: {}, async carregarRotulos(ids, url) { for (let i = 0; i < ids.length; i += 20) { const lote = ids.slice(i, i + 20); const params = lote.map((id) => 'itens[]=' + encodeURIComponent(id)).join('&'); try { const r = await fetch(url + (url.includes('?') ? '&' : '?') + params, { headers: { Accept: 'application/json' } }); if (! r.ok) { throw new Error(); } const d = await r.json(); this.rotulos = { ...this.rotulos, ...d.rotulos }; } catch (e) { const falhas = {}; lote.forEach((id) => { falhas[id] = '—'; }); this.rotulos = { ...this.rotulos, ...falhas }; } } }, moverPara(destinoId, destinoNome) { if (! window.confirm('Mover ' + this.selecionados.length + (this.selecionados.length === 1 ? ' item' : ' itens') + ' para ' + destinoNome + '?')) { return; } const f = this.$refs.formMoverLote; f.querySelectorAll('.item-mover').forEach((e) => e.remove()); this.selecionados.forEach((id) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'itens[]'; i.value = id; i.className = 'item-mover'; f.appendChild(i); }); f.querySelector('[name=destino]').value = destinoId; f.submit(); }, arquivos: @js(collect($itens)->reject(fn ($i) => isset($i['folder']))->pluck('id')->values()), detalhes: @js(collect($itens)->mapWithKeys(fn ($i) => [$i['id'] => ['nome' => $i['name'], 'pasta' => isset($i['folder']), 'tamanho' => isset($i['folder']) ? null : $tamanho($i['size'] ?? null), 'modificado' => $quando($i), 'autor' => $i['lastModifiedBy']['user']['displayName'] ?? null, 'url' => $i['webUrl'] ?? null]])->all()) }"
                         x-effect="detalheId = selecionados.length === 1 ? selecionados[0] : null">
                    <p x-show="semResultado" x-cloak class="mb-3 text-base text-texto-secundario">Nenhum item encontrado nesta pasta com esses filtros.</p>

                    {{-- Pesquisa da página de Arquivos: filtra os itens desta pasta pelo nome. --}}
                    <div class="mb-3 flex flex-wrap items-center gap-3">
                        <input type="search" x-model="termoBusca" placeholder="Pesquisar nesta pasta" aria-label="Pesquisar nesta pasta"
                               class="w-full max-w-md rounded-pill border border-borda bg-superficie px-4 py-2 text-base outline-none focus:ring-2 focus:ring-[#0f6cbd]">
                        <span x-show="termoBusca.trim() !== ''" x-cloak class="text-sm text-texto-secundario">Filtrando os itens desta pasta</span>
                        <div class="ml-auto flex items-center gap-1 rounded-pill border border-borda p-1 text-base" role="group" aria-label="Modo de exibição">
                            <button type="button" @click="modo = 'lista'" :aria-pressed="modo === 'lista' ? 'true' : 'false'" class="rounded-pill px-3 py-1" :class="modo === 'lista' ? 'bg-acento-forte text-white' : 'text-texto-secundario'">Lista</button>
                            <button type="button" @click="modo = 'grade'" :aria-pressed="modo === 'grade' ? 'true' : 'false'" class="rounded-pill px-3 py-1" :class="modo === 'grade' ? 'bg-acento-forte text-white' : 'text-texto-secundario'">Grade</button>
                        </div>
                        <label class="flex items-center gap-2 text-base text-texto-secundario">
                            Tipo
                            <select x-model="filtroTipo" class="rounded-pill border border-borda bg-superficie px-3 py-1.5 text-base text-texto outline-none">
                                <option value="">Todos</option>
                                <option value="pasta">Pastas</option>
                                <option value="documento">Documentos</option>
                                <option value="planilha">Planilhas</option>
                                <option value="pdf">PDF</option>
                                <option value="imagem">Imagens</option>
                            </select>
                        </label>
                        <label class="flex items-center gap-2 text-base text-texto-secundario">
                            Ordenar por
                            <select x-model="ordem" @change="ordenar($event.target.value)" class="rounded-pill border border-borda bg-superficie px-3 py-1.5 text-base text-texto outline-none">
                                <option value="nome">Nome</option>
                                <option value="modificado">Modificado</option>
                                <option value="tamanho">Tamanho</option>
                                <option value="tipo">Tipo</option>
                            </select>
                        </label>
                    </div>
                    <div class="flex gap-4">
                    <div class="min-w-0 flex-1">
                    <div x-show="navegando" x-cloak aria-busy="true" aria-label="Carregando pasta" class="animate-pulse space-y-3 rounded-card bg-superficie p-4 ring-1 ring-borda">
                        <div class="h-4 w-1/3 rounded bg-areia-clara"></div>
                        <div class="h-4 w-full rounded bg-areia-clara"></div>
                        <div class="h-4 w-full rounded bg-areia-clara"></div>
                        <div class="h-4 w-2/3 rounded bg-areia-clara"></div>
                    </div>
                    <div x-show="modo === 'lista' && ! navegando" class="overflow-x-auto rounded-card ring-1 ring-borda">
                        <table class="lista-cartoes w-full text-left text-base" x-init="carregarRotulos(@js(collect($itens)->pluck('id')->values()->all()), @js(route('arquivos.compartilhamento-lote', $contexto)))">
                            <thead class="bg-areia-clara text-texto-secundario">
                                <tr>
                                    <th scope="col" class="w-10 px-3 py-2"><span class="sr-only">Selecionar</span></th>
                                    <th scope="col" class="px-4 py-2 font-medium">Nome</th>
                                    <th scope="col" class="hidden px-4 py-2 font-medium md:table-cell">Modificado</th>
                                    <th scope="col" class="hidden px-4 py-2 font-medium sm:table-cell">Tamanho</th>
                                    <th scope="col" class="hidden px-4 py-2 font-medium lg:table-cell">Compartilhamento</th>
                                    <th scope="col" class="w-12 px-4 py-2"><span class="sr-only">Ações</span></th>
                                </tr>
                            </thead>
                            <tbody x-effect="termoBusca; filtroTipo; $nextTick(() => semResultado = (termoBusca.trim() !== '' || filtroTipo !== '') && [...$el.querySelectorAll('tr[data-nome]')].every((r) => r.style.display === 'none'))">
                                @forelse ($itens as $item)
                                    @php
                                        $pasta = isset($item['folder']);
                                        $arrastavel = $podeEditar && ! in_array($item['id'], $estruturais, true);
                                        $extensao = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
                                        $icone = match (true) {
                                            $extensao === 'pdf' => 'pdf',
                                            in_array($extensao, ['xls', 'xlsx', 'xlsm', 'csv', 'ods'], true) => 'planilha',
                                            default => 'documento',
                                        };
                                    @endphp
                                    <tr class="group select-none hover:bg-areia-clara"
                                        data-nome="{{ mb_strtolower($item['name']) }}"
                                        data-grupo="{{ $pasta ? 'pasta' : (in_array(strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)), ['doc', 'docx', 'odt', 'txt', 'rtf'], true) ? 'documento' : (in_array(strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)), ['xls', 'xlsx', 'xlsm', 'csv', 'ods'], true) ? 'planilha' : (strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : (in_array(strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic'], true) ? 'imagem' : 'outro')))) }}"
                                        data-pasta="{{ $pasta ? '1' : '0' }}"
                                        data-tipo="{{ $pasta ? '' : strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)) }}"
                                        data-tamanho="{{ $item['size'] ?? 0 }}"
                                        data-modificado="{{ $item['lastModifiedDateTime'] ?? '' }}"
                                        @contextmenu="abrirMenu($event, @js($item['id']), @js($pasta))"
                                        x-show="(termoBusca.trim() === '' || @js(mb_strtolower($item['name'])).includes(termoBusca.trim().toLowerCase())) && (filtroTipo === '' || filtroTipo === '{{ $pasta ? 'pasta' : (in_array(strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)), ['doc', 'docx', 'odt', 'txt', 'rtf'], true) ? 'documento' : (in_array(strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)), ['xls', 'xlsx', 'xlsm', 'csv', 'ods'], true) ? 'planilha' : (strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : (in_array(strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic'], true) ? 'imagem' : 'outro')))) }}'))"
                                        @if ($arrastavel) draggable="true" @dragstart="arrastar($event, @js($item['id']), @js($item['name']))" @endif
                                        @if ($pasta) :class="{ 'bg-acento-suave': alvo === @js($item['id']) }" @dragover.stop="sobre($event, @js($item['id']))" @dragleave="alvo = null" @drop="soltar($event, @js($item['id']), @js($item['name']))" @endif>
                                        <td class="px-3 py-2">
                                            <input type="checkbox" value="{{ $item['id'] }}" x-model="selecionados" aria-label="Selecionar {{ $item['name'] }}" class="accent-acento-forte">
                                        </td>
                                        <td class="px-4 py-2">
                                            @if ($pasta)
                                                <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $item['id']]) }}" class="flex items-center gap-3 font-medium text-titulo hover:underline" draggable="false">
                                                    <x-icone nome="pasta" class="size-6 shrink-0 text-titulo" />
                                                    <span>{{ $item['name'] }}</span>
                                                </a>
                                            @else
                                                <a href="{{ route('arquivos.abrir', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id']]) }}" class="flex items-center gap-3 text-titulo hover:underline" draggable="false">
                                                    <x-icone :nome="$icone" class="size-6 shrink-0 text-texto-secundario" />
                                                    <span>{{ $item['name'] }}</span>
                                                </a>
                                            @endif
                                        </td>
                                        <td class="hidden px-4 py-2 text-texto-secundario md:table-cell">{{ $quando($item) }}</td>
                                        <td class="hidden px-4 py-2 text-texto-secundario sm:table-cell">
                                            {{ $pasta ? (! $raizVirtual ? ($item['folder']['childCount'] ?? 0).' itens' : '') : $tamanho($item['size'] ?? null) }}
                                        </td>
                                        <td class="hidden px-4 py-2 text-texto-secundario lg:table-cell" x-text="rotulos[@js($item['id'])] ?? '…'"></td>
                                        <td class="px-4 py-2 text-right">
                                            <details class="relative inline-block text-left">
                                                <summary class="flex cursor-pointer list-none items-center justify-center rounded-pill px-2 py-1 text-texto-secundario hover:bg-superficie hover:text-titulo" aria-label="Ações de {{ $item['name'] }}">⋯</summary>
                                                <div class="absolute right-0 z-20 mt-1 w-60 space-y-1 rounded-card bg-superficie p-2 shadow-suave ring-1 ring-borda">
                                                    @unless ($pasta)
                                                        {{-- Office: editar online ou no programa instalado, salvando no mesmo arquivo do OneDrive (versões guardadas lá). --}}
                                                        @if ($podeEditar && ($programa = $office($item)) && ! empty($item['webUrl']))
                                                            <a href="{{ $item['webUrl'] }}" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="editar" pequeno /> Editar online</a>
                                                            <a href="{{ $programa }}:ofe|u|{{ $item['webUrl'] }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="editar" pequeno /> Editar no computador</a>
                                                        @endif
                                                        <a href="{{ route('arquivos.baixar', [...$contexto, 'item' => $item['id']]) }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="baixar" pequeno /> Baixar</a>
                                                        <a href="{{ route('arquivos.versoes', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id']]) }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="ver" pequeno /> Versões</a>
                                                    @endunless
                                                    @if ($podeCompartilhar)
                                                        <a href="{{ route('arquivos.compartilhar', [...$contexto, 'item' => $item['id'], 'pasta' => $atual['id']]) }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="enviar" pequeno /> Compartilhar</a>
                                                    @endif
                                                    {{-- Renomear (a estrutura do escritório é protegida). Não existe excluir. --}}
                                                    @if ($arrastavel)
                                                        <details class="relative">
                                                            <summary class="flex cursor-pointer list-none items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="editar" pequeno /> Renomear</summary>
                                                            <form method="POST" action="{{ route('arquivos.renomear', $contexto) }}" class="mt-2 flex gap-2">
                                                                @csrf
                                                                <input type="hidden" name="item" value="{{ $item['id'] }}">
                                                                <input type="hidden" name="pasta" value="{{ $atual['id'] }}">
                                                                <input name="nome" required maxlength="200" value="{{ $item['name'] }}" aria-label="Novo nome" class="min-w-0 flex-1 rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                                                                <button type="submit" class="rounded-pill bg-acento px-3 py-2 text-base font-semibold text-titulo"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
                                                            </form>
                                                        </details>
                                                    @endif
                                                </div>
                                            </details>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-texto-suave">Pasta vazia.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Modo grade: mesmos itens, mesma seleção, cartões com ícone e nome. --}}
                    <div x-show="modo === 'grade'" x-cloak class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($itens as $item)
                            @php
                                $pasta = isset($item['folder']);
                                $extensao = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
                                $icone = match (true) {
                                    $extensao === 'pdf' => 'pdf',
                                    in_array($extensao, ['xls', 'xlsx', 'xlsm', 'csv', 'ods'], true) => 'planilha',
                                    default => 'documento',
                                };
                            @endphp
                            <div class="relative rounded-card border border-borda bg-superficie p-3 hover:bg-areia-clara"
                                 :class="selecionados.includes(@js($item['id'])) ? 'ring-2 ring-[#0f6cbd]' : ''"
                                 @contextmenu="abrirMenu($event, @js($item['id']), @js($pasta))">
                                <input type="checkbox" value="{{ $item['id'] }}" x-model="selecionados" aria-label="Selecionar {{ $item['name'] }}" class="absolute left-2 top-2 accent-acento-forte">
                                @if ($pasta)
                                    <a href="{{ route('arquivos.index', [...$contexto, 'pasta' => $item['id']]) }}" class="flex flex-col items-center gap-2 pt-4 text-center">
                                        <x-icone nome="pasta" class="size-12 text-titulo" />
                                        <span class="w-full truncate font-medium">{{ $item['name'] }}</span>
                                    </a>
                                @else
                                    <a href="{{ route('arquivos.abrir', [...$contexto, 'item' => $item['id']]) }}" class="flex flex-col items-center gap-2 pt-4 text-center">
                                        <x-icone :nome="$icone" class="size-12 text-texto-secundario" />
                                        <span class="w-full truncate font-medium">{{ $item['name'] }}</span>
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    </div>

                    {{-- Painel de detalhes (340px): aparece quando um único item está selecionado. --}}
                    <aside x-show="detalheId !== null && detalhes[detalheId]" x-cloak aria-label="Detalhes do arquivo"
                           class="hidden w-[340px] shrink-0 flex-col rounded-card bg-superficie shadow-suave lg:flex"
                           :class="detalheId !== null ? 'flex' : 'hidden'">
                        <div class="flex items-center gap-2 border-b border-borda px-4 py-3">
                            <span class="min-w-0 flex-1 truncate font-semibold" x-text="detalheId && detalhes[detalheId] ? detalhes[detalheId].nome : ''"></span>
                            <button type="button" @click="selecionados = []" class="rounded-pill px-2 py-1 text-texto-secundario hover:bg-areia-clara" aria-label="Fechar detalhes">×</button>
                        </div>
                        <dl class="space-y-3 overflow-y-auto px-4 py-4 text-base">
                            <div>
                                <dt class="text-texto-secundario">Tipo</dt>
                                <dd x-text="detalheId && detalhes[detalheId] ? (detalhes[detalheId].pasta ? 'Pasta' : 'Arquivo') : ''"></dd>
                            </div>
                            <div>
                                <dt class="text-texto-secundario">Tamanho</dt>
                                <dd x-text="detalheId && detalhes[detalheId] && detalhes[detalheId].tamanho ? detalhes[detalheId].tamanho : '—'"></dd>
                            </div>
                            <div>
                                <dt class="text-texto-secundario">Modificado</dt>
                                <dd x-text="detalheId && detalhes[detalheId] ? detalhes[detalheId].modificado : ''"></dd>
                            </div>
                            <div>
                                <dt class="text-texto-secundario">Modificado por</dt>
                                <dd x-text="detalheId && detalhes[detalheId] && detalhes[detalheId].autor ? detalhes[detalheId].autor : '—'"></dd>
                            </div>
                        </dl>
                        <div x-data="{ url: @js(route('arquivos.detalhes', $contexto)), extra: null, carregando: false, erro: '', carregar(id) { if (! id) { this.extra = null; return; } this.carregando = true; this.erro = ''; fetch(this.url + (this.url.includes('?') ? '&' : '?') + 'item=' + id, { headers: { Accept: 'application/json' } }).then((r) => { if (! r.ok) { throw new Error(); } return r.json(); }).then((d) => { this.extra = d; }).catch(() => { this.erro = 'Não foi possível carregar as informações.'; }).finally(() => { this.carregando = false; }); } }"
                             x-effect="carregar(detalheId)" class="space-y-4 border-t border-borda px-4 py-4 text-base">
                            <div>
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-texto-secundario">Pessoas com acesso</h3>
                                <p x-show="carregando" x-cloak class="mt-1 text-texto-secundario">Carregando…</p>
                                <p x-show="erro" x-cloak x-text="erro" class="mt-1 text-red-700"></p>
                                <ul class="mt-1 divide-y divide-borda" x-show="extra && extra.pessoas.length > 0">
                                    <template x-for="pessoa in (extra ? extra.pessoas : [])" :key="pessoa.nome + pessoa.permissao">
                                        <li class="flex items-center justify-between gap-2 py-1.5">
                                            <span class="truncate" x-text="pessoa.nome"></span>
                                            <span class="shrink-0 text-sm text-texto-secundario" x-text="pessoa.permissao"></span>
                                        </li>
                                    </template>
                                </ul>
                                <p x-show="extra && extra.pessoas.length === 0" x-cloak class="mt-1 text-texto-secundario">Só você tem acesso.</p>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold uppercase tracking-wide text-texto-secundario">Atividade</h3>
                                <ul class="mt-1 divide-y divide-borda" x-show="extra && extra.atividade.length > 0">
                                    <template x-for="(evento, indice) in (extra ? extra.atividade : [])" :key="indice">
                                        <li class="flex items-center justify-between gap-2 py-1.5">
                                            <span class="min-w-0 truncate" x-text="evento.acao"></span>
                                            <span class="shrink-0 text-sm text-texto-secundario" x-text="evento.quando"></span>
                                        </li>
                                    </template>
                                </ul>
                                <p x-show="extra && extra.atividade.length === 0" x-cloak class="mt-1 text-texto-secundario">Nenhuma atividade registrada.</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 border-t border-borda px-4 py-3 text-base">
                            <template x-if="detalheId && detalhes[detalheId] && ! detalhes[detalheId].pasta">
                                <a :href="(() => { const b = @js(route('arquivos.baixar', $contexto)); return b + (b.includes('?') ? '&' : '?') + 'item=' + detalheId; })()" class="rounded-pill bg-acento px-3 py-1 font-medium">Baixar</a>
                            </template>
                            <template x-if="detalheId && detalhes[detalheId] && ! detalhes[detalheId].pasta">
                                <a :href="(() => { const b = @js(route('arquivos.versoes', $contexto)); return b + (b.includes('?') ? '&' : '?') + 'item=' + detalheId; })()" class="rounded-pill bg-areia-clara px-3 py-1">Versões</a>
                            </template>
                            <template x-if="detalheId && detalhes[detalheId]">
                                <a :href="(() => { const b = @js(route('arquivos.compartilhar', $contexto)); return b + (b.includes('?') ? '&' : '?') + 'item=' + detalheId + '&pasta=' + @js($atual['id']); })()" class="rounded-pill bg-areia-clara px-3 py-1">Compartilhar</a>
                            </template>
                        </div>
                    </aside>
                    </div>

                    {{-- Modal do upload de pasta: mostra a árvore que será criada antes de enviar (1.16). --}}
                    <div x-show="preview" x-cloak role="dialog" aria-modal="true" aria-labelledby="titulo-pasta"
                         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/35 p-4">
                        <div class="w-full max-w-xl rounded-card bg-superficie p-6 shadow-lg">
                            <h2 id="titulo-pasta" class="text-lg font-semibold">Enviar pasta</h2>
                            <p class="mt-1 text-base text-texto-secundario"><span x-text="preview ? preview.arquivos.length : 0"></span> arquivos · <span x-text="preview ? tamanho(preview.bytes) : ''"></span></p>
                            <ul class="mt-4 max-h-72 overflow-y-auto text-base">
                                <template x-for="pasta in (preview ? preview.pastas : [])" :key="pasta.caminho">
                                    <li class="flex items-center gap-2 py-0.5" :style="'padding-left: ' + (pasta.nivel * 16) + 'px'">
                                        <span aria-hidden="true">📁</span>
                                        <span x-text="pasta.nome"></span>
                                    </li>
                                </template>
                            </ul>
                            <p class="mt-4 text-sm text-texto-secundario">As pastas serão criadas automaticamente e os arquivos enviados na estrutura original.</p>
                            <div class="mt-6 flex justify-end gap-2">
                                <button type="button" @click="cancelarPasta()" class="rounded-pill px-4 py-2 text-base text-texto-secundario hover:bg-areia-clara">Cancelar</button>
                                <button type="button" @click="confirmarPasta()" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Carregar <span x-text="preview ? preview.arquivos.length : 0"></span> arquivos</button>
                            </div>
                        </div>
                    </div>

                    {{-- Modal de conflito: arquivo com o mesmo nome. Substituir, manter ambos ou cancelar. --}}
                    <div x-show="conflito" x-cloak role="dialog" aria-modal="true" aria-labelledby="titulo-conflito"
                         class="fixed inset-0 z-[70] flex items-center justify-center bg-black/35 p-4">
                        <div class="w-full max-w-xl rounded-card bg-superficie p-6 shadow-lg">
                            <h2 id="titulo-conflito" class="text-lg font-semibold">Este arquivo já existe</h2>
                            <p class="mt-1 break-all text-base text-texto-secundario" x-text="conflito ? conflito.nome : ''"></p>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-card border border-borda p-3 text-base">
                                    <p class="font-semibold">Versão existente</p>
                                    <p class="text-texto-secundario" x-text="conflito && conflito.existente && conflito.existente.modificado ? 'Modificado em ' + conflito.existente.modificado : 'Data não informada'"></p>
                                    <p class="text-texto-secundario" x-text="conflito && conflito.existente ? tamanho(conflito.existente.tamanho) : '—'"></p>
                                </div>
                                <div class="rounded-card border border-[#0f6cbd] p-3 text-base">
                                    <p class="font-semibold">Nova versão</p>
                                    <p class="text-texto-secundario">Enviada agora</p>
                                    <p class="text-texto-secundario" x-text="conflito ? conflito.tamanhoNovo : ''"></p>
                                </div>
                            </div>
                            <label class="mt-4 flex items-center gap-2 text-base">
                                <input type="checkbox" x-model="conflitoTodos" class="accent-acento-forte"> Aplicar a todos os conflitos restantes
                            </label>
                            <div class="mt-5 flex flex-wrap justify-end gap-2 text-base">
                                <button type="button" @click="resolverConflito('cancelar')" class="rounded-pill px-4 py-2 text-texto-secundario hover:bg-areia-clara">Cancelar</button>
                                <button type="button" @click="resolverConflito('ambos')" class="rounded-pill border border-borda px-4 py-2 hover:bg-areia-clara">Manter ambos</button>
                                <button type="button" @click="resolverConflito('substituir')" class="rounded-pill bg-acento-forte px-4 py-2 text-white">Substituir</button>
                            </div>
                        </div>
                    </div>

                    {{-- Avisos (toasts): somem sozinhos em 5 segundos. --}}
                    <div class="pointer-events-none fixed inset-x-0 bottom-20 z-[60] flex flex-col items-center gap-2" aria-live="polite">
                        <template x-for="aviso in avisos" :key="aviso.id">
                            <div class="pointer-events-auto flex max-w-md items-center gap-3 rounded-card border-l-4 border-[#0f6cbd] bg-superficie px-4 py-3 text-base shadow-lg">
                                <span class="flex-1" x-text="aviso.texto"></span>
                                <button type="button" @click="avisos = avisos.filter((a) => a.id !== aviso.id)" class="rounded-pill px-2 text-texto-secundario hover:bg-areia-clara" aria-label="Fechar aviso">×</button>
                            </div>
                        </template>
                    </div>

                    {{-- Área de soltar: aparece quando arquivos do computador são arrastados sobre a tela. --}}
                    <div x-show="arrastandoArquivos" x-cloak aria-hidden="true"
                         class="pointer-events-none fixed inset-4 z-50 flex items-center justify-center rounded-card border-2 border-dashed border-[#0f6cbd] bg-[#0f6cbd]/10 text-lg font-semibold text-[#0f6cbd]">
                        Solte para carregar em {{ $atual['name'] }}
                    </div>

                    {{-- Central de transferências (canto inferior direito). Fechar não cancela envios em andamento. --}}
                    <div x-show="transferencias.length > 0 && centralAberta" x-cloak role="region" aria-label="Central de transferências" aria-live="polite"
                         class="fixed bottom-6 right-6 z-40 w-[380px] max-w-[calc(100vw-2rem)] rounded-card bg-superficie shadow-lg">
                        <div class="flex items-center gap-2 border-b border-borda px-4 py-3">
                            <span class="flex-1 font-semibold"
                                  x-text="transferencias.some(t => t.estado === 'enviando' || t.estado === 'aguardando') ? 'Enviando ' + transferencias.filter(t => t.estado === 'enviando' || t.estado === 'aguardando').length + ' item(ns)' : (transferencias.some(t => t.estado === 'erro') ? 'Envio com erro' : 'Tudo enviado')"></span>
                            <button type="button" @click="centralAberta = false" class="rounded-pill px-2 py-1 text-texto-secundario hover:bg-areia-clara" aria-label="Minimizar central de transferências">−</button>
                            <button type="button" :disabled="transferencias.some(t => t.estado === 'enviando' || t.estado === 'aguardando' || t.estado === 'pausado')" @click="transferencias = []"
                                    class="rounded-pill px-2 py-1 text-texto-secundario hover:bg-areia-clara disabled:opacity-40" aria-label="Fechar central de transferências">×</button>
                        </div>
                        <ul class="max-h-[280px] space-y-3 overflow-y-auto px-4 py-3 text-base">
                            <template x-for="item in transferencias" :key="item.id">
                                <li class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="min-w-0 flex-1 truncate" x-text="item.nome"></span>
                                        <span class="shrink-0 text-sm text-texto-secundario"
                                              x-text="item.estado === 'concluido' ? 'Concluído' : item.estado === 'erro' ? 'Erro' : item.estado === 'cancelado' ? 'Cancelado' : item.estado === 'pausado' ? 'Pausado' : item.estado === 'enviando' ? item.progresso + '%' : 'Aguardando'"></span>
                                        <button type="button" x-show="item.estado === 'enviando' || item.estado === 'pausado'" @click="pausar(item)" x-text="item.estado === 'pausado' ? 'Retomar' : 'Pausar'" class="rounded-pill px-2 py-0.5 text-sm text-texto-secundario hover:bg-areia-clara"></button>
                                        <button type="button" x-show="item.estado === 'erro'" @click="tentarDeNovo(item)" class="rounded-pill px-2 py-0.5 text-sm text-texto-secundario hover:bg-areia-clara">Tentar novamente</button>
                                        <button type="button" x-show="['aguardando', 'enviando', 'pausado', 'erro'].includes(item.estado)" @click="cancelar(item)" class="rounded-pill px-2 py-0.5 text-sm text-texto-secundario hover:bg-areia-clara">Cancelar</button>
                                    </div>
                                    <div class="h-1.5 w-full overflow-hidden rounded-pill bg-areia-clara" role="progressbar" :aria-valuenow="item.progresso" aria-valuemin="0" aria-valuemax="100">
                                        <div class="h-full rounded-pill"
                                             :class="item.estado === 'erro' ? 'bg-red-600' : (item.estado === 'concluido' ? 'bg-green-600' : 'bg-acento-forte')"
                                             :style="`width: ${item.estado === 'aguardando' ? 0 : item.progresso}%`"></div>
                                    </div>
                                    <p x-show="item.estado === 'erro'" x-text="item.mensagem" class="text-sm text-red-700"></p>
                                </li>
                            </template>
                        </ul>
                    </div>
                    <button type="button" x-show="transferencias.length > 0 && ! centralAberta" x-cloak @click="centralAberta = true"
                            class="fixed bottom-6 right-6 z-40 rounded-pill bg-acento-forte px-4 py-2 text-base text-white shadow-lg" aria-label="Expandir central de transferências">
                        Transferências (<span x-text="transferencias.filter(t => t.estado !== 'concluido').length"></span>)
                    </button>


                    {{-- Menu de contexto (botão direito numa linha). Abrir, baixar, versões e compartilhar. --}}
                    <div x-data="{ rotas: @js(['baixar' => route('arquivos.baixar', $contexto), 'versoes' => route('arquivos.versoes', $contexto), 'compartilhar' => route('arquivos.compartilhar', $contexto)]) }"
                         x-show="menu.aberto" x-cloak @click.outside="menu.aberto = false" @keydown.escape.window="menu.aberto = false" @scroll.window="menu.aberto = false"
                         :style="'left: ' + menu.x + 'px; top: ' + menu.y + 'px'"
                         class="fixed z-50 w-56 rounded-card border border-borda bg-superficie p-1 text-base shadow-lg" role="menu">
                        <template x-if="menu.item && ! menu.item.pasta">
                            <a :href="rotas.baixar + (rotas.baixar.includes('?') ? '&' : '?') + 'item=' + menu.item.id" role="menuitem" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Baixar</a>
                        </template>
                        <template x-if="menu.item && ! menu.item.pasta">
                            <a :href="rotas.versoes + (rotas.versoes.includes('?') ? '&' : '?') + 'item=' + menu.item.id" role="menuitem" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Versões</a>
                        </template>
                        <template x-if="menu.item">
                            <a :href="rotas.compartilhar + (rotas.compartilhar.includes('?') ? '&' : '?') + 'item=' + menu.item.id + '&pasta=' + @js($atual['id'])" role="menuitem" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Compartilhar</a>
                        </template>
                    </div>

                    {{-- Barra de ações da seleção (flutuante). Baixar e Compartilhar valem para um item por vez. --}}
                    <div x-show="selecionados.length > 0" x-cloak role="region" aria-label="Ações da seleção"
                         class="fixed bottom-6 left-1/2 z-40 flex -translate-x-1/2 flex-wrap items-center gap-3 rounded-pill bg-acento-forte px-5 py-2 text-base text-white shadow-lg">
                        <span x-text="selecionados.length === 1 ? '1 item selecionado' : selecionados.length + ' itens selecionados'"></span>
                        <a x-show="selecionados.length === 1 && arquivos.includes(selecionados[0])" x-cloak class="rounded-pill px-3 py-1 hover:bg-white/10"
                           :href="(() => { const b = @js(route('arquivos.baixar', $contexto)); return b + (b.includes('?') ? '&' : '?') + 'item=' + selecionados[0]; })()">Baixar</a>
                        <a x-show="selecionados.length === 1" x-cloak class="rounded-pill px-3 py-1 hover:bg-white/10"
                           :href="(() => { const b = @js(route('arquivos.compartilhar', $contexto)); return b + (b.includes('?') ? '&' : '?') + 'item=' + selecionados[0] + '&pasta=' + @js($atual['id']); })()">Compartilhar</a>
                        <div class="relative" x-data="{ moverAberto: false, destinos: @js(collect($caminho)->slice(0, -1)->concat(collect($itens)->filter(fn ($i) => isset($i['folder']))->map(fn ($i) => ['id' => $i['id'], 'name' => $i['name']]))->map(fn ($p) => ['id' => $p['id'], 'nome' => $p['name']])->values()) }">
                            <button type="button" @click="moverAberto = ! moverAberto" :aria-expanded="moverAberto ? 'true' : 'false'" class="rounded-pill px-3 py-1 hover:bg-white/10">Mover</button>
                            <div x-show="moverAberto" x-cloak @click.outside="moverAberto = false"
                                 class="absolute bottom-full left-0 mb-2 w-64 max-h-64 overflow-y-auto rounded-card bg-superficie p-2 text-texto shadow-lg">
                                <p class="px-2 py-1 text-sm text-texto-secundario">Mover para</p>
                                <template x-for="destino in destinos" :key="destino.id">
                                    <button type="button" class="block w-full truncate rounded-pill px-3 py-2 text-left hover:bg-areia-clara" x-text="destino.nome" @click="moverAberto = false; moverPara(destino.id, destino.nome)"></button>
                                </template>
                                <p x-show="destinos.length === 0" class="px-2 py-1 text-sm text-texto-secundario">Nenhuma pasta disponível aqui.</p>
                            </div>
                        </div>
                        <form x-ref="formMoverLote" method="POST" action="{{ route('arquivos.mover-lote', $contexto) }}" class="hidden">
                            @csrf
                            <input type="hidden" name="pasta" value="{{ $atual['id'] }}">
                            <input type="hidden" name="destino">
                        </form>
                        <button type="button" @click="selecionados = []" class="rounded-pill px-3 py-1 hover:bg-white/10" aria-label="Limpar seleção">Limpar</button>
                    </div>
                    </div>

                    @if ($podeEnviar && ! $erro)
                        <p class="mt-6 text-base text-texto-secundario">Arraste arquivos do computador para esta área (ou para uma pasta) para enviar. Arraste um arquivo ou pasta sobre outra pasta, na lista, na árvore ou no caminho, para mover. Com o mesmo nome, o arquivo é sobrescrito e o OneDrive guarda a versão anterior. Nada é apagado pelo Holocron.</p>
                    @endif
                </section>
            </div>
            </div>
        @endif
    @endif
</div>
</x-layouts.app>
