<x-layouts.convidado titulo="Ative a verificação em duas etapas">
    <ol class="mb-6 list-decimal space-y-2 pl-5 text-base text-texto">
        <li>Instale o Google Authenticator (ou outro aplicativo autenticador) no celular.</li>
        <li>No aplicativo, toque em <strong>+</strong> e leia o QR Code abaixo.</li>
        <li>Digite o código de 6 dígitos que aparecer no aplicativo.</li>
    </ol>

    <div class="mb-4 flex justify-center rounded-card bg-superficie">
        {!! $qrCode !!}
    </div>

    <p class="mb-6 text-center text-base text-texto-secundario">
        Não consegue ler o QR Code? Digite esta chave no aplicativo:<br>
        <span class="font-mono text-base tracking-wider text-titulo">{{ $segredo }}</span>
    </p>

    <form method="POST" action="{{ route('dois-fatores.ativar') }}">
        @csrf

        <x-campo nome="codigo" rotulo="Código do aplicativo" inputmode="numeric" autocomplete="one-time-code" required autofocus />

        <x-botao>Ativar</x-botao>
    </form>

    <x-sair />
</x-layouts.convidado>
