<x-layouts.app titulo="Authenticator">
    <p class="mb-4 text-base"><a href="{{ route('configuracoes.authenticator.relatorio') }}" class="font-medium text-titulo hover:underline">Ver relatório de uso dos códigos</a></p>
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp


    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @forelse ($contas as $conta)
                <details class="group rounded-card bg-superficie p-6 shadow-suave">
                    <summary class="flex cursor-pointer list-none items-center gap-2 font-semibold text-titulo"><x-icone nome="seta" class="size-4 transition-transform group-open:rotate-90" /> {{ $conta->titulo }}</summary>
                    <div class="mt-4">
                    <p class="mb-4 text-base text-texto-secundario">
                        {{ $conta->emissor ?: 'Sem emissor' }}{{ $conta->conta ? ' · '.$conta->conta : '' }}
                        · {{ $conta->digitos }} dígitos, {{ $conta->periodo }}s, {{ strtoupper($conta->algoritmo) }}
                        · cadastrada por {{ $conta->criador?->name }}
                    </p>

                    <div class="mb-4">
                        <p class="mb-2 text-base font-semibold text-titulo">Com acesso</p>
                        <ul class="space-y-2">
                            @forelse ($conta->usuarios as $usuario)
                                <li class="flex flex-wrap items-center justify-between gap-2 text-base">
                                    <span>{{ $usuario->name }}</span>
                                    <form method="POST" action="{{ route('configuracoes.authenticator.contas.descompartilhar', [$conta, $usuario]) }}">
                                        @csrf
                                        <button type="submit" class="rounded-pill px-3 py-1 text-base text-red-700 ring-1 ring-red-700 hover:bg-red-50">Remover acesso</button>
                                    </form>
                                </li>
                            @empty
                                <li class="text-base text-texto-secundario">Só o administrador tem acesso.</li>
                            @endforelse
                        </ul>

                        <form method="POST" action="{{ route('configuracoes.authenticator.contas.compartilhar', $conta) }}" class="mt-3 flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="usuario_id" required aria-label="Usuário" class="{{ $campo }} max-w-xs">
                                <option value="">Escolha um usuário</option>
                                @foreach ($usuarios as $usuario)
                                    <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Compartilhar</button>
                        </form>
                    </div>

                    <details class="mb-4 group">
                        <summary class="flex cursor-pointer list-none items-center gap-2 text-base font-medium text-titulo">
                            <x-icone nome="seta" class="size-4 transition-transform group-open:rotate-90" /> Editar conta
                        </summary>
                        <form method="POST" action="{{ route('configuracoes.authenticator.contas.atualizar', $conta) }}" class="mt-3 grid gap-3">
                            @csrf
                            <input name="titulo" required value="{{ $conta->titulo }}" aria-label="Título" class="{{ $campo }}">
                            <textarea name="uri" rows="2" placeholder="Nova URI otpauth://totp/... (opcional)" aria-label="URI otpauth" class="{{ $campo }}"></textarea>
                            <input name="emissor" value="{{ $conta->emissor }}" placeholder="Emissor" aria-label="Emissor" class="{{ $campo }}">
                            <input name="conta" value="{{ $conta->conta }}" placeholder="Conta (login)" aria-label="Conta" class="{{ $campo }}">
                            <input name="segredo" autocomplete="off" placeholder="Novo segredo (em branco mantém o atual)" aria-label="Novo segredo" class="{{ $campo }}">
                            <div class="grid grid-cols-3 gap-3">
                                <select name="digitos" aria-label="Dígitos" class="{{ $campo }}">
                                    <option value="6" @selected($conta->digitos === 6)>6 dígitos</option>
                                    <option value="8" @selected($conta->digitos === 8)>8 dígitos</option>
                                </select>
                                <input name="periodo" type="number" value="{{ $conta->periodo }}" min="15" max="120" aria-label="Período em segundos" class="{{ $campo }}">
                                <select name="algoritmo" aria-label="Algoritmo" class="{{ $campo }}">
                                    <option value="sha1" @selected($conta->algoritmo === 'sha1')>SHA1</option>
                                    <option value="sha256" @selected($conta->algoritmo === 'sha256')>SHA256</option>
                                    <option value="sha512" @selected($conta->algoritmo === 'sha512')>SHA512</option>
                                </select>
                            </div>
                            <button type="submit" class="justify-self-start rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar alterações</button>
                        </form>
                    </details>

                    <form method="POST" action="{{ route('configuracoes.authenticator.contas.excluir', $conta) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="motivo" required placeholder="Motivo da exclusão" aria-label="Motivo da exclusão" class="{{ $campo }} max-w-xs">
                        <button type="submit" class="rounded-pill px-4 py-2 text-base font-semibold text-red-700 ring-1 ring-red-700 hover:bg-red-50">Excluir conta</button>
                    </form>
                    </div>
                </details>
            @empty
                <p class="rounded-card bg-superficie p-6 text-base text-texto-secundario shadow-suave">Nenhuma conta cadastrada.</p>
            @endforelse
        </div>

        <section class="h-fit rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">Nova conta</h2>
            <form method="POST" action="{{ route('configuracoes.authenticator.contas.store') }}" class="grid gap-3">
                @csrf
                <input name="titulo" required placeholder="Título (ex.: Portal do tribunal)" aria-label="Título" class="{{ $campo }}">
                <textarea name="uri" rows="2" placeholder="URI otpauth://totp/... (opcional)" aria-label="URI otpauth" class="{{ $campo }}"></textarea>
                <p class="text-base text-texto-suave">Ou preencha os campos abaixo, se não tiver a URI.</p>
                <input name="emissor" placeholder="Emissor" aria-label="Emissor" class="{{ $campo }}">
                <input name="conta" placeholder="Conta (login)" aria-label="Conta" class="{{ $campo }}">
                <input name="segredo" placeholder="Segredo (base32)" autocomplete="off" aria-label="Segredo" class="{{ $campo }}">
                <div class="grid grid-cols-3 gap-3">
                    <select name="digitos" aria-label="Dígitos" class="{{ $campo }}">
                        <option value="6">6 dígitos</option>
                        <option value="8">8 dígitos</option>
                    </select>
                    <input name="periodo" type="number" value="30" min="15" max="120" aria-label="Período em segundos" class="{{ $campo }}">
                    <select name="algoritmo" aria-label="Algoritmo" class="{{ $campo }}">
                        <option value="sha1">SHA1</option>
                        <option value="sha256">SHA256</option>
                        <option value="sha512">SHA512</option>
                    </select>
                </div>
                <button type="submit" class="mt-2 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Cadastrar conta</button>
            </form>
        </section>
    </div>
</x-layouts.app>
