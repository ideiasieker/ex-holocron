@php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

<x-layouts.app titulo="Meus dados">
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <section data-personalizavel="perfil.dados.bloco_foto" class="mb-6 max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Foto</h2>
        <div class="flex flex-wrap items-center gap-6">
            @if ($usuario->foto_caminho)
                <img src="{{ route('perfil.foto.show', $usuario) }}" alt="Foto de {{ $usuario->name }}" class="size-24 rounded-full object-cover">
            @else
                <span class="flex size-24 items-center justify-center rounded-full bg-acento text-2xl font-semibold text-titulo">{{ mb_strtoupper(mb_substr($usuario->name, 0, 1)) }}</span>
            @endif

            <div class="space-y-3">
                <form method="POST" action="{{ route('perfil.foto.store') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required class="text-base">
                    <button data-personalizavel="perfil.dados.botao_enviar_foto" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Enviar foto</button>
                </form>
                <p class="text-base text-texto-secundario">JPG, PNG ou WEBP, até 3 MB.</p>
                @if ($usuario->foto_caminho)
                    <form method="POST" action="{{ route('perfil.foto.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-base text-acento-forte hover:underline">Remover foto e voltar ao avatar</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('perfil.dados.update') }}" class="max-w-2xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        @method('PUT')
        <div><label for="name" class="mb-1 block text-base font-medium">Nome</label><input id="name" name="name" value="{{ old('name', $usuario->name) }}" required maxlength="255" class="{{ $campo }}"></div>
        <div><label for="email" class="mb-1 block text-base font-medium">E-mail de acesso</label><input id="email" name="email" type="email" value="{{ old('email', $usuario->email) }}" required maxlength="255" class="{{ $campo }}"></div>
        <div class="grid grid-cols-[1fr_6rem] gap-3">
            <div><label for="oab_numero" class="mb-1 block text-base font-medium">OAB (número)</label><input id="oab_numero" name="oab_numero" value="{{ old('oab_numero', $usuario->oab_numero) }}" maxlength="20" class="{{ $campo }}"></div>
            <div><label for="oab_uf" class="mb-1 block text-base font-medium">UF</label><input id="oab_uf" name="oab_uf" value="{{ old('oab_uf', $usuario->oab_uf) }}" maxlength="2" class="{{ $campo }} uppercase"></div>
        </div>
        <button data-personalizavel="perfil.dados.botao_salvar_dados" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar dados</button>
    </form>

    <section data-personalizavel="perfil.dados.bloco_ficha_de_cadastro" class="mt-6 max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Ficha de cadastro</h2>
        <p class="mb-3 text-base text-texto-secundario">Telefone, endereço, documentos e demais dados do seu cadastro de contato.</p>
        @if ($podeEditarFicha)
            <a data-personalizavel="perfil.dados.botao_abrir_minha_ficha" href="{{ route('contatos.edit', $ficha) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Abrir minha ficha</a>
        @else
            <p class="text-base text-texto-suave">Sem permissão para editar a ficha de contato. Fale com o administrador.</p>
        @endif
    </section>

    <section data-personalizavel="perfil.dados.bloco_senha_e_2fa" class="mt-6 max-w-2xl rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 font-semibold text-titulo">Senha e 2FA</h2>
        <p class="mb-3 text-base text-texto-secundario">Troca de senha e autenticador (2FA) ficam em Segurança da conta.</p>
        <a href="{{ route('seguranca') }}" class="text-base text-acento-forte hover:underline">Ir para Segurança da conta</a>
    </section>
</x-layouts.app>
