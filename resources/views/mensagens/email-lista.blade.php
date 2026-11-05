<x-layouts.app titulo="Mensagens" sem-titulo>
    {{-- Layout de webmail: pastas à esquerda, lista de e-mails no centro. Escrever fica sempre à vista. --}}
    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        @foreach (['internas' => 'Mensagens internas', 'email' => 'E-mail'] as $chave => $rotulo)
            <a href="{{ route('mensagens.index', ['aba' => $chave]) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === $chave, 'bg-superficie hover:bg-acento-suave' => $aba !== $chave])>{{ $rotulo }}</a>
        @endforeach
        <a data-personalizavel="mensagens.email_lista.botao_mensagem_interna" href="{{ route('mensagens.create') }}" class="ml-auto rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">+ Mensagem interna</a>
        @if ($aliases->isNotEmpty())
            <a data-personalizavel="mensagens.email_lista.botao_novo_e_mail" href="{{ route('mensagens.email.novo') }}" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">+ Escrever</a>
        @endif
    </div>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif

    <div class="grid gap-4 lg:grid-cols-[13rem_minmax(0,1fr)]">
        {{-- Pastas do e-mail. A Lixeira guarda o que foi arquivado ou excluído, com o motivo. --}}
        <nav class="flex flex-row flex-wrap gap-1 rounded-card bg-superficie p-3 text-base shadow-suave lg:flex-col" aria-label="Pastas de e-mail">
            @foreach (['recebidos' => 'Recebidos', 'enviados' => 'Enviados', 'lixeira' => 'Lixeira / arquivados'] as $chave => $rotulo)
                <a href="{{ route('mensagens.index', ['aba' => 'email', 'pasta' => $chave]) }}" @class(['rounded-pill px-3 py-2', 'bg-acento-suave font-semibold text-titulo' => $pasta === $chave, 'hover:bg-areia-clara' => $pasta !== $chave])>{{ $rotulo }}</a>
            @endforeach
        </nav>

        <section class="min-w-0 rounded-card bg-superficie shadow-suave">
            {{-- Barra da lista: busca, contagem e exportação. --}}
            <div class="flex flex-wrap items-center gap-3 border-b border-borda px-4 py-3 text-base">
                <form method="GET" action="{{ route('mensagens.index') }}" class="flex min-w-0 flex-1 items-center gap-2">
                    <input type="hidden" name="aba" value="email">
                    <input type="hidden" name="pasta" value="{{ $pasta }}">
                    <input name="q" type="search" value="{{ $filtros['q'] ?? '' }}" placeholder="Buscar e-mail" aria-label="Buscar e-mail" class="min-w-0 flex-1 rounded-pill bg-areia-clara px-3 py-2 outline-none focus:ring-2 focus:ring-acento-texto">
                    <button data-personalizavel="mensagens.email_lista.botao_filtrar" type="submit" class="rounded-pill bg-superficie px-4 py-2 ring-1 ring-acento hover:bg-acento-suave">Buscar</button>
                </form>
                <span class="text-texto-secundario">{{ $emails->total() }} {{ $emails->total() === 1 ? 'e-mail' : 'e-mails' }}{{ $admin ? ' (todas as caixas)' : '' }}</span>
                <x-exportar />
            </div>

            {{-- Filtros avançados: texto, período e conta (o administrador também filtra por usuário). --}}
            <details class="border-b border-borda px-4 py-3 text-base">
                <summary class="cursor-pointer text-texto-secundario">Filtros</summary>
                <form method="GET" action="{{ route('mensagens.index') }}" class="mt-3 flex flex-wrap items-end gap-2">
                    <input type="hidden" name="aba" value="email">
                    <input type="hidden" name="pasta" value="{{ $pasta }}">
                    <label><span class="mb-1 block text-base text-texto-secundario">De</span>
                        <input name="de" type="date" value="{{ $filtros['de'] ?? '' }}" class="rounded-pill bg-areia-clara px-3 py-2 outline-none"></label>
                    <label><span class="mb-1 block text-base text-texto-secundario">Até</span>
                        <input name="ate" type="date" value="{{ $filtros['ate'] ?? '' }}" class="rounded-pill bg-areia-clara px-3 py-2 outline-none"></label>
                    <label><span class="mb-1 block text-base text-texto-secundario">Conta</span>
                        <select name="caixa" class="rounded-pill bg-areia-clara px-3 py-2 outline-none">
                            <option value="">Todas</option>
                            @foreach ($caixas as $caixa)
                                <option value="{{ $caixa->id }}" @selected((string) ($filtros['caixa'] ?? '') === (string) $caixa->id)>{{ $caixa->nome }} · {{ $caixa->endereco }}</option>
                            @endforeach
                        </select></label>
                    @if ($ehAdmin)
                        <label><span class="mb-1 block text-base text-texto-secundario">Usuário</span>
                            <select name="usuario" class="rounded-pill bg-areia-clara px-3 py-2 outline-none">
                                <option value="">Todos</option>
                                @foreach ($usuarios as $usuarioOpcao)
                                    <option value="{{ $usuarioOpcao->id }}" @selected((string) ($filtros['usuario'] ?? '') === (string) $usuarioOpcao->id)>{{ $usuarioOpcao->name }}</option>
                                @endforeach
                            </select></label>
                    @endif
                    <button type="submit" class="rounded-pill bg-superficie px-4 py-2 ring-1 ring-acento hover:bg-acento-suave">Aplicar</button>
                    <a href="{{ route('mensagens.index', ['aba' => 'email', 'pasta' => $pasta]) }}" class="rounded-pill px-3 py-2 text-acento-forte hover:bg-acento-suave">Limpar</a>
                </form>
            </details>

            {{-- Lista: remetente, assunto, processo e data. Não lidas em negrito. --}}
            <ul class="divide-y divide-borda text-base">
                @forelse ($emails as $email)
                    <li>
                        <a href="{{ route('mensagens.email.show', $email) }}" @class(['flex flex-wrap items-center gap-3 px-4 py-3 hover:bg-areia-clara', 'font-semibold text-titulo' => ! $email->lido_em && $pasta === 'recebidos'])>
                            <span class="w-48 shrink-0 truncate">{{ $pasta === 'enviados' ? implode(', ', $email->destinatarios ?? []) : $email->remetente }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ $email->assunto ?: '(sem assunto)' }}</span>
                            @if ($email->processo)
                                <span class="rounded-pill bg-acento-suave px-2 text-base font-normal">{{ $email->processo->numeroCnjFormatado() ?? 'Processo' }}</span>
                            @elseif ($email->processo_sugerido_id)
                                <span class="rounded-pill bg-amber-100 px-2 text-base text-amber-800">Sugestão pendente</span>
                            @endif
                            <span class="w-32 shrink-0 text-right text-base font-normal text-texto-secundario">
                                @if ($pasta === 'lixeira') {{ $email->deleted_at?->format('d/m/Y H:i') }} @else {{ $email->data_email?->format('d/m/Y H:i') }} @endif
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-texto-secundario">
                        @if ($pasta === 'enviados') Nenhum e-mail enviado. @elseif ($pasta === 'lixeira') Nada arquivado. @else Nenhum e-mail recebido. @endif
                    </li>
                @endforelse
            </ul>

            <div class="px-4 py-3">{{ $emails->links() }}</div>
        </section>
    </div>
</x-layouts.app>
