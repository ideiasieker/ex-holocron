<x-layouts.app titulo="WhatsApp Business">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    @if (session('status'))
        <p class="mb-4 rounded-card bg-areia-clara px-4 py-3 text-base text-titulo" role="status">{{ session('status') }}</p>
    @endif

    <section class="mb-6 rounded-card border border-borda p-6">
        <h2 class="mb-2 font-bold uppercase text-titulo">Conexão com a API (modo coexistência)</h2>
        <p class="mb-4 text-base text-texto-secundario">
            O número continua funcionando no aplicativo WhatsApp Business do celular, e o histórico de conversas fica no aplicativo.
            Ative a coexistência no painel da Meta antes de salvar estes dados. Token e segredo são guardados criptografados e nunca voltam para a tela.
        </p>

        <form method="POST" action="{{ route('configuracoes.whatsapp.salvar') }}" class="grid gap-4 md:grid-cols-2">
            @csrf
            @method('PUT')

            <label class="block text-base">
                <span class="mb-1 block font-medium">Número (como aparece)</span>
                <input name="numero_exibicao" value="{{ old('numero_exibicao', $config->numero_exibicao) }}" placeholder="(21) 99999-9999" class="{{ $campo }}">
            </label>

            <label class="block text-base">
                <span class="mb-1 block font-medium">ID do número de telefone (phone_number_id)</span>
                <input name="phone_number_id" value="{{ old('phone_number_id', $config->phone_number_id) }}" class="{{ $campo }}">
            </label>

            <label class="block text-base">
                <span class="mb-1 block font-medium">ID da conta do WhatsApp Business (WABA)</span>
                <input name="waba_id" value="{{ old('waba_id', $config->waba_id) }}" class="{{ $campo }}">
            </label>

            <label class="block text-base">
                <span class="mb-1 block font-medium">Token de acesso {{ $config->access_token ? '(salvo: deixe em branco para manter)' : '' }}</span>
                <input name="access_token" type="password" autocomplete="off" placeholder="{{ $config->access_token ? '••••••••' : '' }}" class="{{ $campo }}">
            </label>

            <label class="block text-base">
                <span class="mb-1 block font-medium">Segredo do app (app_secret) {{ $config->app_secret ? '(salvo: deixe em branco para manter)' : '' }}</span>
                <input name="app_secret" type="password" autocomplete="off" placeholder="{{ $config->app_secret ? '••••••••' : '' }}" class="{{ $campo }}">
            </label>

            <label class="block text-base">
                <span class="mb-1 block font-medium">Token de verificação do webhook</span>
                <input name="verify_token" value="{{ old('verify_token', $config->verify_token) }}" class="{{ $campo }}">
            </label>

            <div class="md:col-span-2 space-y-1 text-base">
                <p class="font-medium text-titulo">URL do webhook (cole no painel da Meta)</p>
                <p class="break-all text-texto-secundario">{{ $urlWebhook }}</p>
            </div>

            <div class="md:col-span-2 flex justify-end">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Salvar configuração</button>
            </div>
        </form>
    </section>

    <div class="grid gap-4 md:grid-cols-3">
        @foreach (['Atendentes' => 'Quem responde pelo número do escritório e em que horário.', 'Tratamentos' => 'Como cada contato é tratado nas mensagens (Sr., Sra., Dr.). Usa a lista de Tratamentos.', 'Respostas' => 'Modelos de resposta rápida para os atendentes.'] as $titulo => $texto)
            <section class="rounded-card border border-borda p-6">
                <h2 class="mb-2 font-bold uppercase text-titulo">{{ $titulo }}</h2>
                <p class="text-base text-texto-secundario">{{ $texto }}</p>
            </section>
        @endforeach
    </div>
</x-layouts.app>
