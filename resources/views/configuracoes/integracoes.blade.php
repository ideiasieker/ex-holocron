<x-layouts.app titulo="Integrações">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('configuracoes.onedrive.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">OneDrive</h2>
            <p class="text-base text-texto-secundario">Conta do escritório, pasta raiz e pastas das áreas. Os arquivos ficam só no OneDrive.</p>
        </a>
        <a href="{{ route('configuracoes.integracoes.oabs.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">OABs monitoradas</h2>
            <p class="text-base text-texto-secundario">Advogados e sociedades pesquisados nas publicações, e quem recebe cada uma.</p>
        </a>
        <a href="{{ route('configuracoes.caixas-email.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">E-mail</h2>
            <p class="text-base text-texto-secundario">Caixas da Hostinger e os aliases de cada usuário, para receber e-mails em Mensagens.</p>
        </a>
        <a href="{{ route('configuracoes.email-transacional.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">E-mail transacional</h2>
            <p class="text-base text-texto-secundario">Servidor de envio do escritório, para as cópias das notificações. Só administradores.</p>
        </a>
        <a href="{{ route('configuracoes.disparos.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">Disparos de e-mail</h2>
            <p class="text-base text-texto-secundario">Ligado, destinatários, antecedência e textos de cada tipo de e-mail automático. Só administradores.</p>
        </a>
        <a href="{{ route('configuracoes.correcoes-astrea.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">Correções do Astrea</h2>
            <p class="text-base text-texto-secundario">Envie o plano de correções, veja a prévia e aplique só o aprovado. Só administradores.</p>
        </a>
        @php($conexaoGoogle = \App\Models\ConexaoGoogle::atual())
        <div class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Conta Google (Drive e Meet)</h2>
            <p class="text-base text-texto-secundario">
                @if ($conexaoGoogle) Conectada: {{ $conexaoGoogle->conta_email }} @else Não conectada. @endif
            </p>
            <div class="mt-3 flex flex-wrap gap-2 text-base">
                <a href="{{ route('configuracoes.google.conectar') }}" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">{{ $conexaoGoogle ? 'Reconectar' : 'Conectar' }}</a>
                @if ($conexaoGoogle)
                    <form method="POST" action="{{ route('configuracoes.google.testar') }}">@csrf<button data-personalizavel="configuracoes.integracoes.botao_testar_drive" type="submit" class="rounded-pill bg-superficie px-4 py-2 ring-1 ring-acento hover:bg-acento-suave">Testar Drive</button></form>
                    <form method="POST" action="{{ route('configuracoes.google.backup') }}">@csrf<button data-personalizavel="configuracoes.integracoes.botao_fazer_backup_agora" type="submit" class="rounded-pill bg-superficie px-4 py-2 ring-1 ring-acento hover:bg-acento-suave">Fazer backup agora</button></form>
                    <form method="POST" action="{{ route('configuracoes.google.desconectar') }}">@csrf<button type="submit" class="rounded-pill px-4 py-2 text-red-700 hover:bg-superficie"><x-icone nome="sair" pequeno class="inline align-[-0.15em]" /> Desconectar</button></form>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
