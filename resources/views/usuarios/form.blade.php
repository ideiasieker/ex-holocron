@php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

<x-layouts.app :titulo="$usuario ? 'Editar '.$usuario->name : 'Novo usuário'">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ $usuario ? route('usuarios.update', $usuario) : route('usuarios.store') }}" class="max-w-2xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        @if ($usuario) @method('PUT') @endif
        <div><label for="name" class="mb-1 block text-base font-medium">Nome</label><input id="name" name="name" value="{{ old('name', $usuario?->name) }}" required maxlength="255" class="{{ $campo }}"></div>
        @php
            $comunicacaoAtual = $usuario && $usuario->emailDeComunicacao() !== $usuario->email ? $usuario->emailDeComunicacao() : '';
        @endphp
        <div>
            <label for="email" class="mb-1 block text-base font-medium">E-mail de acesso</label>
            <input id="email" name="email" type="email" value="{{ old('email', $usuario?->email) }}" required maxlength="255" class="{{ $campo }}">
            <p class="mt-1 text-base text-texto-secundario">Para entrar no Holocron e recuperar a senha. Só o administrador altera.</p>
        </div>
        <div>
            <label for="email_comunicacao" class="mb-1 block text-base font-medium">E-mail de comunicações</label>
            <input id="email_comunicacao" name="email_comunicacao" type="email" value="{{ old('email_comunicacao', $comunicacaoAtual) }}" maxlength="255" class="{{ $campo }}">
            <p class="mt-1 text-base text-texto-secundario">Recebe os resumos da manhã e do fim do dia. Em branco, usa o e-mail de acesso.</p>
        </div>
        <div>
            <label for="perfil" class="mb-1 block text-base font-medium">Perfil</label>
            <select id="perfil" name="perfil" required class="{{ $campo }}">
                @foreach (\App\Enums\Perfil::cases() as $perfil)
                    <option value="{{ $perfil->value }}" @selected(old('perfil', $usuario?->perfil?->value) === $perfil->value)>{{ $perfil->rotulo() }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-[1fr_6rem] gap-3">
            <div><label for="oab_numero" class="mb-1 block text-base font-medium">OAB (número)</label><input id="oab_numero" name="oab_numero" value="{{ old('oab_numero', $usuario?->oab_numero) }}" maxlength="20" class="{{ $campo }}"></div>
            <div><label for="oab_uf" class="mb-1 block text-base font-medium">UF</label><input id="oab_uf" name="oab_uf" value="{{ old('oab_uf', $usuario?->oab_uf) }}" maxlength="2" class="{{ $campo }} uppercase"></div>
        </div>
        @if ($usuario)
            <label class="flex items-center gap-2 text-base"><input type="checkbox" name="ativo" value="1" @checked(old('ativo', $usuario->ativo)) class="accent-acento-forte"> Ativo (desativado não entra no sistema)</label>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label for="password" class="mb-1 block text-base font-medium">Nova senha</label><input id="password" name="password" type="password" autocomplete="new-password" class="{{ $campo }}"></div>
                <div><label for="password_confirmation" class="mb-1 block text-base font-medium">Confirmar a nova senha</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $campo }}"></div>
            </div>
            <p class="text-base text-texto-secundario">Em branco, a senha não muda. Ao definir uma senha aqui, o usuário não precisa informar o código do 2FA. Mínimo de 8 caracteres, com uma letra maiúscula e um caractere especial.</p>
        @else
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label for="password" class="mb-1 block text-base font-medium">Senha</label><input id="password" name="password" type="password" autocomplete="new-password" class="{{ $campo }}"></div>
                <div><label for="password_confirmation" class="mb-1 block text-base font-medium">Confirmar a senha</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $campo }}"></div>
            </div>
            <p class="text-base text-texto-secundario">Mínimo de 8 caracteres, com uma letra maiúscula e um caractere especial. Em branco, o usuário recebe por e-mail o link para criar a senha. Na primeira entrada, ele cadastra o autenticador (2FA) e depois pode trocar a senha em Segurança da conta.</p>
        @endif
        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
        @if ($usuario)
            <a href="{{ route('usuarios.pastas', $usuario) }}" class="ml-3 text-base text-titulo hover:underline"><x-icone nome="pasta" pequeno class="inline align-[-0.15em]" /> Pastas em Arquivos</a>
        @endif
    </form>
    @if ($usuario && isset($ficha))
        <section class="mt-6 max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">Ficha de cadastro</h2>
            <p class="mb-3 text-base text-texto-secundario">Informações pessoais, complementares e documentação, com as mesmas abas da ficha de contato.</p>
            <a href="{{ route('contatos.edit', $ficha) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Abrir ficha</a>
        </section>

        @if (! $usuario->is(auth()->user()))
            <section class="mt-6 max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-1 font-semibold text-titulo">Remover usuário</h2>
                <p class="mb-3 text-base text-texto-secundario">O usuário deixa de entrar no sistema. O que estiver ligado à conta dele (responsável, criador, participante) passa para o advogado principal.</p>
                <form method="POST" action="{{ route('usuarios.destroy', $usuario) }}" class="flex flex-wrap items-end gap-3" onsubmit="return confirm('Remover {{ $usuario->name }}? Esta ação não apaga dados, mas tira o acesso da conta.')">
                    @csrf
                    @method('DELETE')
                    <div class="min-w-64 flex-1">
                        <label for="motivo" class="mb-1 block text-base font-medium">Motivo</label>
                        <input id="motivo" name="motivo" required maxlength="255" class="{{ $campo }}">
                    </div>
                    <button type="submit" class="rounded-pill bg-red-600 px-4 py-2 text-base font-semibold text-white hover:bg-red-700">Remover usuário</button>
                </form>
            </section>
        @endif
    @endif
</x-layouts.app>
