<x-layouts.provisorio titulo="Usuários">
    @if ($errors->any())
        <p class="mb-6 rounded-[9px] bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</p>
    @endif

    <div class="space-y-3">
        @foreach ($usuarios as $usuario)
            <article class="rounded-[14px] bg-white p-5">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                    <div class="min-w-48 flex-1">
                        <p class="font-semibold">{{ $usuario->name }}</p>
                        <p class="text-sm text-neutral-500">{{ $usuario->email }}</p>
                    </div>

                    <p class="text-sm text-neutral-600">{{ $usuario->perfil->rotulo() }}</p>

                    <p @class(['text-sm', 'text-neutral-600' => $usuario->ativo, 'text-red-700' => ! $usuario->ativo])>
                        {{ $usuario->ativo ? 'Ativo' : 'Inativo' }}
                    </p>

                    @if (! $usuario->precisaDeDoisFatores())
                        <span class="rounded-[9px] bg-neutral-200 px-3 py-1 text-xs font-medium">2FA dispensado</span>
                    @elseif ($usuario->temDoisFatoresAtivo())
                        <span class="rounded-[9px] bg-[#A8A254]/20 px-3 py-1 text-xs font-medium text-[#6F6A32]">2FA ativo</span>
                    @else
                        <span class="rounded-[9px] bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800">2FA pendente</span>
                    @endif
                </div>

                @if (auth()->user()->isNot($usuario))
                    <div class="mt-4 flex flex-wrap items-start gap-3 text-sm">
                        @if ($usuario->temDoisFatoresAtivo())
                            <details class="rounded-[9px] bg-neutral-100 px-3 py-2">
                                <summary class="cursor-pointer font-medium text-[#6F6A32]">Zerar 2FA (celular perdido)</summary>
                                <form method="POST" action="{{ route('usuarios.dois-fatores.zerar', $usuario) }}" class="mt-3 w-72">
                                    @csrf
                                    <p class="mb-2 text-xs text-neutral-600">Apaga o autenticador e os códigos de recuperação e encerra as sessões abertas. No próximo acesso, o usuário lê um novo QR Code.</p>
                                    <input name="motivo" required maxlength="500" placeholder="Motivo" class="mb-2 block w-full rounded-[9px] bg-white px-3 py-2 outline-none focus:ring-2 focus:ring-[#8A8444]">
                                    <x-botao>Zerar 2FA</x-botao>
                                </form>
                            </details>
                        @endif

                        @if ($usuario->precisaDeDoisFatores())
                            <details class="rounded-[9px] bg-neutral-100 px-3 py-2">
                                <summary class="cursor-pointer font-medium text-[#6F6A32]">Dispensar 2FA</summary>
                                <form method="POST" action="{{ route('usuarios.dois-fatores.dispensar', $usuario) }}" class="mt-3 w-72">
                                    @csrf
                                    <p class="mb-2 text-xs text-neutral-600">O usuário passa a entrar só com e-mail e senha.</p>
                                    <input name="motivo" required maxlength="500" placeholder="Motivo" class="mb-2 block w-full rounded-[9px] bg-white px-3 py-2 outline-none focus:ring-2 focus:ring-[#8A8444]">
                                    <x-botao>Dispensar 2FA</x-botao>
                                </form>
                            </details>
                        @else
                            <form method="POST" action="{{ route('usuarios.dois-fatores.exigir', $usuario) }}">
                                @csrf
                                <button type="submit" class="rounded-[9px] bg-neutral-100 px-3 py-2 font-medium text-[#6F6A32]">Voltar a exigir 2FA</button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach
    </div>

    <div class="mt-6">{{ $usuarios->links() }}</div>
</x-layouts.provisorio>
