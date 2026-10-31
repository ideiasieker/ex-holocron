<x-layouts.app titulo="Notificações">
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notificacoes.lidas') }}" class="mb-4">
            @csrf
            <button type="submit" class="rounded-pill bg-superficie px-4 py-2 text-sm text-acento-forte shadow-suave hover:bg-acento-suave">Marcar todas como lidas</button>
        </form>
    @endif

    <div class="space-y-2">
        @forelse ($notificacoes as $notificacao)
            <article @class(['rounded-card p-4 shadow-suave', 'bg-acento-suave' => $notificacao->read_at === null, 'bg-superficie' => $notificacao->read_at !== null])>
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    @if (! empty($notificacao->data['url']))
                        <a href="{{ $notificacao->data['url'] }}" class="font-medium text-titulo hover:underline">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</a>
                    @else
                        <p class="font-medium text-titulo">{{ $notificacao->data['titulo'] ?? 'Aviso' }}</p>
                    @endif
                    <p class="text-xs text-texto-suave">{{ $notificacao->created_at->format('d/m/Y H:i') }}</p>
                </div>
                <p class="mt-1 text-sm text-texto">{{ $notificacao->data['mensagem'] ?? '' }}</p>
            </article>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma notificação.</p>
        @endforelse
    </div>

    <div class="mt-6">{{ $notificacoes->links() }}</div>
</x-layouts.app>
