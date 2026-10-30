<x-layouts.convidado titulo="Esqueci a senha">
    <p class="mb-4 text-sm text-neutral-600">
        Informe o seu e-mail. Se ele estiver cadastrado, você vai receber um link para criar uma nova senha.
    </p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <x-campo nome="email" rotulo="E-mail" tipo="email" required autofocus autocomplete="username" />

        <x-botao>Enviar link</x-botao>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" class="text-[#6F6A32] hover:underline">Voltar para a entrada</a>
    </p>
</x-layouts.convidado>
