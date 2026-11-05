@props(['titulo', 'semTitulo' => false])

@php
    // Modo embed: a tela aparece dentro do widget de mensagens, sem menu nem topbar.
    $embed = request()->boolean('embed');
    $grupos = \App\Support\Menu::paraUsuario(auth()->user());
    $estadoInicial = collect($grupos)
        ->reject(fn (array $grupo): bool => $grupo['estado'] === 'unico' || $grupo['coluna_secundaria'])
        ->mapWithKeys(fn (array $grupo): array => [$grupo['chave'] => $grupo['estado'] === 'aberto'])
        ->all();
    $urlAtual = url()->current();
    // Item ativo também nas páginas internas (ex.: /contatos/123 ativa Contatos).
    $itemAtivo = fn (array $item): bool => $urlAtual === $item['url'] || str_starts_with($urlAtual, $item['url'].'/');
    // Versão para fundo escuro, se existir; senão, a versão recebida (fundo claro).
    $logo = asset(file_exists(public_path('images/logo-holocron.png')) ? 'images/logo-holocron.png' : 'images/logo-holocron-claro.png');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-tema="{{ \App\Support\TemaVisual::temaDoUsuario(auth()->user()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $titulo }} · {{ config('app.name') }}</title>

        @include('partials.fonte')
        @fonts
        @include('partials.reverb')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {{-- Cores personalizadas do usuário (Configurações › Aparência). Vazio no tema atual. --}}
        @if ($corPersonalizada = \App\Support\TemaVisual::css(auth()->user()))
            <style>{!! $corPersonalizada !!}</style>
        @endif
        {{-- Cores por item, definidas pelo administrador para o tema Dashboard (Configurações › Aparência). --}}
        @if ($corDosItens = \App\Support\ItensPersonalizaveis::css(\App\Support\TemaVisual::temaDoUsuario(auth()->user())))
            <style>{!! $corDosItens !!}</style>
        @endif
    </head>
    <body
        class="min-h-screen bg-pagina font-sans text-base text-texto antialiased"
        x-data="menuLateral(@js($estadoInicial))"
        @keydown.escape.window="fecharColuna(); menuMovel = false"
    >
        {{-- Fundo escuro do menu no celular --}}
        <div x-cloak x-show="menuMovel" x-transition.opacity class="fixed inset-0 z-30 bg-areia/70 backdrop-blur-sm lg:hidden" @click="menuMovel = false"></div>

        {{-- Sidebar preta fixa (fora do modo embed, usado no widget de mensagens) --}}
        @unless ($embed)
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-superficie transition-transform print:hidden lg:translate-x-0"
            :class="menuMovel && 'translate-x-0'"
        >
            <a href="{{ route('inicio') }}" class="flex h-24 shrink-0 items-center px-5" title="Ir para o Início">
                <img src="{{ $logo }}" alt="Holocron · Djuric Advocacia" class="h-auto max-h-16 w-full object-contain object-left">
            </a>


            <nav class="flex-1 overflow-y-auto px-3 pb-6 text-base" aria-label="Menu principal">
                <a
                    href="{{ route('inicio') }}"
                    @class([
                        'mb-1 flex h-9 items-center gap-3 rounded-pill px-3',
                        'bg-acento font-medium text-black' => request()->routeIs('inicio'),
                        'font-medium text-texto hover:bg-areia-clara hover:text-titulo' => ! request()->routeIs('inicio'),
                    ])
                >
                    <x-icone nome="inicio" />
                    Início
                </a>

                @foreach ($grupos as $grupo)
                    @php
                        $grupoAtivo = collect($grupo['itens'])->contains(fn (array $item): bool => $itemAtivo($item));
                    @endphp

                    @if ($grupo['estado'] === 'unico')
                        @php($item = $grupo['itens'][0])
                        <a
                            href="{{ $item['url'] }}"
                            @class([
                                'mb-1 flex h-9 items-center gap-3 rounded-pill px-3',
                                'bg-acento font-medium text-black' => $grupoAtivo,
                                'font-medium text-texto hover:bg-areia-clara hover:text-titulo' => ! $grupoAtivo,
                            ])
                        >
                            <x-icone :nome="$grupo['icone']" />
                            {{ $grupo['rotulo'] }}
                        </a>
                    @elseif ($grupo['coluna_secundaria'])
                        <button
                            type="button"
                            @click="alternarColuna('{{ $grupo['chave'] }}')"
                            :aria-expanded="coluna === '{{ $grupo['chave'] }}'"
                            @class([
                                'mb-1 flex h-9 w-full items-center gap-3 rounded-pill px-3 text-left',
                                'font-medium text-titulo' => $grupoAtivo,
                                'font-medium text-texto hover:bg-areia-clara hover:text-titulo' => ! $grupoAtivo,
                            ])
                            :class="coluna === '{{ $grupo['chave'] }}' && 'bg-areia-clara text-titulo'"
                        >
                            <x-icone :nome="$grupo['icone']" />
                            <span class="flex-1">{{ $grupo['rotulo'] }}</span>
                            <x-icone nome="seta" class="size-4 text-texto-suave" />
                        </button>
                    @else
                        <button
                            type="button"
                            @click="alternar('{{ $grupo['chave'] }}')"
                            :aria-expanded="aberto('{{ $grupo['chave'] }}')"
                            @class([
                                'mb-1 flex h-9 w-full items-center gap-3 rounded-pill px-3 text-left',
                                'font-medium text-titulo' => $grupoAtivo,
                                'font-medium text-texto hover:bg-areia-clara hover:text-titulo' => ! $grupoAtivo,
                            ])
                        >
                            <x-icone :nome="$grupo['icone']" />
                            <span class="flex-1">{{ $grupo['rotulo'] }}</span>
                            <x-icone nome="seta" class="size-4 text-texto-suave transition-transform" ::class="aberto('{{ $grupo['chave'] }}') && 'rotate-90'" />
                        </button>

                        <ul x-show="aberto('{{ $grupo['chave'] }}')" @if ($grupo['estado'] !== 'aberto') x-cloak @endif class="mb-2 space-y-0.5 pl-8">
                            @foreach ($grupo['itens'] as $item)
                                <li>
                                    <a
                                        href="{{ $item['url'] }}"
                                        @class([
                                            'flex h-8 items-center rounded-pill px-3',
                                            'bg-acento font-medium text-black' => $itemAtivo($item),
                                            'font-medium text-texto-secundario hover:bg-areia-clara hover:text-titulo' => ! $itemAtivo($item),
                                        ])
                                    >
                                        <x-icone :nome="$item['icone']" class="mr-2 size-4 shrink-0" />
                                        {{ $item['rotulo'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </nav>
        </aside>

        {{-- Coluna secundária: Relatórios e Configurações --}}
        @foreach (collect($grupos)->where('coluna_secundaria', true) as $grupo)
            <section
                x-cloak
                x-show="coluna === '{{ $grupo['chave'] }}'"
                x-transition.opacity
                @click.outside="if (! $event.target.closest('aside')) fecharColuna()"
                class="fixed inset-y-0 left-0 z-40 w-72 overflow-y-auto bg-superficie p-6 shadow-suave lg:left-72"
                aria-label="{{ $grupo['rotulo'] }}"
            >
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-titulo">{{ $grupo['rotulo'] }}</h2>
                    <button type="button" @click="fecharColuna()" class="rounded-pill p-1 text-texto-secundario hover:bg-areia-clara" aria-label="Fechar">
                        <x-icone nome="fechar" />
                    </button>
                </div>

                <ul class="space-y-1 text-base">
                    @foreach ($grupo['itens'] as $item)
                        <li>
                            <a
                                href="{{ $item['url'] }}"
                                @class([
                                    'block rounded-pill px-3 py-2',
                                    'bg-acento-suave font-medium text-titulo' => $itemAtivo($item),
                                    'hover:bg-areia-clara' => ! $itemAtivo($item),
                                ])
                            >
                                <span class="flex items-center gap-2">
                                    <x-icone :nome="$item['icone']" class="size-4" />
                                    {{ $item['rotulo'] }}
                                </span>
                                @if ($item['filhos'] !== [])
                                    <ul class="mt-1 space-y-0.5 pl-6 text-base text-texto-suave">
                                        @foreach ($item['filhos'] as $filho)
                                            <li class="flex items-center gap-2">
                                                <x-icone :nome="$filho['icone']" class="size-3.5" />
                                                {{ $filho['rotulo'] }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
        @endunless

        <div @class(['print:pl-0', 'lg:pl-72' => ! $embed])>
            @unless ($embed)
                <x-topbar />
            @endunless

            {{-- Início não tem cabeçalho com título: o conteúdo começa com um respiro abaixo da topbar. --}}
            <main @class(['px-6 pb-10', 'pt-6' => request()->routeIs('inicio') || $semTitulo])>
                {{-- Cabeçalho: título e, opcionalmente, ações ao lado (slot "acoes"). --}}
                @unless ($embed || $semTitulo || request()->routeIs('inicio'))
                    @isset($direita)
                        {{-- Título à esquerda; botões (slot "direita") à direita, na mesma linha. --}}
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
                            <h1 class="text-2xl font-semibold text-titulo">{{ $titulo }}</h1>
                            <div class="flex flex-wrap items-center gap-2">{{ $direita }}</div>
                        </div>
                    @else
                    {{-- Título numa linha; as ações (slot "acoes") na linha de baixo. --}}
                    <div class="mb-6">
                        <h1 class="text-2xl font-semibold text-titulo">{{ $titulo }}</h1>
                        @isset($acoes)
                            <div class="mt-3 flex flex-wrap items-center gap-2">{{ $acoes }}</div>
                        @endisset
                    </div>
                    @endisset
                @elseif (isset($acoes))
                    {{-- Janela (lightbox) ou widget: mostra o título e, abaixo, as ações. --}}
                    <div class="mb-6">
                        <h1 class="text-2xl font-semibold text-titulo">{{ $titulo }}</h1>
                        <div class="mt-3 flex flex-wrap items-center gap-2">{{ $acoes }}</div>
                    </div>
                @endunless

                @if (session('status'))
                    <p class="mb-6 rounded-pill bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">
                        {{ session('status') }}
                    </p>
                @endif

                @if (session('erro_meet'))
                    <p class="mb-6 rounded-pill bg-superficie px-4 py-3 text-base text-red-700 ring-1 ring-red-200" role="alert">
                        Atendimento salvo, mas o link do Meet não foi criado: {{ session('erro_meet') }}
                    </p>
                @endif

                {{ $slot }}
            </main>
        </div>
        @unless ($embed)
            <x-mensagens-flutuante />
            <x-lightbox />
        @endunless
    </body>
</html>
