<x-layouts.convidado titulo="Nova senha">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <x-campo nome="email" rotulo="E-mail" tipo="email" :value="$email" required autocomplete="username" />
        <x-campo nome="password" rotulo="Nova senha" tipo="password" required autofocus autocomplete="new-password" />
        <x-campo nome="password_confirmation" rotulo="Repita a nova senha" tipo="password" required autocomplete="new-password" />
        <x-campo nome="codigo" rotulo="Código do aplicativo autenticador" autocomplete="one-time-code" />
        <p class="-mt-3 mb-4 text-xs text-neutral-500">Obrigatório se a verificação em duas etapas já estiver ativa. Sem o celular, use um código de recuperação.</p>

        <p class="mb-4 text-xs text-neutral-500">No mínimo 8 caracteres, com pelo menos uma letra maiúscula e um caractere especial.</p>

        <x-botao>Salvar nova senha</x-botao>
    </form>
</x-layouts.convidado>
