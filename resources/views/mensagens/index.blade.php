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
        {{-- No float (modo embed) não há exportação. --}}
        @unless (request()->boolean('embed'))
            <div class="ml-auto"><x-exportar /></div>
        @endunless
    </div>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        {{-- No widget flutuante só aparecem as mensagens internas: as abas ficam de fora. --}}
        @unless (request()->boolean('embed'))
            @foreach (['internas' => 'Mensagens internas', 'email' => 'E-mail'] as $chave => $rotulo)
                <a href="{{ route('mensagens.index', ['aba' => $chave]) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === $chave, 'bg-superficie hover:bg-acento-suave' => $aba !== $chave])>{{ $rotulo }}</a>
            @endforeach
        @endunless
        <a data-personalizavel="mensagens.botao_novo" href="{{ route('mensagens.create') }}" class="ml-auto rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">+ Nova mensagem</a>
    </div>


    @if ($secoes !== null)
        {{-- Mensagens internas agrupadas: uma linha por pessoa e uma por grupo. Cada linha abre a conversa. --}}
        @foreach (['pessoas' => 'Pessoas', 'grupos' => 'Grupos'] as $chaveSecao => $tituloSecao)
            <section class="mb-4 rounded-card bg-superficie p-4 shadow-suave">
                <h2 class="mb-2 px-1 text-base font-semibold text-titulo">{{ $tituloSecao }} <span class="font-normal text-texto-secundario">({{ count($secoes[$chaveSecao]) }})</span></h2>
                <ul class="divide-y divide-borda text-base">
                    @forelse ($secoes[$chaveSecao] as $linha)
                        <li>
                            <a href="{{ $linha['url'] }}" @class(['flex flex-wrap items-center gap-3 px-3 py-2 hover:bg-areia-clara', 'font-semibold text-titulo' => $linha['nao_lida']])>
                                <span class="w-56 truncate">{{ $linha['nomes'] ?: '—' }}</span>
                                @unless (request()->boolean('embed'))
                                <span class="min-w-64 flex-1 truncate">{{ $linha['conversa']->assunto }} <span class="font-normal text-texto-secundario">— {{ \Illuminate\Support\Str::limit($linha['conversa']->corpo, 80) }}</span></span>
                                @if ($linha['nao_lida'])<span class="rounded-pill bg-acento px-2 text-base font-semibold text-titulo">Nova</span>@endif
                                <span class="w-28 text-right text-base font-normal text-texto-secundario">{{ \Illuminate\Support\Carbon::parse($linha['conversa']->respostas_max_created_at ?? $linha['conversa']->created_at)->format('d/m H:i') }}</span>
                                @endunless
                            </a>
                        </li>
                    @empty
                        <li class="px-3 py-2 text-texto-suave">Nenhuma conversa.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    @else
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
    @endif
</x-layouts.app>
