<x-layouts.convidado titulo="Entrar">
    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <x-campo nome="email" rotulo="E-mail" tipo="email" required autofocus autocomplete="username" />
        <x-campo nome="password" rotulo="Senha" tipo="password" required autocomplete="current-password" />

        <x-botao>Entrar</x-botao>
    </form>

    <p class="mt-6 text-center text-base">
        <a href="{{ route('password.request') }}" class="text-acento-forte hover:underline">Esqueci a senha</a>
    </p>
</x-layouts.convidado>
