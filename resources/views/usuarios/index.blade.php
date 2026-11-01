<x-layouts.app titulo="Usuários">
    @if ($errors->any())
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="mb-4 flex justify-end"><a href="{{ route('usuarios.create') }}" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">+ Novo usuário</a></div>

    <div class="space-y-3">
        @foreach ($usuarios as $usuario)
            <article class="rounded-card bg-superficie shadow-suave p-5">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                    <div class="min-w-48 flex-1">
                        <p class="font-semibold">{{ $usuario->name }}</p>
                        <p class="text-sm text-texto-secundario">{{ $usuario->email }}</p>
                    </div>

                    <p class="text-sm text-texto">{{ $usuario->perfil->rotulo() }}</p>

                    <a href="{{ route('usuarios.edit', $usuario) }}" class="text-sm text-acento-forte hover:underline">Editar</a>
                    <a href="{{ route('usuarios.pastas', $usuario) }}" class="text-sm text-acento-forte hover:underline">Pastas em Arquivos</a>

                    <p @class(['text-sm', 'text-texto' => $usuario->ativo, 'text-red-700' => ! $usuario->ativo])>
                        {{ $usuario->ativo ? 'Ativo' : 'Inativo' }}
                    </p>

                    @if (! $usuario->precisaDeDoisFatores())
                        <span class="rounded-pill bg-areia px-3 py-1 text-xs font-medium">2FA dispensado</span>
                    @elseif ($usuario->temDoisFatoresAtivo())
                        <span class="rounded-pill bg-acento/20 px-3 py-1 text-xs font-medium text-acento-forte">2FA ativo</span>
                    @else
                        <span class="rounded-pill bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">2FA pendente</span>
                    @endif
                </div>

                @if (auth()->user()->isNot($usuario))
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-3 text-sm">
                        @if ($usuario->temDoisFatoresAtivo())
                            <details class="relative rounded-pill bg-areia-clara px-3 py-2">
                                <summary class="cursor-pointer font-medium text-acento-forte">Zerar 2FA (celular perdido)</summary>
                                <form method="POST" action="{{ route('usuarios.dois-fatores.zerar', $usuario) }}" class="absolute left-1/2 top-full z-10 mt-2 w-72 -translate-x-1/2 rounded-card bg-superficie p-4 shadow-suave">
                                    @csrf
                                    <p class="mb-2 text-xs text-texto">Apaga o autenticador e os códigos de recuperação e encerra as sessões abertas. No próximo acesso, o usuário lê um novo QR Code.</p>
                                    <input name="motivo" required maxlength="500" placeholder="Motivo" class="mb-2 block w-full rounded-pill bg-superficie px-3 py-2 outline-none focus:ring-2 focus:ring-acento-texto">
                                    <x-botao>Zerar 2FA</x-botao>
                                </form>
                            </details>
                        @endif

                        @if ($usuario->precisaDeDoisFatores())
                            <details class="relative rounded-pill bg-areia-clara px-3 py-2">
                                <summary class="cursor-pointer font-medium text-acento-forte">Dispensar 2FA</summary>
                                <form method="POST" action="{{ route('usuarios.dois-fatores.dispensar', $usuario) }}" class="absolute left-1/2 top-full z-10 mt-2 w-72 -translate-x-1/2 rounded-card bg-superficie p-4 shadow-suave">
                                    @csrf
                                    <p class="mb-2 text-xs text-texto">O usuário passa a entrar só com e-mail e senha.</p>
                                    <input name="motivo" required maxlength="500" placeholder="Motivo" class="mb-2 block w-full rounded-pill bg-superficie px-3 py-2 outline-none focus:ring-2 focus:ring-acento-texto">
                                    <x-botao>Dispensar 2FA</x-botao>
                                </form>
                            </details>
                        @else
                            <form method="POST" action="{{ route('usuarios.dois-fatores.exigir', $usuario) }}">
                                @csrf
                                <button type="submit" class="rounded-pill bg-areia-clara px-3 py-2 font-medium text-acento-forte">Voltar a exigir 2FA</button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <div class="mt-6">{{ $usuarios->links() }}</div>
</x-layouts.app>
