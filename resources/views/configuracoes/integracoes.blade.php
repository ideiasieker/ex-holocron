<x-layouts.app titulo="Integrações">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a href="{{ route('configuracoes.onedrive.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">OneDrive</h2>
            <p class="text-sm text-texto-secundario">Conta do escritório, pasta raiz e pastas das áreas. Os arquivos ficam só no OneDrive.</p>
        </a>
        <a href="{{ route('configuracoes.integracoes.oabs.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">OABs monitoradas</h2>
            <p class="text-sm text-texto-secundario">Advogados e sociedades pesquisados nas publicações, e quem recebe cada uma.</p>
        </a>
        <a href="{{ route('configuracoes.caixas-email.index') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">E-mail</h2>
            <p class="text-sm text-texto-secundario">Caixas da Hostinger e os aliases de cada usuário, para receber e-mails em Mensagens.</p>
        </a>
        {{-- TEMPORÁRIO: remover após a conferência das ligações do Astrea. --}}
        <a href="{{ route('configuracoes.astrea-ligacoes.download') }}" class="rounded-card bg-superficie p-6 shadow-suave hover:bg-acento-suave">
            <h2 class="mb-1 font-semibold text-titulo">Baixar ligações do Astrea (temporário)</h2>
            <p class="text-sm text-texto-secundario">Gera o JSON para conferência com os CSVs. Só administradores. O arquivo é apagado do servidor após o download.</p>
        </a>
        <div class="rounded-card bg-superficie p-6 opacity-70 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Conta Google e Inteligência Artificial</h2>
            <p class="text-sm text-texto-secundario">Na Fase 4.</p>
        </div>
    </div>
</x-layouts.app>
