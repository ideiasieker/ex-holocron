<x-layouts.app titulo="Pastas de {{ $usuario->name }}">
    <p class="mb-6 max-w-3xl text-texto-secundario">
        O que {{ $usuario->name }} vê em Documentos › Arquivos. As pastas dos clientes dos processos em que está associado entram sozinhas; as demais você libera aqui. Revogar só corta o acesso pelo Holocron; nada é apagado.
    </p>

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($veTudo)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">{{ $usuario->perfil->rotulo() }} vê todas as pastas do OneDrive.</p>
    @elseif (! $conectado)
        <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">O OneDrive ainda não está conectado.</p>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <section data-personalizavel="usuarios.pastas.bloco_pastas_liberadas" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-3 font-semibold text-titulo">Pastas liberadas</h2>
                <ul class="space-y-2 text-base">
                    @forelse ($liberadas as $liberada)
                        <li class="flex items-center gap-3">
                            <span class="flex-1" title="{{ $liberada->caminho }}">📁 {{ $liberada->nome }}</span>
                            <form method="POST" action="{{ route('usuarios.pastas.revogar', [$usuario, $liberada]) }}">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="pasta" value="{{ request('pasta') }}">
                                <button type="submit" class="text-base text-red-700 hover:underline">Revogar</button>
                            </form>
                        </li>
                    @empty
                        <li class="text-texto-suave">Nenhuma pasta liberada.</li>
                    @endforelse
                </ul>

                <h2 class="mb-3 mt-6 font-semibold text-titulo">Automáticas (processos em que está associado)</h2>
                <ul class="space-y-2 text-base">
                    @forelse ($automaticas as $nome)
                        <li>📁 {{ $nome }}</li>
                    @empty
                        <li class="text-texto-suave">Nenhuma ainda.</li>
                    @endforelse
                </ul>
            </section>

            <section data-personalizavel="usuarios.pastas.bloco_liberar_uma_pasta" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-1 font-semibold text-titulo">Liberar uma pasta</h2>
                <p class="mb-3 flex flex-wrap gap-1 text-base text-texto-secundario">
                    @foreach ($caminho as $parte)
                        @if (! $loop->first)<span>›</span>@endif
                        @if ($loop->last)
                            <span class="font-medium text-texto">{{ $parte['name'] }}</span>
                        @else
                            <a href="{{ route('usuarios.pastas', [$usuario, 'pasta' => $parte['id']]) }}" class="hover:underline">{{ $parte['name'] }}</a>
                        @endif
                    @endforeach
                </p>
                @if ($erro)
                    <p class="mb-3 text-base text-red-700">{{ $erro }}</p>
                @endif
                <ul class="space-y-1 text-base">
                    @forelse ($pastas as $pasta)
                        <li class="flex items-center gap-3 rounded-pill px-3 py-1 hover:bg-areia-clara">
                            <a href="{{ route('usuarios.pastas', [$usuario, 'pasta' => $pasta['id']]) }}" class="flex-1 text-acento-forte hover:underline">📁 {{ $pasta['name'] }}</a>
                            @if ($idsLiberados->has($pasta['id']))
                                <span class="text-base text-texto-secundario">Liberada</span>
                            @else
                                <form method="POST" action="{{ route('usuarios.pastas.liberar', $usuario) }}">
                                    @csrf
                                    <input type="hidden" name="item" value="{{ $pasta['id'] }}">
                                    <input type="hidden" name="pasta" value="{{ request('pasta') }}">
                                    <button type="submit" class="rounded-pill bg-acento px-3 py-1 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="liberar" pequeno class="inline align-[-0.15em]" /> Liberar</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-texto-suave">Sem subpastas aqui.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    @endif

    <a href="{{ route('usuarios.index') }}" class="mt-6 inline-block text-base text-acento-forte hover:underline"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar aos usuários</a>
</x-layouts.app>
