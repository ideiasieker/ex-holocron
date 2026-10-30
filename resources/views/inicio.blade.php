{{-- Página provisória: o layout com sidebar e topbar entra no bloco D. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>Início · {{ config('app.name') }}</title>

        @fonts
        @include('partials.reverb')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-neutral-100 p-8 font-sans text-neutral-900 antialiased">
        <div class="mx-auto max-w-xl rounded-[14px] bg-white p-8">
            <h1 class="text-lg font-semibold">Olá, {{ auth()->user()->name }}.</h1>
            <p class="mt-2 text-sm text-neutral-600">Você entrou no Holocron. O painel completo chega nas próximas etapas.</p>

            <p class="mt-4 text-sm"><a href="{{ route('senha.edit') }}" class="text-[#6F6A32] hover:underline">Alterar senha</a></p>

            <form method="POST" action="{{ route('logout') }}" class="mt-6">
                @csrf
                <button type="submit" class="rounded-[9px] bg-black px-4 py-2 text-sm font-semibold text-white">Sair</button>
            </form>
        </div>
    </body>
</html>
