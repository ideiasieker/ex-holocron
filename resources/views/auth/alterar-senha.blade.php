<x-layouts.convidado titulo="Alterar senha">
    <form method="POST" action="{{ route('senha.update') }}">
        @csrf
        @method('PUT')

        <x-campo nome="senha_atual" rotulo="Senha atual" tipo="password" required autocomplete="current-password" />
        <x-campo nome="password" rotulo="Nova senha" tipo="password" required autocomplete="new-password" />
        <x-campo nome="password_confirmation" rotulo="Repita a nova senha" tipo="password" required autocomplete="new-password" />
        <x-campo nome="codigo" rotulo="Código do aplicativo autenticador" autocomplete="one-time-code" required />

        <p class="mb-4 text-xs text-neutral-500">No mínimo 8 caracteres, com pelo menos uma letra maiúscula e um caractere especial.</p>

        <x-botao>Salvar nova senha</x-botao>
    </form>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('seguranca') }}" class="text-[#6F6A32] hover:underline">Voltar</a>
    </p>
</x-layouts.convidado>
