<x-layouts.app titulo="Financeiro">
    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif

    <section class="max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Pasta dos extratos e lançamentos</h2>
        <p class="mb-4 text-base text-texto-secundario">
            Os extratos mensais de cada caixa e a listagem de lançamentos do mês anterior são gerados automaticamente no dia 1º e salvos nesta pasta do OneDrive.
        </p>
        <dl class="mb-4 space-y-1 text-base">
            <div><dt class="inline text-texto-secundario">Pasta atual:</dt>
                <dd class="inline font-medium text-titulo">{{ $conexao?->financeiro_caminho ?? 'Não escolhida' }}</dd></div>
        </dl>
        @if ($conexao?->refresh_token)
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('configuracoes.onedrive.index', ['escolher' => 'financeiro']) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">
                    {{ $conexao->financeiro_item_id ? 'Trocar pasta' : 'Escolher pasta' }}
                </a>
                @if ($conexao->financeiro_item_id)
                    <form method="POST" action="{{ route('configuracoes.financeiro.arquivar') }}">
                        @csrf
                        <button type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave">Gerar agora (mês anterior)</button>
                    </form>
                @endif
            </div>
            @error('financeiro')<p class="mt-3 text-base text-red-700">{{ $message }}</p>@enderror
        @else
            <p class="text-base text-red-700">Conecte primeiro o OneDrive do escritório em Integrações › OneDrive.</p>
        @endif
    </section>
</x-layouts.app>
