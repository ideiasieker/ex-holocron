<x-layouts.convidado titulo="Nova senha">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <x-campo nome="email" rotulo="E-mail" tipo="email" :value="$email" required autocomplete="username" />
        <x-campo nome="password" rotulo="Nova senha" tipo="password" required autofocus autocomplete="new-password" />
        <x-campo nome="password_confirmation" rotulo="Repita a nova senha" tipo="password" required autocomplete="new-password" />

        <p class="mb-4 text-base text-texto-secundario">No mínimo 8 caracteres, com pelo menos uma letra maiúscula e um caractere especial.</p>

        <x-botao>Salvar nova senha</x-botao>
    </form>
</x-layouts.convidado>
