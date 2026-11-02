<x-layouts.app titulo="Alterar senha">
    <div class="max-w-md rounded-card bg-superficie p-6 shadow-suave">
        <form method="POST" action="{{ route('senha.update') }}">
            @csrf
            @method('PUT')

            <x-campo nome="senha_atual" rotulo="Senha atual" tipo="password" required autocomplete="current-password" />
            <x-campo nome="password" rotulo="Nova senha" tipo="password" required autocomplete="new-password" />
            <x-campo nome="password_confirmation" rotulo="Repita a nova senha" tipo="password" required autocomplete="new-password" />
            <x-campo nome="codigo" rotulo="Código do aplicativo autenticador" autocomplete="one-time-code" required />

            <p class="mb-4 text-base text-texto-secundario">No mínimo 8 caracteres, com pelo menos uma letra maiúscula e um caractere especial.</p>

            <x-botao>Salvar nova senha</x-botao>
        </form>

        <p class="mt-6 text-center text-base">
            <a href="{{ route('seguranca') }}" class="text-acento-forte hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar</a>
        </p>
    </div>
</x-layouts.app>
