<x-layouts.convidado titulo="Esqueci a senha">
    <p class="mb-4 text-base text-texto">
        Informe o seu e-mail. Se ele estiver cadastrado, você vai receber um link para criar uma nova senha.
    </p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <x-campo nome="email" rotulo="E-mail" tipo="email" required autofocus autocomplete="username" />

        <x-botao>Enviar link</x-botao>
    </form>

    <p class="mt-6 text-center text-base">
        <a href="{{ route('login') }}" class="text-acento-forte hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar para a entrada</a>
    </p>
</x-layouts.convidado>
