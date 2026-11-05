<x-layouts.app titulo="E-mail">
    <div class="mb-4 flex flex-wrap items-center gap-3 text-base">
        <a href="{{ route('mensagens.index', ['aba' => 'email']) }}" class="rounded-pill px-3 py-1 hover:bg-acento-suave">← E-mails</a>
        @if (session('status'))
            <span class="rounded-pill bg-acento-suave px-3 py-1 text-acento-forte" role="status">{{ session('status') }}</span>
        @endif
    </div>

    <article class="rounded-card bg-superficie p-6 shadow-suave">
        <header class="mb-4 border-b border-borda pb-4">
            <h1 class="text-lg font-semibold text-titulo">{{ $email->assunto ?: '(sem assunto)' }}</h1>
            <p class="mt-1 text-base text-texto-secundario">
                De {{ $email->remetente }} · para {{ implode(', ', $email->destinatarios ?? []) }}
                @if (! empty($email->copias)) · cópia {{ implode(', ', $email->copias) }} @endif
                · {{ $email->data_email?->format('d/m/Y H:i') }}
            </p>
        </header>

        {{-- Texto puro, escapado. O HTML do e-mail não é exibido: pode trazer conteúdo ativo. --}}
        <div class="whitespace-pre-line text-base text-texto">{{ $email->corpo_texto ?: 'Este e-mail não tem texto. Veja o original na caixa de origem.' }}</div>

        @if (! empty($email->anexos))
            <p class="mt-4 text-base text-texto-secundario">Anexos (nomes): {{ implode(', ', $email->anexos) }}</p>
        @endif
    </article>

    <section data-personalizavel="mensagens.email.bloco_processo" class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-2 font-semibold text-titulo">Processo</h2>

        @if ($email->processo)
            <p class="text-base">Vinculado a {{ $email->processo->numeroCnjFormatado() ?? 'um processo' }}.</p>
        @else
            @if ($email->processoSugerido)
                <p class="mb-3 text-base">
                    Sugestão pelo número CNJ no e-mail: <strong>{{ $email->processoSugerido->numeroCnjFormatado() }}</strong>.
                    A sugestão só vale se você confirmar.
                </p>
                <form method="POST" action="{{ route('mensagens.email.vincular', $email) }}" class="mb-4">
                    @csrf
                    <input type="hidden" name="processo_id" value="{{ $email->processoSugerido->id }}">
                    <button data-personalizavel="mensagens.email.botao_confirmar_esta_sugestao" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Confirmar esta sugestão</button>
                </form>
            @endif

            <form method="POST" action="{{ route('mensagens.email.vincular', $email) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <label class="text-base">
                    <span class="mb-1 block font-medium">Vincular a outro processo</span>
                    <select name="processo_id" required class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                        <option value="">Escolha o processo</option>
                        @foreach ($processos as $processo)
                            <option value="{{ $processo->id }}">{{ $processo->numeroCnjFormatado() ?? $processo->objeto }}</option>
                        @endforeach
                    </select>
                </label>
                <button data-personalizavel="mensagens.email.botao_vincular" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="vincular" pequeno class="inline align-[-0.15em]" /> Vincular</button>
            </form>
        @endif
    </section>

    @if (! $email->trashed() && $email->direcao === \App\Enums\DirecaoEmail::Recebido && $email->eDoUsuario(auth()->user()) && $email->endereco_id)
        <section data-personalizavel="mensagens.email.bloco_responder" class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 id="responder" class="mb-2 font-semibold text-titulo">Responder</h2>
            <form method="POST" action="{{ route('mensagens.email.enviar') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="alias_id" value="{{ $email->endereco_id }}">
                <input type="hidden" name="responde_a" value="{{ $email->codigo_publico }}">
                <input type="hidden" name="para" value="{{ $email->remetente }}">
                <input type="hidden" name="assunto" value="{{ str_starts_with(strtolower((string) $email->assunto), 're:') ? $email->assunto : 'Re: '.$email->assunto }}">
                <textarea name="corpo" required rows="6" maxlength="20000" aria-label="Resposta" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto"></textarea>
                <button data-personalizavel="mensagens.email.botao_enviar_resposta" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Enviar resposta</button>
            </form>
        </section>
    @endif

    @if ($email->trashed() && auth()->user()->perfil === \App\Enums\Perfil::Administrador)
        <section data-personalizavel="mensagens.email.bloco_restaurar" class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-2 font-semibold text-titulo">Restaurar</h2>
            <form method="POST" action="{{ route('mensagens.email.restaurar', $email) }}">
                @csrf
                <button data-personalizavel="mensagens.email.botao_restaurar_da_lixeira" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Restaurar da Lixeira</button>
            </form>
        </section>
    @endif

    @if (! $email->trashed())
        <section data-personalizavel="mensagens.email.bloco_excluir" class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-2 font-semibold text-titulo">Excluir</h2>
            <p class="mb-3 text-base text-texto-secundario">O e-mail vai para a Lixeira. Nada é apagado do servidor de e-mail.</p>
            <form method="POST" action="{{ route('mensagens.email.excluir', $email) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                <label class="text-base">
                    <span class="mb-1 block font-medium">Motivo</span>
                    <input name="motivo" required maxlength="500" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                </label>
                <button data-personalizavel="mensagens.email.botao_mover_para_a_lixeira" type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base font-medium ring-1 ring-acento hover:bg-acento-suave">Mover para a Lixeira</button>
            </form>
        </section>
    @endif
</x-layouts.app>
