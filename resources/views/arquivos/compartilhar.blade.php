@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $papel = fn (array $acesso): string => in_array('write', $acesso['roles'] ?? [], true) ? 'Leitura e escrita' : 'Só leitura';
@endphp

<x-layouts.app titulo="Compartilhar">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <h2 class="flex-1 font-semibold text-titulo">{{ isset($arquivo['folder']) ? '📁' : '📄' }} {{ $arquivo['name'] }}</h2>
        <a data-personalizavel="arquivos.compartilhar.botao_voltar_a_pasta" href="{{ route('arquivos.index', [...$contexto, 'pasta' => $pasta]) }}" class="rounded-pill bg-superficie px-4 py-2 text-base ring-1 ring-acento hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à pasta</a>
    </div>

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    {{-- Link recém-criado, com botão de copiar. --}}
    @if (session('link_novo'))
        <section class="mb-6 rounded-card bg-superficie shadow-suave p-4" x-data="{ copiado: false }">
            <p class="mb-2 text-base font-medium text-titulo">Link criado</p>
            <div class="flex flex-wrap gap-2">
                <input readonly value="{{ session('link_novo') }}" x-ref="link" onclick="this.select()" aria-label="Link" class="{{ $campo }} min-w-64 flex-1 bg-superficie">
                <button type="button" @click="navigator.clipboard.writeText($refs.link.value); copiado = true" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto" x-text="copiado ? 'Copiado' : 'Copiar link'"></button>
            </div>
        </section>
    @endif

    @if ($somenteLeitura)
        <p class="mb-6 rounded-pill bg-amber-100 px-4 py-2 text-base text-amber-900">Este ambiente só lê o OneDrive: compartilhar é feito em produção.</p>
    @else
        <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave" x-data="{ forma: @js(old('forma', 'link')) }">
            <h3 class="mb-4 font-semibold text-titulo">Novo compartilhamento</h3>
            <form method="POST" action="{{ route('arquivos.compartilhar.criar', $contexto) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="item" value="{{ $arquivo['id'] }}">
                <input type="hidden" name="pasta" value="{{ $pasta }}">

                <div class="flex flex-wrap gap-4 text-base">
                    <label class="flex items-center gap-2"><input type="radio" name="forma" value="link" x-model="forma" class="accent-acento-forte"> Gerar link</label>
                    <label class="flex items-center gap-2"><input type="radio" name="forma" value="pessoas" x-model="forma" class="accent-acento-forte"> Convidar pessoas pelo e-mail</label>
                </div>

                <fieldset>
                    <legend class="mb-1 text-base font-medium">Permissão</legend>
                    <div class="flex flex-wrap gap-4 text-base">
                        <label class="flex items-center gap-2"><input type="radio" name="permissao" value="leitura" @checked(old('permissao', 'leitura') === 'leitura') class="accent-acento-forte"> Só leitura (visualizar e baixar)</label>
                        <label class="flex items-center gap-2"><input type="radio" name="permissao" value="escrita" @checked(old('permissao') === 'escrita') class="accent-acento-forte"> Leitura e escrita</label>
                    </div>
                </fieldset>

                <fieldset x-show="forma === 'link'">
                    <legend class="mb-1 text-base font-medium">Quem abre o link</legend>
                    <div class="flex flex-wrap gap-4 text-base">
                        <label class="flex items-center gap-2"><input type="radio" name="escopo" value="anonymous" @checked(old('escopo', 'anonymous') === 'anonymous') class="accent-acento-forte"> Qualquer pessoa com o link</label>
                        <label class="flex items-center gap-2"><input type="radio" name="escopo" value="organization" @checked(old('escopo') === 'organization') class="accent-acento-forte"> Só quem é do escritório</label>
                    </div>
                </fieldset>

                <div x-show="forma === 'pessoas'" x-cloak class="space-y-3">
                    <div>
                        <label for="emails" class="mb-1 block text-base font-medium">E-mails (separados por vírgula)</label>
                        <input id="emails" name="emails" value="{{ old('emails') }}" maxlength="2000" placeholder="cliente@exemplo.com, perito@exemplo.com" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="mensagem" class="mb-1 block text-base font-medium">Mensagem do convite (opcional)</label>
                        <input id="mensagem" name="mensagem" value="{{ old('mensagem') }}" maxlength="1000" class="{{ $campo }}">
                    </div>
                    <p class="text-base text-texto-secundario">A pessoa recebe o convite do OneDrive e entra com a conta Microsoft dela.</p>
                </div>

                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto" x-text="forma === 'link' ? 'Gerar link' : 'Enviar convite'"></button>
            </form>
        </section>
    @endif

    {{-- Quem já tem acesso. --}}
    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h3 class="mb-4 font-semibold text-titulo">Quem já tem acesso</h3>
        @if ($erro)
            <p class="text-base text-red-700">{{ $erro }}</p>
        @endif
        <ul class="space-y-3">
            @forelse ($acessos as $acesso)
                <li class="flex flex-wrap items-center gap-3 text-base" x-data="{ copiado: false }">
                    @if (isset($acesso['link']))
                        <span class="flex-1">🔗 Link · {{ ($acesso['link']['scope'] ?? '') === 'organization' ? 'só do escritório' : 'qualquer pessoa' }} · {{ $papel($acesso) }}</span>
                        @if (! empty($acesso['link']['webUrl']))
                            <input type="hidden" x-ref="link" value="{{ $acesso['link']['webUrl'] }}">
                            <button type="button" @click="navigator.clipboard.writeText($refs.link.value); copiado = true" class="text-base text-acento-forte hover:underline" x-text="copiado ? 'Copiado' : 'Copiar link'"></button>
                        @endif
                    @else
                        <span class="flex-1">👤 {{ $acesso['grantedToV2']['user']['email'] ?? $acesso['grantedToV2']['user']['displayName'] ?? ($acesso['invitation']['email'] ?? 'Pessoa') }} · {{ $papel($acesso) }}</span>
                    @endif
                    @if (! $somenteLeitura)
                        <form method="POST" action="{{ route('arquivos.compartilhar.desativar', $contexto) }}">
                            @csrf
                            <input type="hidden" name="item" value="{{ $arquivo['id'] }}">
                            <input type="hidden" name="permissao" value="{{ $acesso['id'] }}">
                            <input type="hidden" name="pasta" value="{{ $pasta }}">
                            <button type="submit" class="text-base text-red-700 hover:underline">Desativar acesso</button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="text-base text-texto-suave">Ninguém de fora tem acesso direto a este item.</li>
            @endforelse
        </ul>
        <p class="mt-4 text-base text-texto-secundario">Desativar só corta o acesso; nenhum arquivo é apagado. Acessos herdados de pastas acima não aparecem aqui.</p>
    </section>
</x-layouts.app>
