@props(['titulo'])

{{-- Layout provisório: a sidebar e a topbar definitivas entram no bloco D. --}}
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
    <body class="min-h-screen bg-neutral-100 font-sans text-neutral-900 antialiased">
        <nav class="flex flex-wrap items-center gap-2 bg-black px-6 py-3 text-sm">
            <a href="{{ route('inicio') }}" class="mr-4 font-semibold text-white">Holocron</a>
            <a href="{{ route('inicio') }}" class="rounded-[9px] px-3 py-1 text-neutral-300 hover:bg-white/10">Início</a>
            <a href="{{ route('seguranca') }}" class="rounded-[9px] px-3 py-1 text-neutral-300 hover:bg-white/10">Segurança da conta</a>
            @can('administrar-usuarios')
                <a href="{{ route('usuarios.index') }}" class="rounded-[9px] px-3 py-1 text-neutral-300 hover:bg-white/10">Usuários</a>
            @endcan
            <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                @csrf
                <button type="submit" class="rounded-[9px] px-3 py-1 text-neutral-300 hover:bg-white/10">Sair</button>
            </form>
        </nav>

        <main class="mx-auto max-w-5xl p-6">
            <h1 class="mb-6 text-xl font-semibold">{{ $titulo }}</h1>

            @if (session('status'))
                <p class="mb-6 rounded-[9px] bg-[#A8A254]/15 px-4 py-3 text-sm text-[#6F6A32]" role="status">
                    {{ session('status') }}
                </p>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
