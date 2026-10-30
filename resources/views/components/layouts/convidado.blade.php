@props(['titulo'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $titulo }} · {{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-black p-6 font-sans text-neutral-900 antialiased">
        <main class="w-full max-w-sm">
            <p class="mb-8 text-center text-2xl font-semibold tracking-wide text-white">
                Holocron
                <span class="mt-1 block text-xs font-medium uppercase tracking-[0.3em] text-[#8A8444]">Djuric Advocacia</span>
            </p>

            <div class="rounded-[14px] bg-white p-8">
                <h1 class="mb-6 text-lg font-semibold">{{ $titulo }}</h1>

                @if (session('status'))
                    <p class="mb-4 rounded-[9px] bg-[#A8A254]/15 px-4 py-3 text-sm text-[#6F6A32]" role="status">
                        {{ session('status') }}
                    </p>
                @endif

                {{ $slot }}
            </div>
        </main>
    </body>
</html>
