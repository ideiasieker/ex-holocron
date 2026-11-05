<x-layouts.app titulo="Usuários">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    @php $seletor = 'w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none'; @endphp

    @if ($errors->any())
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $errors->first() }}</p>
    @endif

    <section class="mb-4 rounded-card bg-superficie p-4 shadow-suave print:hidden" aria-label="Busca de usuários">
        <form method="GET" action="{{ route('usuarios.index') }}"
            class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_repeat(3,minmax(0,1fr))]"
            x-data="{ enviar() { const termo = this.$refs.termo.value.trim(); if (termo.length === 0 || termo.length >= 2) { this.$root.submit(); } } }">
            <div>
                <label for="q" class="mb-1 block text-base font-medium">Buscar por dados do usuário</label>
                <input id="q" name="q" x-ref="termo" value="{{ $filtros['q'] ?? '' }}" placeholder="Nome, e-mail ou OAB" autocomplete="off"
                    @input.debounce.300ms="enviar()" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
            </div>
            <div>
                <label for="perfil" class="mb-1 block text-base font-medium">Função</label>
                <select id="perfil" name="perfil" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todas</option>
                    @foreach (\App\Enums\Perfil::cases() as $perfil)
                        <option value="{{ $perfil->value }}" @selected(($filtros['perfil'] ?? '') === $perfil->value)>{{ $perfil->rotulo() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="situacao" class="mb-1 block text-base font-medium">Situação</label>
                <select id="situacao" name="situacao" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todas</option>
                    <option value="ativo" @selected(($filtros['situacao'] ?? '') === 'ativo')>Ativo</option>
                    <option value="inativo" @selected(($filtros['situacao'] ?? '') === 'inativo')>Inativo</option>
                </select>
            </div>
            <div>
                <label for="dois_fatores" class="mb-1 block text-base font-medium">2FA</label>
                <select id="dois_fatores" name="dois_fatores" @change="$root.submit()" class="{{ $seletor }}">
                    <option value="">Todos</option>
                    <option value="ativo" @selected(($filtros['dois_fatores'] ?? '') === 'ativo')>Ativo</option>
                    <option value="pendente" @selected(($filtros['dois_fatores'] ?? '') === 'pendente')>Pendente</option>
                    <option value="dispensado" @selected(($filtros['dois_fatores'] ?? '') === 'dispensado')>Dispensado</option>
                </select>
            </div>
            <noscript><button data-personalizavel="usuarios.lista.botao_buscar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold"><x-icone nome="lupa" pequeno class="inline align-[-0.15em]" /> Buscar</button></noscript>
        </form>
    </section>

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <p class="text-base text-texto-secundario">{{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuário' : 'usuários' }}</p>
        <a data-personalizavel="usuarios.botao_novo" href="{{ route('usuarios.create') }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">+ Novo usuário</a>
    </div>

    <div data-personalizavel="usuarios.tabela" class="overflow-x-auto rounded-card bg-superficie shadow-suave">
        <table class="lista-cartoes w-full min-w-[56rem] text-left text-base">
            <thead class="text-base uppercase tracking-wide text-texto-secundario">
                <tr>
                    <x-coluna-ordenavel campo="nome" rotulo="Nome" />
                    <x-coluna-ordenavel campo="email" rotulo="E-mail" />
                    <x-coluna-ordenavel campo="dois_fatores" rotulo="2FA" />
                    <x-coluna-ordenavel campo="perfil" rotulo="Função" />
                    <th scope="col" class="px-4 py-3 font-medium">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($usuarios as $usuario)
                    <tr class="hover:bg-areia-clara">
                        <td class="px-4 py-3">
                            <span @class(['font-semibold text-titulo', 'text-texto-suave line-through' => ! $usuario->ativo])>{{ $usuario->name }}</span>
                            @unless ($usuario->ativo)
                                <span class="ml-1 text-base text-red-700">(inativo)</span>
                            @endunless
                        </td>
                        <td class="px-4 py-3">{{ $usuario->email }}</td>
                        <td class="px-4 py-3">
                            @if (! $usuario->precisaDeDoisFatores())
                                <span class="rounded-pill bg-areia px-3 py-1 text-base font-medium">Dispensado</span>
                            @elseif ($usuario->temDoisFatoresAtivo())
                                <span class="rounded-pill bg-acento/20 px-3 py-1 text-base font-medium text-acento-forte">Ativo</span>
                            @else
                                <span class="rounded-pill bg-amber-100 px-3 py-1 text-base font-medium text-amber-800">Pendente</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $usuario->perfil->rotulo() }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-3 text-base">
                                <a href="{{ route('usuarios.edit', $usuario) }}" class="text-acento-forte hover:underline"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
                                <a href="{{ route('usuarios.pastas', $usuario) }}" class="text-acento-forte hover:underline"><x-icone nome="pasta" pequeno class="inline align-[-0.15em]" /> Pastas em Arquivos</a>

                                @if (auth()->user()->isNot($usuario))
                                    @if ($usuario->temDoisFatoresAtivo())
                                        <details class="relative rounded-pill bg-areia-clara px-3 py-1">
                                            <summary class="cursor-pointer font-medium text-acento-forte">Zerar 2FA</summary>
                                            <form method="POST" action="{{ route('usuarios.dois-fatores.zerar', $usuario) }}" class="absolute right-0 top-full z-10 mt-2 w-72 rounded-card bg-superficie p-4 shadow-suave">
                                                @csrf
                                                <p class="mb-2 text-base text-texto">Apaga o autenticador e os códigos de recuperação e encerra as sessões abertas. No próximo acesso, o usuário lê um novo QR Code.</p>
                                                <input name="motivo" required maxlength="500" placeholder="Motivo" class="mb-2 block w-full rounded-pill bg-superficie px-3 py-2 outline-none focus:ring-2 focus:ring-acento-texto">
                                                <x-botao>Zerar 2FA</x-botao>
                                            </form>
                                        </details>
                                    @endif

                                    @if ($usuario->precisaDeDoisFatores())
                                        <details class="relative rounded-pill bg-areia-clara px-3 py-1">
                                            <summary class="cursor-pointer font-medium text-acento-forte">Dispensar 2FA</summary>
                                            <form method="POST" action="{{ route('usuarios.dois-fatores.dispensar', $usuario) }}" class="absolute right-0 top-full z-10 mt-2 w-72 rounded-card bg-superficie p-4 shadow-suave">
                                                @csrf
                                                <p class="mb-2 text-base text-texto">O usuário passa a entrar só com e-mail e senha.</p>
                                                <input name="motivo" required maxlength="500" placeholder="Motivo" class="mb-2 block w-full rounded-pill bg-superficie px-3 py-2 outline-none focus:ring-2 focus:ring-acento-texto">
                                                <x-botao>Dispensar 2FA</x-botao>
                                            </form>
                                        </details>
                                    @else
                                        <form method="POST" action="{{ route('usuarios.dois-fatores.exigir', $usuario) }}">
                                            @csrf
                                            <button type="submit" class="rounded-pill bg-areia-clara px-3 py-1 font-medium text-acento-forte">Voltar a exigir 2FA</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-6 text-center text-texto-secundario">Nenhum usuário encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $usuarios->links() }}</div>
</x-layouts.app>
