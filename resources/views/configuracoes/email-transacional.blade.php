<x-layouts.app titulo="E-mail transacional">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <p class="mb-6 max-w-3xl text-base text-texto-secundario">
        É por aqui que o Holocron envia as cópias das notificações para os e-mails pessoais. Preencha os dados do servidor de envio do escritório.
        A senha é guardada criptografada e não aparece depois de salva.
    </p>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-base text-acento-forte" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('configuracoes.email-transacional.salvar') }}" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <label class="text-base"><span class="mb-1 block font-medium">Servidor SMTP (MAIL_HOST)</span>
                <input name="servidor" required value="{{ old('servidor', $config?->servidor) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Porta (MAIL_PORT)</span>
                <input name="porta" type="number" required value="{{ old('porta', $config?->porta ?? 587) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Criptografia (MAIL_ENCRYPTION)</span>
                <select name="criptografia" class="{{ $campo }}">
                    @foreach (['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'Nenhuma'] as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected(old('criptografia', $config?->criptografia ?? 'tls') === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select></label>
            <label class="text-base"><span class="mb-1 block font-medium">Usuário (MAIL_USERNAME)</span>
                <input name="usuario" required value="{{ old('usuario', $config?->usuario) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Senha (MAIL_PASSWORD)</span>
                <input name="senha" type="password" autocomplete="new-password" placeholder="{{ $config?->senha ? 'Deixe em branco para manter' : '' }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Remetente (MAIL_FROM_ADDRESS)</span>
                <input name="remetente_endereco" type="email" required value="{{ old('remetente_endereco', $config?->remetente_endereco) }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Nome do remetente (MAIL_FROM_NAME)</span>
                <input name="remetente_nome" value="{{ old('remetente_nome', $config?->remetente_nome ?? 'Holocron') }}" class="{{ $campo }}"></label>
        </div>
        <label class="flex items-center gap-2 text-base"><input type="checkbox" name="ativo" value="1" @checked($config?->ativo) class="accent-acento-forte"> Ativo (enviar as cópias)</label>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
        </div>
    </form>

    <form method="POST" action="{{ route('configuracoes.email-transacional.testar') }}" class="mt-4">
        @csrf
        <button data-personalizavel="configuracoes.email_transacional.botao_enviar_e_mail_de_teste_para_mim" type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base font-medium ring-1 ring-acento hover:bg-acento-suave">Enviar e-mail de teste para mim</button>
    </form>
</x-layouts.app>
