<x-layouts.app titulo="Mensagens">
    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        @foreach (['recebidas' => 'Recebidas', 'enviadas' => 'Enviadas', ...($admin ? ['todas' => 'Todas (administrador)'] : [])] as $chave => $rotulo)
            <a href="{{ route('mensagens.index', ['aba' => $chave]) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === $chave, 'bg-superficie hover:bg-acento-suave' => $aba !== $chave])>{{ $rotulo }}</a>
        @endforeach
        <span class="rounded-pill bg-superficie px-4 py-2 text-texto-suave" title="Entra na Fase 4 (integrações)">Webmail (em breve)</span>
        <a href="{{ route('mensagens.create') }}" class="ml-auto rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">+ Nova mensagem</a>
    </div>

    <section class="rounded-card bg-superficie p-4 shadow-suave">
        <ul class="space-y-1 text-sm">
            @forelse ($conversas as $conversa)
                <li>
                    <a href="{{ route('mensagens.show', $conversa) }}" @class(['flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara', 'bg-acento-suave font-semibold text-titulo' => $naoLidas->has($conversa->id)])>
                        <span class="w-40 truncate">{{ $conversa->remetente->name }}</span>
                        <span class="min-w-64 flex-1 truncate">{{ $conversa->assunto }} <span class="font-normal text-texto-secundario">— {{ \Illuminate\Support\Str::limit($conversa->corpo, 80) }}</span></span>
                        @if ($conversa->processo)<span class="rounded-pill bg-acento-suave px-2 text-xs font-normal">{{ $conversa->processo->numeroCnjFormatado() }}</span>@endif
                        <span class="w-28 text-right text-xs font-normal text-texto-secundario">{{ \Illuminate\Support\Carbon::parse($conversa->respostas_max_created_at ?? $conversa->created_at)->format('d/m H:i') }}</span>
                    </a>
                </li>
            @empty
                <li class="px-3 text-texto-suave">Nenhuma mensagem.</li>
            @endforelse
        </ul>
        <div class="mt-4">{{ $conversas->links() }}</div>
    </section>
</x-layouts.app>
