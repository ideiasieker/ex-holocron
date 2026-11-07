<x-layouts.app titulo="E-mail: caixas e aliases">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <p class="mb-6 max-w-3xl text-base text-texto-secundario">
        Cadastre a conta real da Hostinger (a caixa) e os endereços que ela recebe (os aliases). Cada alias é ligado a um usuário,
        que passa a ver os e-mails recebidos nele. A senha é gravada criptografada e não aparece depois de salva.
    </p>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-titulo" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @forelse ($caixas as $caixa)
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <details open class="group"><summary class="mb-4 flex cursor-pointer list-none items-center justify-between gap-3"><h2 class="font-semibold text-titulo">{{ $caixa->nome }} <span class="text-base font-normal text-texto-secundario">· {{ $caixa->endereco }}</span></h2><x-icone nome="seta" class="size-5 shrink-0 text-texto transition-transform group-open:rotate-90" /></summary>

                    <form method="POST" action="{{ route('configuracoes.caixas-email.caixas.update', $caixa) }}" class="grid gap-3 md:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <input name="nome" required value="{{ $caixa->nome }}" aria-label="Nome" class="{{ $campo }}">
                        <input name="endereco" type="email" required value="{{ $caixa->endereco }}" aria-label="Conta de e-mail" class="{{ $campo }}">
                        <input name="imap_servidor" required value="{{ $caixa->imap_servidor }}" aria-label="Servidor IMAP" class="{{ $campo }}">
                        <input name="imap_porta" type="number" required value="{{ $caixa->imap_porta }}" aria-label="Porta IMAP" class="{{ $campo }}">
                        <input name="smtp_servidor" value="{{ $caixa->smtp_servidor }}" aria-label="Servidor SMTP" class="{{ $campo }}">
                        <input name="smtp_porta" type="number" value="{{ $caixa->smtp_porta }}" aria-label="Porta SMTP" class="{{ $campo }}">
                        <input name="login" required value="{{ $caixa->login }}" aria-label="Login" class="{{ $campo }}">
                        <input name="senha" type="password" autocomplete="new-password" placeholder="Senha (deixe em branco para manter)" aria-label="Senha" class="{{ $campo }}">
                        <select name="seguranca" aria-label="Segurança" class="{{ $campo }}">
                            @foreach (['ssl' => 'SSL', 'tls' => 'TLS', 'none' => 'Sem criptografia'] as $valor => $rotulo)
                                <option value="{{ $valor }}" @selected($caixa->seguranca === $valor)>{{ $rotulo }}</option>
                            @endforeach
                        </select>
                        <label class="flex items-center gap-2 text-base"><input type="checkbox" name="ativo" value="1" @checked($caixa->ativo) class="accent-acento-forte"> Sincronizar esta caixa</label>
                        <div class="md:col-span-2 flex flex-wrap items-center gap-3">
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar caixa</button>
                            @if ($caixa->ultimo_erro)
                                <span class="text-base text-red-700">Último erro: {{ $caixa->ultimo_erro }}</span>
                            @elseif ($caixa->sincronizado_em)
                                <span class="text-base text-texto-secundario">Última sincronização: {{ $caixa->sincronizado_em->format('d/m/Y H:i') }}</span>
                            @endif
                        </div>
                    </form>

                    <form method="POST" action="{{ route('configuracoes.caixas-email.caixas.excluir', $caixa) }}" class="mt-2 flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="motivo" required maxlength="500" placeholder="Motivo para remover a caixa" aria-label="Motivo para remover a caixa" class="rounded-pill bg-superficie px-3 py-1 text-base outline-none">
                        <button type="submit" class="rounded-pill px-3 py-1 text-base text-red-700 hover:bg-superficie">Remover caixa</button>
                    </form>

                    <form method="POST" action="{{ route('configuracoes.caixas-email.caixas.testar', $caixa) }}" class="mt-4">
                        @csrf
                        <button type="submit" class="rounded-pill bg-areia-clara px-4 py-2 text-base font-medium  hover:bg-acento-suave">Testar conexão (IMAP e SMTP)</button>
                    </form>

                    <h3 class="mb-2 mt-6 text-base font-semibold text-titulo">Aliases recebidos nesta caixa</h3>
                    <ul class="space-y-2 text-base">
                        @forelse ($caixa->enderecos as $alias)
                            <li class="rounded-card bg-areia-clara p-3">
                                <form method="POST" action="{{ route('configuracoes.caixas-email.aliases.update', $alias) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <span class="font-medium text-titulo">{{ $alias->endereco }}</span>
                                    <input name="nome_exibicao" value="{{ $alias->nome_exibicao }}" placeholder="Nome de exibição" aria-label="Nome de exibição" class="rounded-pill bg-superficie px-3 py-1 text-base outline-none">
                                    <select name="usuario_id" aria-label="Usuário dono do alias" class="rounded-pill bg-superficie px-3 py-1 text-base outline-none">
                                        <option value="">Sem usuário (só o administrador vê)</option>
                                        @foreach ($usuarios as $usuario)
                                            <option value="{{ $usuario->id }}" @selected($alias->usuario_id === $usuario->id)>{{ $usuario->name }}</option>
                                        @endforeach
                                    </select>
                                    <label class="flex items-center gap-1 text-base"><input type="checkbox" name="principal" value="1" @checked($alias->principal) class="accent-acento-forte"> Principal</label>
                                    <button type="submit" class="rounded-pill bg-areia-clara px-3 py-1 text-base font-medium  hover:bg-acento-suave"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
                                <form method="POST" action="{{ route('configuracoes.caixas-email.aliases.excluir', $alias) }}" class="mt-2 flex items-center gap-2">
                                    @csrf
                                    <input name="motivo" required maxlength="500" placeholder="Motivo para remover" aria-label="Motivo para remover o alias" class="rounded-pill bg-superficie px-3 py-1 text-base outline-none">
                                    <button type="submit" class="rounded-pill px-3 py-1 text-base text-red-700 hover:bg-superficie">Remover alias</button>
                                </form>
                                </form>
                            </li>
                        @empty
                            <li class="text-texto-secundario">Nenhum alias cadastrado nesta caixa.</li>
                        @endforelse
                    </ul>
                    </details>
                </section>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma caixa cadastrada ainda.</p>
            @endforelse
        </div>

        <div class="space-y-6">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <details open class="group"><summary class="mb-4 flex cursor-pointer list-none items-center justify-between gap-3"><h2 class="font-semibold text-titulo">Nova caixa</h2><x-icone nome="seta" class="size-5 shrink-0 text-texto transition-transform group-open:rotate-90" /></summary>
                <form method="POST" action="{{ route('configuracoes.caixas-email.caixas.store') }}" class="grid gap-3">
                    @csrf
                    <input name="nome" required placeholder="Nome (ex.: Contato)" aria-label="Nome" class="{{ $campo }}">
                    <input name="endereco" type="email" required placeholder="Conta real, ex.: contato@seudominio.com.br" aria-label="Conta de e-mail" class="{{ $campo }}">
                    <input name="imap_servidor" required value="imap.hostinger.com" aria-label="Servidor IMAP" class="{{ $campo }}">
                    <input name="imap_porta" type="number" required value="993" aria-label="Porta IMAP" class="{{ $campo }}">
                    <input name="smtp_servidor" value="smtp.hostinger.com" aria-label="Servidor SMTP" class="{{ $campo }}">
                    <input name="smtp_porta" type="number" value="465" aria-label="Porta SMTP" class="{{ $campo }}">
                    <input name="login" required placeholder="Login (normalmente o próprio e-mail)" aria-label="Login" class="{{ $campo }}">
                    <input name="senha" type="password" required autocomplete="new-password" placeholder="Senha da conta" aria-label="Senha" class="{{ $campo }}">
                    <select name="seguranca" aria-label="Segurança" class="{{ $campo }}">
                        <option value="ssl">SSL</option>
                        <option value="tls">TLS</option>
                        <option value="none">Sem criptografia</option>
                    </select>
                    <label class="flex items-center gap-2 text-base"><input type="checkbox" name="ativo" value="1" checked class="accent-acento-forte"> Sincronizar esta caixa</label>
                    <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar caixa</button>
                </form>
                </details>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <details open class="group"><summary class="mb-4 flex cursor-pointer list-none items-center justify-between gap-3"><h2 class="font-semibold text-titulo">Novo alias</h2><x-icone nome="seta" class="size-5 shrink-0 text-texto transition-transform group-open:rotate-90" /></summary>
                <form method="POST" action="{{ route('configuracoes.caixas-email.aliases.store') }}" class="grid gap-3">
                    @csrf
                    <select name="caixa_id" required aria-label="Caixa que recebe" class="{{ $campo }}">
                        <option value="">Caixa que recebe</option>
                        @foreach ($caixas as $caixa)
                            <option value="{{ $caixa->id }}">{{ $caixa->nome }} · {{ $caixa->endereco }}</option>
                        @endforeach
                    </select>
                    <input name="endereco" type="email" required placeholder="Alias, ex.: ana@seudominio.com.br" aria-label="Endereço do alias" class="{{ $campo }}">
                    <input name="nome_exibicao" placeholder="Nome de exibição" aria-label="Nome de exibição" class="{{ $campo }}">
                    <select name="usuario_id" aria-label="Usuário dono do alias" class="{{ $campo }}">
                        <option value="">Sem usuário (só o administrador vê)</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                        @endforeach
                    </select>
                    <label class="flex items-center gap-2 text-base"><input type="checkbox" name="principal" value="1" class="accent-acento-forte"> Principal deste usuário</label>
                    <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar alias</button>
                </form>
                </details>
            </section>
        </div>
    </div>
</x-layouts.app>
