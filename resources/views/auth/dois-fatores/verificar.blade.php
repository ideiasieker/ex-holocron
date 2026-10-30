<x-layouts.convidado titulo="Verificação em duas etapas">
    <p class="mb-4 text-sm text-neutral-600">
        Digite o código de 6 dígitos do aplicativo autenticador. Sem o celular, use um código de recuperação.
    </p>

    <form method="POST" action="{{ route('dois-fatores.confirmar') }}">
        @csrf

        <x-campo nome="codigo" rotulo="Código" autocomplete="one-time-code" required autofocus />

        <label class="mb-4 flex items-center gap-2 text-sm">
            <input type="checkbox" name="confiar_navegador" value="1" class="size-4 accent-[#8A8444]">
            Confiar neste navegador por {{ $diasConfianca }} dias
        </label>

        <x-botao>Confirmar</x-botao>
    </form>

    <x-sair />
</x-layouts.convidado>
