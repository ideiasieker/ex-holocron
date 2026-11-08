<x-layouts.app titulo="Permissões">
    @php
        $abas = [
            'perfis' => ['rotulo' => 'Perfis', 'url' => route('configuracoes.permissoes', ['aba' => 'perfis'])],
            'contas' => ['rotulo' => 'Contas', 'url' => route('configuracoes.permissoes', ['aba' => 'contas'])],
            'usuario' => ['rotulo' => 'Permissões do usuário', 'url' => route('configuracoes.permissoes', ['aba' => 'usuario'])],
        ];
        $campo = 'rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    @endphp

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Permissões">
        @foreach ($abas as $chaveAba => $itemAba)
            <a href="{{ $itemAba['url'] }}" @class(['rounded-pill px-4 py-2 text-base', 'bg-ativo font-medium text-white' => $chaveAba === $aba, 'bg-superficie text-texto hover:bg-acento-suave' => $chaveAba !== $aba]) @if ($chaveAba === $aba) aria-current="page" @endif>{{ $itemAba['rotulo'] }}</a>
        @endforeach
    </nav>

    @if ($aba === 'perfis')
        <p class="mb-4 text-base text-texto-secundario">Padrão de cada perfil. Cada item do menu tem uma linha. Os módulos que vários itens usam aparecem em todas as linhas, mas só são editados na primeira.</p>

        <form method="GET" action="{{ route('configuracoes.permissoes') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <input type="hidden" name="aba" value="perfis">
            <label class="text-base"><span class="mb-1 block font-medium">Perfil</span>
                <select name="perfil" class="{{ $campo }}">
                    @foreach (\App\Enums\Perfil::cases() as $opcao)
                        <option value="{{ $opcao->value }}" @selected($opcao === $perfil)>{{ $opcao->rotulo() }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-pill bg-acento-suave px-4 py-2 text-base font-medium text-titulo hover:bg-acento">Mostrar</button>
        </form>

        <form method="POST" action="{{ route('configuracoes.permissoes.salvar') }}">
            @csrf
            <input type="hidden" name="perfil" value="{{ $perfil->value }}">
            @include('configuracoes.permissoes.partials.grade', ['grade' => $grade, 'modo' => 'perfil', 'somenteLeitura' => false])
            <button type="submit" class="mt-4 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar permissões do perfil {{ $perfil->rotulo() }}</button>
        </form>
    @elseif ($aba === 'contas')
        <p class="mb-4 text-base text-texto-secundario">Escolha uma conta para liberar ou remover itens e ações só para ela.</p>

        <div class="overflow-x-auto rounded-card bg-superficie p-4 shadow-suave">
            <table class="w-full text-base">
                <thead>
                    <tr class="border-b border-borda text-left text-texto-secundario">
                        <th scope="col" class="py-2 pr-2 font-medium">Nome</th>
                        <th scope="col" class="py-2 pr-2 font-medium">E-mail de acesso</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Perfil</th>
                        <th scope="col" class="py-2 pr-2 font-medium">Situação</th>
                        <th scope="col" class="py-2 font-medium"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-borda">
                    @forelse ($contas as $conta)
                        <tr class="hover:bg-areia-clara">
                            <td class="py-2 pr-2 font-medium text-titulo">{{ $conta->name }}</td>
                            <td class="py-2 pr-2">{{ $conta->email }}</td>
                            <td class="py-2 pr-2">{{ $conta->perfil?->rotulo() }}</td>
                            <td class="py-2 pr-2">{{ $conta->ativo ? 'Ativa' : 'Inativa' }}</td>
                            <td class="py-2 text-right">
                                <a href="{{ route('configuracoes.permissoes', ['aba' => 'usuario', 'usuario' => $conta->id]) }}" class="rounded-pill px-3 py-1 text-base font-medium text-titulo hover:bg-acento-suave">Permissões</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-2 text-texto-suave">Nenhuma conta cadastrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $contas->links() }}</div>
    @else
        <p class="mb-4 text-base text-texto-secundario">Liberar ou remover só vale para esta conta. Em "Padrão", vale o que está no perfil.</p>

        <form method="GET" action="{{ route('configuracoes.permissoes') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <input type="hidden" name="aba" value="usuario">
            <label class="text-base"><span class="mb-1 block font-medium">Conta</span>
                <select name="usuario" class="{{ $campo }}">
                    <option value="">Escolha uma conta</option>
                    @foreach ($usuarios as $conta)
                        <option value="{{ $conta->id }}" @selected($usuario?->id === $conta->id)>{{ $conta->name }} ({{ $conta->perfil?->rotulo() }})</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-pill bg-acento-suave px-4 py-2 text-base font-medium text-titulo hover:bg-acento">Mostrar</button>
        </form>

        @if ($usuario !== null)
            @php $somenteLeitura = $usuario->perfil === \App\Enums\Perfil::Administrador; @endphp
            <p class="mb-4 text-base text-texto-secundario">Conta: <strong class="text-titulo">{{ $usuario->name }}</strong> · Perfil: {{ $usuario->perfil?->rotulo() }}@if ($somenteLeitura). O administrador tem todas as permissões e não recebe exceções.@endif</p>

            @if ($somenteLeitura)
                @include('configuracoes.permissoes.partials.grade', ['grade' => $grade, 'modo' => 'usuario', 'somenteLeitura' => true])
            @else
                <form method="POST" action="{{ route('configuracoes.permissoes.usuario.salvar', $usuario) }}">
                    @csrf
                    @include('configuracoes.permissoes.partials.grade', ['grade' => $grade, 'modo' => 'usuario', 'somenteLeitura' => false])
                    <button type="submit" class="mt-4 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar permissões de {{ $usuario->name }}</button>
                </form>
            @endif
        @endif
    @endif
</x-layouts.app>
