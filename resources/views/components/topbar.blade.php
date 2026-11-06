@php
    $usuario = auth()->user();
    $naoLidas = $usuario->unreadNotifications()->whereNull('arquivada_em')->count();
    // Todas as não lidas (não descartadas) aparecem; das lidas, só as 8 mais recentes.
    $ultimasNotificacoes = $usuario->unreadNotifications()->whereNull('arquivada_em')->latest()->get()
        ->concat($usuario->readNotifications()->whereNull('arquivada_em')->latest()->limit(8)->get());
    // Authenticator (D63): contas que o usuário pode ver. O ícone aparece para quem vê alguma conta.
    $contasTotp = app(\App\Services\CofreTotp::class)->visiveisPara($usuario);
@endphp

{{-- Topbar (tarefa D2): busca global, atalho "+", tamanho da fonte, notificações e usuário. --}}
<header class="sticky top-0 z-20 flex h-16 items-center gap-2 bg-superficie px-4 print:hidden md:gap-3 md:px-6">
    <button type="button" class="rounded-pill p-2 text-titulo hover:bg-areia lg:hidden" @click="menuMovel = true" aria-label="Abrir menu">
        <x-icone nome="menu" />
    </button>

    {{-- Busca global --}}
    <div class="relative max-w-xl flex-1" x-data="buscaGlobal(@js(route('busca')), @js(route('busca.resultados')))" @click.outside="fechar()" @keydown.escape="fechar()">
        <label for="busca-global" class="sr-only">Buscar</label>
        <div class="flex items-center gap-2 rounded-pill bg-superficie px-3 py-2 shadow-suave">
            <x-icone nome="lupa" class="size-4 text-texto-suave" />
            <input
                id="busca-global"
                type="search"
                autocomplete="off"
                placeholder="Buscar contatos, processos, tarefas, prazos, pastas…"
                class="w-full bg-transparent text-base outline-none placeholder:text-texto-suave"
                x-model="termo"
                x-on:input.debounce.300ms="buscar()"
                @focus="termo.trim().length >= 2 && (aberta = true)"
                @keydown.enter.prevent="verTodos()"
            >
            <span x-cloak x-show="carregando" class="text-base text-texto-suave">…</span>
        </div>

        <div x-cloak x-show="aberta" x-transition.opacity class="absolute left-0 right-0 mt-2 max-h-[70vh] overflow-y-auto rounded-card bg-superficie p-2 shadow-suave">
            <template x-if="itens.length === 0">
                <p class="px-3 py-2 text-base text-texto-secundario">Nada encontrado.</p>
            </template>

            <template x-for="(item, indice) in itens" :key="indice">
                <a :href="item.url" class="block truncate rounded-pill px-3 py-2 text-base hover:bg-areia-clara">
                    <span class="font-medium text-titulo" x-text="item.tipo"></span>
                    <span class="text-texto-secundario"> - </span>
                    <span class="text-titulo" x-text="item.titulo"></span>
                    <span class="text-texto-secundario"> - </span>
                    <span class="text-texto-secundario" x-text="item.cliente"></span>
                </a>
            </template>

            <template x-if="itens.length > 0">
                <p class="px-3 pb-1 pt-2 text-base text-texto-suave">Enter: ver todos os resultados</p>
            </template>
        </div>
    </div>

    <div class="flex-1"></div>

    {{-- Botão "+": criar processo, caso, atendimento, tarefa, evento, audiência ou contato. Linhas separam os grupos. --}}
    <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false">
        <button type="button" @click="aberto = ! aberto" class="flex size-9 items-center justify-center rounded-full bg-acento text-titulo hover:bg-acento-texto" :aria-expanded="aberto" aria-label="Criar">
            <x-icone nome="mais" />
        </button>

        <div x-cloak x-show="aberto" x-transition.opacity class="absolute right-0 mt-2 w-60 rounded-card bg-superficie p-2 text-base shadow-suave">
            <a href="{{ route('processos.consulta') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Consulta Processual</a>
            <a href="{{ route('processos.create') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Processo</a>

            <hr class="my-2 border-areia">

            <a href="{{ route('atendimentos.create') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Atendimento</a>
            <a href="{{ route('contatos.create') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Contato</a>

            <hr class="my-2 border-areia">

            <a data-lightbox href="{{ route('audiencias.create') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Audiência</a>
            <a data-lightbox href="{{ route('eventos.create') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Evento</a>
            <a data-lightbox href="{{ route('tarefas.create') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Tarefa</a>
        </div>
    </div>

    {{-- Tamanho da fonte, sem limite --}}
    <div class="hidden items-center rounded-pill bg-superficie shadow-suave sm:flex" x-data="tamanhoFonte()" aria-label="Tamanho da fonte">
        <button type="button" @click="mudar(-1)" class="rounded-l-pill px-2.5 py-1.5 text-base text-titulo hover:bg-areia-clara" aria-label="Diminuir a fonte" title="Diminuir a fonte">A−</button>
        <button type="button" @click="padrao()" class="px-2 py-1.5 text-base text-texto-secundario tabular-nums hover:bg-areia-clara" title="Voltar ao tamanho normal" x-text="tamanho + 'px'">14px</button>
        <button type="button" @click="mudar(1)" class="rounded-r-pill px-2.5 py-1.5 text-base text-titulo hover:bg-areia-clara" aria-label="Aumentar a fonte" title="Aumentar a fonte">A+</button>
    </div>

    {{-- Authenticator: o código é gerado quando a conta é escolhida (D63). --}}
    @if ($contasTotp->isNotEmpty())
        <div class="relative" x-data="cofreTotp(@js(url('/cofre-totp')), @js(csrf_token()))" @click.outside="fechar()" @keydown.escape="fechar()">
            <button type="button" @click="abrir()" class="rounded-pill p-2 text-titulo hover:bg-areia" :aria-expanded="aberto" aria-label="Authenticator: códigos de acesso" title="Authenticator">
                <x-icone nome="cofre" />
            </button>

            <div x-cloak x-show="aberto" x-transition.opacity class="absolute right-0 mt-2 w-[22rem] max-w-[calc(100vw-2rem)] rounded-card bg-superficie p-2 shadow-suave">
                <p class="px-3 py-2 text-base font-semibold text-titulo">Authenticator</p>
                <ul class="max-h-[60vh] space-y-1 overflow-y-auto">
                    @foreach ($contasTotp as $conta)
                        <li class="rounded-pill px-3 py-2 hover:bg-areia-clara">
                            <div class="flex items-center justify-between gap-3">
                                <button type="button" @click="gerar(@js($conta->codigo_publico))" :disabled="carregando === @js($conta->codigo_publico)"
                                    class="min-w-0 truncate text-left text-base text-titulo hover:underline" title="{{ $conta->conta }}">{{ $conta->titulo }}</button>
                                <button type="button" @click="copiar(@js($conta->codigo_publico))" x-show="codigos[@js($conta->codigo_publico)]"
                                    class="flex shrink-0 items-center gap-2 rounded-pill px-2 py-1 font-mono text-base tabular-nums text-texto-secundario hover:bg-areia"
                                    title="Copiar código" aria-label="Copiar código">
                                    <span x-text="codigos[@js($conta->codigo_publico)]?.codigo + ' · ' + restante(@js($conta->codigo_publico)) + 's'"></span>
                                    <span x-show="copiado !== @js($conta->codigo_publico)"><x-icone nome="copiar" pequeno /></span>
                                    <span x-cloak x-show="copiado === @js($conta->codigo_publico)" class="font-sans text-acento-forte">Copiado</span>
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p x-show="erro" x-text="erro" class="px-3 pt-2 text-base text-red-700" role="alert"></p>
                @if ($usuario->ativo && $usuario->perfil === \App\Enums\Perfil::Administrador)
                    <a href="{{ route('configuracoes.authenticator.index') }}" class="mt-2 block rounded-pill px-3 py-2 text-base text-acento-forte hover:bg-areia-clara">Gerenciar em Configurações</a>
                @endif
            </div>
        </div>
    @endif

    {{-- Notificações --}}
    <div class="relative" x-data="{ aberto: false, aviso: null }" @click.outside="aberto = false">
        <button type="button" @click="aberto = ! aberto" class="relative rounded-pill p-2 text-titulo hover:bg-areia" :aria-expanded="aberto" aria-label="Notificações{{ $naoLidas ? ", {$naoLidas} não lidas" : '' }}">
            <x-icone nome="sino" />
            @if ($naoLidas > 0)
                <span class="absolute -right-0.5 -top-0.5 flex min-w-5 items-center justify-center rounded-full bg-acento px-1 text-base font-semibold text-titulo">{{ $naoLidas > 99 ? '99+' : $naoLidas }}</span>
            @endif
        </button>

        {{-- Janela do aviso: só o conteúdo e o botão de fechar. Não tem navegação para a lista. --}}
        <div x-cloak x-show="aviso" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-areia/70 p-4 backdrop-blur-sm print:hidden"
            @click.self="aviso = null" @keydown.escape.window="aviso = null" role="dialog" aria-modal="true" :aria-label="aviso?.titulo">
            <div class="w-full max-w-lg rounded-card bg-superficie shadow-suave ring-1 ring-borda">
                <div class="flex items-center justify-between border-b border-borda px-3 py-2">
                    <p class="text-base font-semibold text-titulo">Nova notificação</p>
                    <button type="button" @click="aviso = null" class="rounded-pill p-1.5 text-texto-secundario hover:bg-areia-clara hover:text-titulo" aria-label="Fechar">
                        <x-icone nome="cancelar" pequeno />
                    </button>
                </div>
                <div class="p-6">
                    <p class="text-base text-texto-suave" x-text="aviso?.data"></p>
                    <h3 class="mt-1 text-base font-semibold text-titulo" x-text="aviso?.titulo"></h3>
                    <p class="mt-3 whitespace-pre-line text-base text-texto" x-text="aviso?.mensagem"></p>

                    {{-- Ações ao final do texto, lado a lado. --}}
                    <div class="mt-6 flex flex-wrap items-center gap-3 text-base">
                        <form method="POST" :action="`{{ url('/notificacoes') }}/${aviso?.id}/lida`">
                            @csrf
                            <button type="submit" class="rounded-pill px-4 py-2 font-semibold text-green-700 ring-1 ring-green-700 hover:bg-green-50">Marcar como lida</button>
                        </form>
                        <form method="POST" :action="`{{ url('/notificacoes') }}/${aviso?.id}/arquivar`">
                            @csrf
                            <button type="submit" class="rounded-pill px-4 py-2 font-semibold text-red-700 ring-1 ring-red-700 hover:bg-red-50">Descartar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div x-cloak x-show="aberto" x-transition.opacity class="absolute right-0 mt-2 w-[28rem] max-w-[calc(100vw-2rem)] rounded-card bg-superficie p-2 shadow-suave">
            <div class="flex items-center justify-between px-3 py-2">
                <p class="text-base font-semibold text-titulo">Notificações</p>
                @if ($naoLidas > 0)
                    <form method="POST" action="{{ route('notificacoes.lidas') }}">
                        @csrf
                        <button type="submit" class="text-base text-acento-forte hover:underline">Marcar todas como lidas</button>
                    </form>
                @endif
            </div>

            {{-- Só o título. Não lida: fundo de acento e título em destaque. Lida: fundo neutro e título cinza. Com muitos avisos, a lista rola dentro do painel. --}}
            <div class="max-h-[65vh] space-y-2 overflow-y-auto pr-1">
                @forelse ($ultimasNotificacoes as $notificacao)
                    @php
                        $lida = $notificacao->read_at !== null;
                        $url = $notificacao->data['url'] ?? null;
                    @endphp
                    <div @class(['flex items-center gap-2 rounded-card px-3 py-2', 'bg-acento-suave' => ! $lida, 'bg-areia-clara' => $lida])>
                        {{-- Título: abre o conteúdo do aviso numa janela (sem navegação para a lista). --}}
                        <button
                            type="button"
                            @click="aviso = @js(['id' => $notificacao->id, 'titulo' => $notificacao->data['titulo'] ?? 'Aviso', 'mensagem' => $notificacao->data['mensagem'] ?? '', 'data' => $notificacao->created_at->format('d/m/Y H:i')])"
                            @class(['min-w-0 flex-1 truncate text-left text-base hover:underline', 'font-semibold text-titulo' => ! $lida, 'text-texto-secundario' => $lida])
                            title="{{ $notificacao->data['titulo'] ?? 'Aviso' }}"
                        >{{ $notificacao->data['titulo'] ?? 'Aviso' }}</button>

                        {{-- Olho: abre a notificação no lightbox. --}}
                        @if ($url)
                            <a href="{{ $url }}" data-lightbox aria-label="Ver notificação" title="Ver" class="shrink-0 rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-titulo">
                                <x-icone nome="ver" pequeno />
                            </a>
                        @endif

                        {{-- Marcar como lida ou não lida. --}}
                        <form method="POST" action="{{ $lida ? route('notificacoes.nao_lida', $notificacao->id) : route('notificacoes.lida', $notificacao->id) }}" class="shrink-0">
                            @csrf
                            <button type="submit" aria-label="{{ $lida ? 'Marcar como não lida' : 'Marcar como lida' }}" title="{{ $lida ? 'Marcar como não lida' : 'Marcar como lida' }}" class="rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-titulo">
                                <x-icone :nome="$lida ? 'voltar' : 'aprovar'" pequeno />
                            </button>
                        </form>

                        {{-- X: descarta a notificação. Ela sai da lista (continua em Arquivadas). --}}
                        <form method="POST" action="{{ route('notificacoes.arquivar', $notificacao->id) }}" class="shrink-0">
                            @csrf
                            <button type="submit" aria-label="Descartar notificação" title="Descartar" class="rounded-pill p-1 text-texto-secundario hover:bg-superficie hover:text-red-700">
                                <x-icone nome="cancelar" pequeno />
                            </button>
                        </form>
                    </div>
                @empty
                    <p class="px-3 py-2 text-base text-texto-secundario">Nenhuma notificação.</p>
                @endforelse
            </div>

            <a href="{{ route('notificacoes.index') }}" class="mt-1 block rounded-pill px-3 py-2 text-center text-base text-acento-forte hover:bg-areia-clara"><x-icone nome="ver" pequeno class="inline align-[-0.15em]" /> Ver todas</a>
        </div>
    </div>

    {{-- Usuário --}}
    <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false">
        <button type="button" @click="aberto = ! aberto" class="flex items-center gap-3 rounded-pill px-2 py-1.5 hover:bg-areia" :aria-expanded="aberto">
            @if ($usuario->foto_caminho)
                <img src="{{ route('perfil.foto.show', $usuario) }}" alt="" class="size-8 rounded-full object-cover">
            @else
                <span class="flex size-8 items-center justify-center rounded-full bg-acento text-base font-semibold text-titulo">
                    {{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}
                </span>
            @endif
            <span class="hidden text-left text-base xl:block">
                <span class="block font-medium text-titulo">{{ $usuario->name }}</span>
                <span class="block text-texto-secundario">{{ $usuario->perfil->rotulo() }}</span>
            </span>
        </button>

        <div x-cloak x-show="aberto" x-transition.opacity class="absolute right-0 mt-2 w-56 rounded-card bg-superficie p-2 text-base shadow-suave">
            {{-- Itens em ordem alfabética; Sair sempre por último. --}}
            <a href="{{ route('configuracoes.aparencia') }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="aparencia" pequeno /> Aparência</a>
            <div class="flex items-center justify-between rounded-pill px-3 py-2 sm:hidden" x-data="tamanhoFonte()">
                <span>Fonte</span>
                <span class="flex gap-1">
                    <button type="button" @click="mudar(-1)" class="rounded-pill px-2 hover:bg-areia-clara">A−</button>
                    <button type="button" @click="padrao()" class="rounded-pill px-2 text-base hover:bg-areia-clara" x-text="tamanho + 'px'"></button>
                    <button type="button" @click="mudar(1)" class="rounded-pill px-2 hover:bg-areia-clara">A+</button>
                </span>
            </div>
            <a href="{{ route('perfil.dados') }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="conta" pequeno /> Meus dados</a>
            <a href="{{ route('perfil.emails.index') }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="mensagem" pequeno /> Meus e-mails</a>
            <a href="{{ route('seguranca') }}" class="flex items-center gap-2 rounded-pill px-3 py-2 hover:bg-areia-clara"><x-icone nome="chave" pequeno /> Segurança da conta</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center gap-2 rounded-pill px-3 py-2 text-left hover:bg-areia-clara"><x-icone nome="sair" pequeno /> Sair</button>
            </form>
        </div>
    </div>
</header>
