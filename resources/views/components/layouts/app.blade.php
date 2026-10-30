@props(['titulo'])

@php
    $grupos = \App\Support\Menu::paraUsuario(auth()->user());
    $estadoInicial = collect($grupos)
        ->reject(fn (array $grupo): bool => $grupo['estado'] === 'unico' || $grupo['coluna_secundaria'])
        ->mapWithKeys(fn (array $grupo): array => [$grupo['chave'] => $grupo['estado'] === 'aberto'])
        ->all();
    $urlAtual = url()->current();
    $logo = file_exists(public_path('images/logo-holocron.png')) ? asset('images/logo-holocron.png') : null;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $titulo }} · {{ config('app.name') }}</title>

        @fonts
        @include('partials.reverb')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="min-h-screen bg-areia-clara font-sans text-base text-texto antialiased"
        x-data="menuLateral(@js($estadoInicial))"
        @keydown.escape.window="fecharColuna(); menuMovel = false"
    >
        {{-- Fundo escuro do menu no celular --}}
        <div x-cloak x-show="menuMovel" x-transition.opacity class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="menuMovel = false"></div>

        {{-- Sidebar preta fixa --}}
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-sidebar transition-transform lg:translate-x-0"
            :class="menuMovel && 'translate-x-0'"
        >
            <a href="{{ route('inicio') }}" class="flex h-20 shrink-0 items-center px-6">
                @if ($logo)
                    <img src="{{ $logo }}" alt="Holocron" class="h-12 w-auto">
                @else
                    <span class="leading-tight">
                        <span class="block text-xl font-semibold tracking-wide text-white">Holocron</span>
                        <span class="block text-[10px] font-medium uppercase tracking-[0.3em] text-acento-texto">Djuric Advocacia</span>
                    </span>
                @endif
            </a>

            <nav class="flex-1 overflow-y-auto px-3 pb-6 text-[15px]" aria-label="Menu principal">
                <a
                    href="{{ route('inicio') }}"
                    @class([
                        'mb-1 flex h-9 items-center gap-3 rounded-pill px-3',
                        'bg-acento font-medium text-black' => request()->routeIs('inicio'),
                        'text-neutral-300 hover:bg-white/10 hover:text-white' => ! request()->routeIs('inicio'),
                    ])
                >
                    <x-icone nome="inicio" />
                    Início
                </a>

                @foreach ($grupos as $grupo)
                    @php
                        $grupoAtivo = collect($grupo['itens'])->contains(fn (array $item): bool => $item['url'] === $urlAtual);
                    @endphp

                    @if ($grupo['estado'] === 'unico')
                        @php($item = $grupo['itens'][0])
                        <a
                            href="{{ $item['url'] }}"
                            @class([
                                'mb-1 flex h-9 items-center gap-3 rounded-pill px-3',
                                'bg-acento font-medium text-black' => $grupoAtivo,
                                'text-neutral-300 hover:bg-white/10 hover:text-white' => ! $grupoAtivo,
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
                                'text-white' => $grupoAtivo,
                                'text-neutral-300 hover:bg-white/10 hover:text-white' => ! $grupoAtivo,
                            ])
                            :class="coluna === '{{ $grupo['chave'] }}' && 'bg-white/10 text-white'"
                        >
                            <x-icone :nome="$grupo['icone']" />
                            <span class="flex-1">{{ $grupo['rotulo'] }}</span>
                            <x-icone nome="seta" class="size-4 text-neutral-500" />
                        </button>
                    @else
                        <button
                            type="button"
                            @click="alternar('{{ $grupo['chave'] }}')"
                            :aria-expanded="aberto('{{ $grupo['chave'] }}')"
                            @class([
                                'mb-1 flex h-9 w-full items-center gap-3 rounded-pill px-3 text-left',
                                'text-white' => $grupoAtivo,
                                'text-neutral-300 hover:bg-white/10 hover:text-white' => ! $grupoAtivo,
                            ])
                        >
                            <x-icone :nome="$grupo['icone']" />
                            <span class="flex-1">{{ $grupo['rotulo'] }}</span>
                            <x-icone nome="seta" class="size-4 text-neutral-500 transition-transform" ::class="aberto('{{ $grupo['chave'] }}') && 'rotate-90'" />
                        </button>

                        <ul x-show="aberto('{{ $grupo['chave'] }}')" @if ($grupo['estado'] !== 'aberto') x-cloak @endif class="mb-2 space-y-0.5 pl-8">
                            @foreach ($grupo['itens'] as $item)
                                <li>
                                    <a
                                        href="{{ $item['url'] }}"
                                        @class([
                                            'flex h-8 items-center rounded-pill px-3',
                                            'bg-acento font-medium text-black' => $item['url'] === $urlAtual,
                                            'text-neutral-400 hover:bg-white/10 hover:text-white' => $item['url'] !== $urlAtual,
                                        ])
                                    >{{ $item['rotulo'] }}</a>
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
                class="fixed inset-y-0 left-0 z-40 w-72 overflow-y-auto bg-superficie p-6 shadow-suave lg:left-64"
                aria-label="{{ $grupo['rotulo'] }}"
            >
                <div class="mb-6 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-titulo">{{ $grupo['rotulo'] }}</h2>
                    <button type="button" @click="fecharColuna()" class="rounded-pill p-1 text-texto-secundario hover:bg-areia-clara" aria-label="Fechar">
                        <x-icone nome="fechar" />
                    </button>
                </div>

                <ul class="space-y-1 text-[15px]">
                    @foreach ($grupo['itens'] as $item)
                        <li>
                            <a
                                href="{{ $item['url'] }}"
                                @class([
                                    'block rounded-pill px-3 py-2',
                                    'bg-acento-suave font-medium text-titulo' => $item['url'] === $urlAtual,
                                    'hover:bg-areia-clara' => $item['url'] !== $urlAtual,
                                ])
                            >
                                {{ $item['rotulo'] }}
                                @if ($item['filhos'] !== [])
                                    <span class="mt-0.5 block text-sm text-texto-suave">{{ implode(' · ', $item['filhos']) }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <div class="lg:pl-64">
            {{-- Topbar: busca global e cronômetro entram no D2 --}}
            <header class="sticky top-0 z-20 flex h-16 items-center gap-4 bg-areia-clara/90 px-6 backdrop-blur">
                <button type="button" class="rounded-pill p-2 text-titulo hover:bg-areia lg:hidden" @click="menuMovel = true" aria-label="Abrir menu">
                    <x-icone nome="menu" />
                </button>

                <div class="flex-1"></div>

                <div class="relative" x-data="{ aberto: false }" @click.outside="aberto = false">
                    <button type="button" @click="aberto = ! aberto" class="flex items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia" :aria-expanded="aberto">
                        <span class="flex size-8 items-center justify-center rounded-full bg-acento text-sm font-semibold text-black">
                            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <span class="hidden text-left text-sm sm:block">
                            <span class="block font-medium text-titulo">{{ auth()->user()->name }}</span>
                            <span class="block text-texto-secundario">{{ auth()->user()->perfil->rotulo() }}</span>
                        </span>
                    </button>

                    <div x-cloak x-show="aberto" x-transition.opacity class="absolute right-0 mt-2 w-56 rounded-card bg-superficie p-2 text-sm shadow-suave">
                        <a href="{{ route('seguranca') }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Segurança da conta</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full rounded-pill px-3 py-2 text-left hover:bg-areia-clara">Sair</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="px-6 pb-10">
                <h1 class="mb-6 text-2xl font-semibold text-titulo">{{ $titulo }}</h1>

                @if (session('status'))
                    <p class="mb-6 rounded-pill bg-acento-suave px-4 py-3 text-sm text-acento-forte" role="status">
                        {{ session('status') }}
                    </p>
                @endif

                {{ $slot }}
            </main>
        </div>
    </body>
</html>
