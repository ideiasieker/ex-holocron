<x-layouts.app titulo="Mensagens" sem-titulo>
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    <div class="mb-4 flex flex-wrap items-center gap-2 text-base">
        @foreach (['internas' => 'Mensagens internas', 'email' => 'E-mail'] as $chave => $rotulo)
            <a href="{{ route('mensagens.index', ['aba' => $chave]) }}" @class(['rounded-pill px-4 py-2', 'bg-acento font-medium text-titulo' => $aba === $chave, 'bg-superficie hover:bg-acento-suave' => $aba !== $chave])>{{ $rotulo }}</a>
        @endforeach
        <a data-personalizavel="mensagens.email_lista.botao_mensagem_interna" href="{{ route('mensagens.create') }}" class="ml-auto rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">+ Mensagem interna</a>
        @if ($aliases->isNotEmpty())
            <a data-personalizavel="mensagens.email_lista.botao_novo_e_mail" href="{{ route('mensagens.email.novo') }}" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">+ Novo e-mail</a>
        @endif
    </div>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif

    {{-- Pastas do e-mail. A Lixeira guarda o que foi arquivado ou excluído, com o motivo. --}}
    <nav class="mb-4 flex flex-wrap gap-2 text-base" aria-label="Pastas de e-mail">
        @foreach (['recebidos' => 'Recebidos', 'enviados' => 'Enviados', 'lixeira' => 'Lixeira / arquivados'] as $chave => $rotulo)
            <a href="{{ route('mensagens.index', ['aba' => 'email', 'pasta' => $chave]) }}" @class(['rounded-pill px-3 py-1', 'bg-areia-clara font-medium text-titulo' => $pasta === $chave, 'hover:bg-areia-clara' => $pasta !== $chave])>{{ $rotulo }}</a>
        @endforeach
    </nav>

    {{-- Filtros: texto, período e conta. O administrador também filtra por usuário e vê todas as caixas. --}}
    <form method="GET" action="{{ route('mensagens.index') }}" class="mb-4 flex flex-wrap items-end gap-2 rounded-card bg-superficie p-4 text-base shadow-suave">
        <input type="hidden" name="aba" value="email">
        <input type="hidden" name="pasta" value="{{ $pasta }}">
        <label><span class="mb-1 block text-base text-texto-secundario">Buscar</span>
            <input name="q" type="search" value="{{ $filtros['q'] ?? '' }}" placeholder="Assunto, texto ou remetente" class="rounded-pill bg-areia-clara px-3 py-2 outline-none"></label>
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
        <button data-personalizavel="mensagens.email_lista.botao_filtrar" type="submit" class="rounded-pill bg-superficie px-4 py-2 ring-1 ring-acento hover:bg-acento-suave"><x-icone nome="filtrar" pequeno class="inline align-[-0.15em]" /> Filtrar</button>
        <a href="{{ route('mensagens.index', ['aba' => 'email', 'pasta' => $pasta]) }}" class="rounded-pill px-3 py-2 text-acento-forte hover:bg-acento-suave">Limpar</a>
    </form>

    <p class="mb-3 text-base text-texto-secundario">
        {{ $emails->total() }} {{ $emails->total() === 1 ? 'e-mail' : 'e-mails' }}{{ $admin ? ' (todas as caixas)' : ' nos seus aliases' }}
    </p>

    <div class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[56rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <x-coluna-ordenavel campo="data" :rotulo="$pasta === 'enviados' ? 'Enviado em' : 'Recebido em'" />
                    <x-coluna-ordenavel campo="de" :rotulo="$pasta === 'enviados' ? 'Para' : 'De'" />
                    <x-coluna-ordenavel campo="assunto" rotulo="Assunto" />
                    <x-coluna-ordenavel campo="processo" rotulo="Processo" />
                    @if ($pasta === 'lixeira')
                        <x-coluna-ordenavel campo="arquivado" rotulo="Arquivado em" />
                    @else
                        <x-coluna-ordenavel campo="situacao" rotulo="Situação" />
                    @endif
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($emails as $email)
                    <tr class="hover:bg-areia-clara">
                        <td class="whitespace-nowrap px-4 py-3">{{ $email->data_email?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $pasta === 'enviados' ? implode(', ', $email->destinatarios ?? []) : $email->remetente }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('mensagens.email.show', $email) }}" class="font-semibold text-titulo hover:underline">{{ $email->assunto ?: '(sem assunto)' }}</a>
                        </td>
                        <td class="px-4 py-3">
                            @if ($email->processo)
                                {{ $email->processo->numeroCnjFormatado() ?? 'Processo' }}
                            @elseif ($email->processo_sugerido_id)
                                <span class="rounded-pill bg-amber-100 px-3 py-1 text-base text-amber-800">Sugestão pendente</span>
                            @else
                                <span class="text-texto-secundario">Sem processo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($pasta === 'lixeira')
                                {{ $email->deleted_at?->format('d/m/Y H:i') }}
                            @elseif ($pasta === 'enviados')
                                Enviado
                            @else
                                {{ $email->lido_em ? 'Lido' : 'Não lido' }}
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($pasta !== 'lixeira')
                                <a href="{{ route('mensagens.email.show', $email) }}#responder" class="text-acento-forte hover:underline"><x-icone nome="resposta" pequeno class="inline align-[-0.15em]" /> Responder</a>
                                <form method="POST" action="{{ route('mensagens.email.excluir', $email) }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="motivo" value="Arquivado pelo usuário">
                                    <button type="submit" class="ml-3 text-texto-secundario hover:underline"><x-icone nome="arquivar" pequeno class="inline align-[-0.15em]" /> Arquivar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-texto-secundario">
                            @if ($pasta === 'enviados') Nenhum e-mail enviado. @elseif ($pasta === 'lixeira') Nada arquivado. @else Nenhum e-mail recebido. @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $emails->links() }}</div>
</x-layouts.app>
