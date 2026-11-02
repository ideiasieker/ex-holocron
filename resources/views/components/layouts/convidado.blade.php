@props(['titulo'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $titulo }} · {{ config('app.name') }}</title>

        @include('partials.fonte')
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-areia p-6 font-sans text-titulo antialiased">
        <main class="w-full max-w-sm">
            <div class="rounded-card bg-superficie p-8 shadow-suave">
                {{-- Logo para fundo claro, usada sem alteração (especificação 4.3). --}}
                <a href="{{ url('/') }}" title="Holocron" class="mb-8 block">
                    <img src="{{ asset('images/logo-holocron-claro.png') }}" alt="Holocron · Djuric Advocacia" class="mx-auto h-16 w-auto">
                </a>

                <h1 class="mb-6 text-lg font-semibold">{{ $titulo }}</h1>

                @if (session('status'))
                    <p class="mb-4 rounded-pill bg-acento/15 px-4 py-3 text-base text-acento-forte" role="status">
                        {{ session('status') }}
                    </p>
                @endif

                {{ $slot }}
            </div>
        </main>
    </body>
</html>
