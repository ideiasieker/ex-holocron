@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $escolhidos = array_map('intval', (array) old('destinatarios', []));
    $blocoClasse = 'bloco mb-6 rounded-card bg-superficie p-6 shadow-suave';
    $tituloBloco = 'cursor-pointer list-none font-semibold text-titulo';
@endphp

<x-layouts.app titulo="OABs monitoradas">
    <p class="mb-6 max-w-3xl text-texto-secundario">
        Advogados e sociedades de advogados pesquisados nos canais de publicação (Comunica e DataJud), e quem recebe as publicações de cada um. A pesquisa automática começa com a integração (Fase 4). Toda publicação aparece na lista de Publicações; quem recebe a OAB pode tratá-la mesmo quando o processo é restrito.
    </p>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    {{-- Busca e filtros da lista de OABs. Tudo acontece na tela, sem recarregar. --}}
    <section
        class="mb-6 rounded-card bg-superficie p-6 shadow-suave"
        x-data="{
            termo: '',
            tipo: '',
            situacao: '',
            recebe: '',
            abertos: true,
            normalizar(texto) { return (texto ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim(); },
            casa(el) {
                const busca = this.normalizar(this.termo);
                return (busca === '' || el.dataset.busca.includes(busca))
                    && (this.tipo === '' || el.dataset.tipo === this.tipo)
                    && (this.situacao === '' || el.dataset.situacao === this.situacao)
                    && (this.recebe === '' || el.dataset.recebe.split(' ').includes(this.recebe));
            },
            contar() { return [...this.$root.querySelectorAll('.bloco-oab')].filter((el) => this.casa(el)).length; },
            alternarTodos() {
                this.abertos = ! this.abertos;
                this.$root.closest('main').querySelectorAll('details.bloco').forEach((bloco) => bloco.open = this.abertos);
            },
            limpar() { this.termo = ''; this.tipo = ''; this.situacao = ''; this.recebe = ''; },
        }"
    >
        <details class="bloco" open>
            <summary class="{{ $tituloBloco }}">Busca e filtros</summary>

            <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))]">
                <div>
                    <label for="busca-oab" class="{{ $rotulo }}">Buscar</label>
                    <input id="busca-oab" type="search" x-model="termo" placeholder="Nome, número, seccional ou sociedade" autocomplete="off" class="{{ $campo }}">
                </div>
                <div>
                    <label for="filtro-tipo" class="{{ $rotulo }}">Tipo</label>
                    <select id="filtro-tipo" x-model="tipo" class="{{ $campo }}">
                        <option value="">Todos</option>
                        <option value="escritorio">Do escritório</option>
                        <option value="externo">Advogado de fora</option>
                        <option value="sociedade">Sociedade de advogados</option>
                    </select>
                </div>
                <div>
                    <label for="filtro-situacao" class="{{ $rotulo }}">Pesquisa</label>
                    <select id="filtro-situacao" x-model="situacao" class="{{ $campo }}">
                        <option value="">Todas</option>
                        <option value="pesquisando">Pesquisando</option>
                        <option value="pausada">Pausada</option>
                    </select>
                </div>
                <div>
                    <label for="filtro-recebe" class="{{ $rotulo }}">Quem recebe</label>
                    <select id="filtro-recebe" x-model="recebe" class="{{ $campo }}">
                        <option value="">Todos</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-3 text-base">
                <span class="text-texto-secundario">Mostrando <span x-text="contar()"></span> de {{ $monitoradas->count() }} OABs</span>
                <button data-personalizavel="configuracoes.oabs.botao_limpar_filtros" type="button" @click="limpar()" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-acento-forte hover:bg-acento-suave">Limpar filtros</button>
                <button type="button" @click="alternarTodos()" class="rounded-pill bg-areia-clara px-4 py-2 font-medium text-acento-forte hover:bg-acento-suave" :aria-expanded="abertos">
                    <span x-text="abertos ? 'Recolher todos' : 'Ampliar todos'"></span>
                </button>
            </div>
        </details>

        {{-- Advogados do escritório com OAB no cadastro e sem quem receba. --}}
        @if ($semDestinatarios->isNotEmpty())
            <details class="{{ $blocoClasse }} mt-6" open>
                <summary class="{{ $tituloBloco }}">Advogados do escritório com OAB no cadastro ({{ $semDestinatarios->count() }})</summary>
                <p class="mb-4 mt-2 text-base">Diga quem recebe as publicações de cada um para incluí-los na pesquisa.</p>
                <div class="space-y-4">
                    @foreach ($semDestinatarios as $advogado)
                        <form method="POST" action="{{ route('configuracoes.integracoes.oabs.store') }}" class="rounded-card bg-areia-clara p-4">
                            @csrf
                            <input type="hidden" name="origem" value="usuario">
                            <input type="hidden" name="usuario_id" value="{{ $advogado->id }}">
                            <p class="mb-2 font-medium">{{ $advogado->name }} <span class="text-base font-normal text-texto-secundario">· OAB/{{ $advogado->oab_uf }} {{ $advogado->oab_numero }}</span></p>
                            <p class="mb-1 text-base">Quem recebe:</p>
                            <div class="mb-3 grid gap-1 sm:grid-cols-3">
                                @foreach ($usuarios as $usuario)
                                    <label class="flex items-center gap-2 text-base">
                                        <input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked($usuario->id === $advogado->id) class="accent-acento-forte">
                                        {{ $usuario->name }}
                                    </label>
                                @endforeach
                            </div>
                            <button data-personalizavel="configuracoes.oabs.botao_incluir_na_pesquisa" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Incluir na pesquisa</button>
                        </form>
                    @endforeach
                </div>
            </details>
        @endif

        {{-- Incluir advogado (do escritório ou de fora) ou sociedade. --}}
        <details class="{{ $blocoClasse }}" open x-data="{ origem: @js(old('origem', 'usuario')) }">
            <summary class="{{ $tituloBloco }}">Incluir OAB na pesquisa</summary>

            @if ($errors->nova->any())
                <ul class="mb-4 mt-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700">
                    @foreach ($errors->nova->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('configuracoes.integracoes.oabs.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="flex flex-wrap gap-4 text-base">
                    <label class="flex items-center gap-2"><input type="radio" name="origem" value="usuario" x-model="origem" class="accent-acento-forte"> Advogado do escritório</label>
                    <label class="flex items-center gap-2"><input type="radio" name="origem" value="externo" x-model="origem" class="accent-acento-forte"> Advogado de fora</label>
                    <label class="flex items-center gap-2"><input type="radio" name="origem" value="sociedade" x-model="origem" class="accent-acento-forte"> Sociedade de advogados</label>
                </div>

                <div class="grid gap-4 sm:grid-cols-4">
                    <div x-show="origem === 'usuario'" class="sm:col-span-2">
                        <label for="usuario_id" class="{{ $rotulo }}">Advogado</label>
                        <select id="usuario_id" name="usuario_id" :disabled="origem !== 'usuario'" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($usuarios as $usuario)
                                <option value="{{ $usuario->id }}" @selected((int) old('usuario_id') === $usuario->id)>{{ $usuario->name }}{{ $usuario->oab_numero ? ' · OAB/'.$usuario->oab_uf.' '.$usuario->oab_numero : '' }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-base text-texto-secundario">Sem OAB no cadastro do usuário, a informada ao lado vai para o cadastro dele. Outra seccional ou número entra como OAB extra dele.</p>
                    </div>
                    <div x-show="origem !== 'usuario'" class="sm:col-span-2">
                        <label for="nome" class="{{ $rotulo }}" x-text="origem === 'sociedade' ? 'Razão social da sociedade' : 'Nome do advogado'"></label>
                        <input id="nome" name="nome" maxlength="255" value="{{ old('nome') }}" :disabled="origem === 'usuario'" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="oab_numero" class="{{ $rotulo }}" x-text="origem === 'sociedade' ? 'Registro na OAB' : 'Número da OAB'"></label>
                        <input id="oab_numero" name="oab_numero" maxlength="20" value="{{ old('oab_numero') }}" placeholder="123456" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="oab_uf" class="{{ $rotulo }}">Seccional</label>
                        <select id="oab_uf" name="oab_uf" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($ufs as $uf)
                                <option value="{{ $uf }}" @selected(old('oab_uf') === $uf)>{{ $uf }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <fieldset>
                    <legend class="{{ $rotulo }}">Quem recebe as publicações</legend>
                    <div class="grid gap-1 sm:grid-cols-3">
                        @foreach ($usuarios as $usuario)
                            <label class="flex items-center gap-2 text-base">
                                <input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $escolhidos, true)) class="accent-acento-forte">
                                {{ $usuario->name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <button data-personalizavel="configuracoes.oabs.botao_incluir" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Incluir</button>
            </form>
        </details>

        {{-- OABs na pesquisa: cada uma é um bloco expansível. --}}
        <div class="mt-6 space-y-3">
            @forelse ($monitoradas as $oab)
                @php
                    $marcados = $oab->destinatarios->pluck('id')->all();
                    $tipoFiltro = $oab->usuario_id !== null ? 'escritorio' : ($oab->tipo === \App\Enums\TipoOabMonitorada::Sociedade ? 'sociedade' : 'externo');
                    $textoBusca = \Illuminate\Support\Str::ascii(mb_strtolower(implode(' ', array_filter([
                        $oab->nomeExibido(), $oab->numero(), $oab->uf(), $oab->inscricao(), $oab->tipo->rotulo(),
                        $oab->destinatarios->pluck('name')->implode(' '),
                    ]))));
                @endphp
                <details
                    class="bloco bloco-oab rounded-card bg-superficie p-6 shadow-suave {{ $oab->ativo ? '' : 'opacity-70' }}"
                    open
                    data-busca="{{ $textoBusca }}"
                    data-tipo="{{ $tipoFiltro }}"
                    data-situacao="{{ $oab->ativo ? 'pesquisando' : 'pausada' }}"
                    data-recebe=" {{ implode(' ', $marcados) }} "
                    x-show="casa($el)"
                >
                    <summary class="flex cursor-pointer list-none flex-wrap items-center gap-3">
                        <h3 class="font-semibold text-titulo">{{ $oab->nomeExibido() }}</h3>
                        <span class="text-base text-texto-secundario">{{ $oab->inscricao() }}</span>
                        <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $oab->usuario_id ? 'Do escritório' : $oab->tipo->rotulo().($oab->tipo === \App\Enums\TipoOabMonitorada::Advogado ? ' de fora' : '') }}</span>
                        @unless ($oab->ativo)
                            <span class="rounded-pill bg-areia px-3 py-1 text-base">Pesquisa pausada</span>
                        @endunless
                    </summary>

                    <div class="mt-4">
                        @if ($errors->{'oab'.$oab->id}->any())
                            <p class="mb-2 text-base text-red-700">{{ $errors->{'oab'.$oab->id}->first() }}</p>
                        @endif

                        <form method="POST" action="{{ route('configuracoes.integracoes.oabs.update', $oab) }}">
                            @csrf
                            @method('PUT')
                            <p class="mb-1 text-base">Quem recebe:</p>
                            <div class="mb-3 grid gap-1 sm:grid-cols-3">
                                @foreach ($usuarios as $usuario)
                                    <label class="flex items-center gap-2 text-base">
                                        <input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $marcados, true)) class="accent-acento-forte">
                                        {{ $usuario->name }}
                                    </label>
                                @endforeach
                            </div>
                            <label class="mb-3 flex items-center gap-2 text-base">
                                <input type="hidden" name="ativo" value="0">
                                <input type="checkbox" name="ativo" value="1" @checked($oab->ativo) class="accent-acento-forte">
                                Pesquisar esta OAB
                            </label>
                            <div class="flex flex-wrap items-center gap-3">
                                <button data-personalizavel="configuracoes.oabs.botao_salvar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
                            </div>
                        </form>

                        <details class="mt-3">
                            <summary class="cursor-pointer text-base text-red-700">Tirar da lista</summary>
                            <form method="POST" action="{{ route('configuracoes.integracoes.oabs.destroy', $oab) }}" class="mt-2 flex flex-wrap gap-2">
                                @csrf
                                @method('DELETE')
                                <input name="motivo" required maxlength="500" placeholder="Motivo" class="{{ $campo }} max-w-sm">
                                <button type="submit" class="rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Tirar</button>
                            </form>
                        </details>
                    </div>
                </details>
            @empty
                <p class="rounded-card bg-areia-clara p-6 text-texto-secundario">Nenhuma OAB na pesquisa ainda.</p>
            @endforelse
        </div>
    </section>
</x-layouts.app>
