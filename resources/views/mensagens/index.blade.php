<x-layouts.app titulo="Mensagens" sem-titulo>
    {{-- Busca e exportação no topo; abas e mensagens abaixo. --}}
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <form method="GET" action="{{ route('mensagens.index') }}" class="flex flex-1 flex-wrap items-center gap-2">
        <input type="hidden" name="aba" value="{{ $aba }}">
        <input name="q" type="search" value="{{ request('q') }}" placeholder="Buscar por assunto, texto ou remetente" aria-label="Buscar mensagens"
            class="min-w-64 flex-1 rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
        <button data-personalizavel="mensagens.lista.botao_buscar" type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button>
        @if (request('q'))
            <a href="{{ route('mensagens.index', ['aba' => $aba]) }}" class="rounded-pill px-3 py-2 text-base text-acento-forte hover:bg-acento-suave">Limpar</a>
        @endif
    </form>
        <div class="ml-auto"><x-exportar /></div>
    </div>
        {{-- No widget flutuante só aparecem as mensagens internas: as abas ficam de fora. --}}
        @unless (request()->boolean('embed'))
            @foreach (['internas' => 'Mensagens internas', 'email' => 'E-mail'] as $chave => $rotulo)
                <a href="{{ route('mensagens.index', ['aba' => $chave]) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === $chave, 'bg-superficie hover:bg-acento-suave' => $aba !== $chave])>{{ $rotulo }}</a>
            @endforeach
        @endunless
        <a data-personalizavel="mensagens.botao_novo" href="{{ route('mensagens.create') }}" class="ml-auto rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">+ Nova mensagem</a>
    </div>


    <section class="rounded-card bg-superficie p-4 shadow-suave">
        <ul class="space-y-1 text-base">
            @forelse ($conversas as $conversa)
                <li>
                    <a href="{{ route('mensagens.show', $conversa) }}" @class(['flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara', 'bg-acento-suave font-semibold text-titulo' => $naoLidas->has($conversa->id)])>
                        <span class="w-20 text-base font-medium {{ $conversa->remetente_id === auth()->id() ? 'text-texto-secundario' : 'text-acento-forte' }}">{{ $conversa->remetente_id === auth()->id() ? 'Enviada' : 'Recebida' }}</span>
                        <span class="w-40 truncate">{{ $conversa->remetente_id === auth()->id() ? $conversa->destinatarios->pluck('name')->implode(', ') : $conversa->remetente->name }}</span>
                        <span class="min-w-64 flex-1 truncate">{{ $conversa->assunto }} <span class="font-normal text-texto-secundario">— {{ \Illuminate\Support\Str::limit($conversa->corpo, 80) }}</span></span>
                        @if ($conversa->processo)<span class="rounded-pill bg-acento-suave px-2 text-base font-normal">{{ $conversa->processo->numeroCnjFormatado() }}</span>@endif
                        <span class="w-28 text-right text-base font-normal text-texto-secundario">{{ \Illuminate\Support\Carbon::parse($conversa->respostas_max_created_at ?? $conversa->created_at)->format('d/m H:i') }}</span>
                    </a>
                </li>
            @empty
                <li class="px-3 text-texto-suave">Nenhuma mensagem.</li>
            @endforelse
        </ul>
        <div class="mt-4">{{ $conversas->links() }}</div>
    </section>
</x-layouts.app>
