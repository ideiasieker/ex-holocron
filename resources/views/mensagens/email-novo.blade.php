<x-layouts.app titulo="Novo e-mail">
    @php $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto'; @endphp

    <div class="mb-4 text-base">
        <a href="{{ route('mensagens.index', ['aba' => 'email', 'pasta' => 'enviados']) }}" class="rounded-pill px-3 py-1 hover:bg-acento-suave">← E-mails</a>
    </div>

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($aliases->isEmpty())
        <p class="max-w-3xl rounded-card bg-superficie p-6 text-base text-texto-secundario shadow-suave">Nenhum endereço de e-mail está ligado ao seu usuário. O administrador liga um alias em Configurações › Integrações › E-mail, e então você poderá escrever por aqui.</p>
    @endif
    <fieldset @disabled($aliases->isEmpty()) class="min-w-0 max-w-3xl">
    <form method="POST" action="{{ route('mensagens.email.enviar') }}" enctype="multipart/form-data" class="max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf

        <label class="block text-base">
            <span class="mb-1 block font-medium">Enviar pelo alias</span>
            <select name="alias_id" required class="{{ $campo }}">
                @foreach ($aliases as $alias)
                    <option value="{{ $alias->id }}" @selected(old('alias_id') == $alias->id) @disabled(! $alias->caixa?->ativo)>
                        {{ $alias->endereco }}{{ $alias->nome_exibicao ? ' ('.$alias->nome_exibicao.')' : '' }}{{ $alias->caixa?->ativo ? '' : ' — caixa inativa' }}
                    </option>
                @endforeach
            </select>
        </label>

        {{-- Combo: escolha da lista ou digite outro endereço (vários, separados por vírgula). --}}
        <label class="block text-base">
            <span class="mb-1 block font-medium">Para</span>
            <input name="para" required list="sugestoes-destinatarios" value="{{ old('para') }}" placeholder="Escolha ou digite, separando por vírgula" class="{{ $campo }}">
        </label>

        <label class="block text-base">
            <span class="mb-1 block font-medium">Cópia (opcional)</span>
            <input name="copia" list="sugestoes-destinatarios" value="{{ old('copia') }}" placeholder="Escolha ou digite" class="{{ $campo }}">
        </label>

        <label class="block text-base">
            <span class="mb-1 block font-medium">Cópia oculta (Cco, opcional)</span>
            <input name="copia_oculta" list="sugestoes-destinatarios" value="{{ old('copia_oculta') }}" placeholder="Escolha ou digite" class="{{ $campo }}">
        </label>

        <datalist id="sugestoes-destinatarios">
            @foreach ($sugestoes as $sugestao)
                <option value="{{ $sugestao }}"></option>
            @endforeach
        </datalist>

        <label class="block text-base">
            <span class="mb-1 block font-medium">Assunto</span>
            <input name="assunto" required maxlength="255" value="{{ old('assunto') }}" class="{{ $campo }}">
        </label>

        <label class="block text-base">
            <span class="mb-1 block font-medium">Mensagem</span>
            <textarea name="corpo" required rows="10" maxlength="20000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('corpo') }}</textarea>
        </label>

        {{-- Anexos do OneDrive: busca pelo nome e marca os arquivos. Só pastas que você pode ver. --}}
        <div class="space-y-2 text-base" x-data="{
            termo: '',
            resultados: [],
            selecionados: [],
            erro: '',
            async buscar() {
                if (this.termo.trim().length < 2) { this.resultados = []; return; }
                const resposta = await fetch(@js(route('mensagens.email.anexos')) + '?q=' + encodeURIComponent(this.termo), { headers: { Accept: 'application/json' } });
                const dados = await resposta.json();
                this.erro = dados.erro ?? '';
                this.resultados = dados.arquivos ?? [];
            },
            alternar(arquivo) {
                const existe = this.selecionados.find((a) => a.id === arquivo.id);
                this.selecionados = existe ? this.selecionados.filter((a) => a.id !== arquivo.id) : [...this.selecionados, arquivo];
            },
        }">
            <span class="block font-medium">Anexos do OneDrive</span>
            <input x-model="termo" @input.debounce.400ms="buscar()" type="search" placeholder="Buscar arquivo pelo nome" aria-label="Buscar arquivo no OneDrive" class="{{ $campo }}">
            <p x-show="erro" x-text="erro" class="text-red-700"></p>
            <ul class="max-h-48 space-y-1 overflow-y-auto" x-show="resultados.length">
                <template x-for="arquivo in resultados" :key="arquivo.id">
                    <li>
                        <label class="flex items-center gap-2">
                            <input type="checkbox" :checked="selecionados.some((a) => a.id === arquivo.id)" @change="alternar(arquivo)" class="accent-acento-forte">
                            <span x-text="arquivo.nome"></span>
                        </label>
                    </li>
                </template>
            </ul>
            <ul class="space-y-1">
                <template x-for="arquivo in selecionados" :key="arquivo.id">
                    <li class="flex items-center gap-2 text-texto-secundario">
                        <span x-text="'Anexo: ' + arquivo.nome"></span>
                        <input type="hidden" name="anexos_onedrive[]" :value="arquivo.id">
                    </li>
                </template>
            </ul>
        </div>

        <label class="block text-base">
            <span class="mb-1 block font-medium">Vincular a processo (opcional)</span>
            <select name="processo_id" class="{{ $campo }}">
                <option value="">Sem processo</option>
                @foreach ($processos as $processo)
                    <option value="{{ $processo->id }}" @selected(old('processo_id') == $processo->id)>{{ $processo->numeroCnjFormatado() ?? $processo->objeto }}</option>
                @endforeach
            </select>
        </label>

        <div class="flex justify-end">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="enviar" pequeno class="inline align-[-0.15em]" /> Enviar</button>
        </div>
    </form>
    </fieldset>

    <form method="POST" action="{{ route('mensagens.email.documento') }}" enctype="multipart/form-data" class="mt-6 max-w-3xl space-y-3 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        <h2 class="font-semibold text-titulo">Enviar arquivo para Documentos do cliente</h2>
        <p class="text-base text-texto-secundario">Escolha o processo. O arquivo do seu computador vai para a pasta Documentos do cliente principal dele.</p>
        <label class="block text-base">
            <span class="mb-1 block font-medium">Processo</span>
            <select name="processo_id" required class="{{ $campo }}">
                <option value="">Escolha o processo</option>
                @foreach ($processos as $processo)
                    <option value="{{ $processo->id }}">{{ $processo->numeroCnjFormatado() ?? $processo->objeto }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-base">
            <span class="mb-1 block font-medium">Arquivo (até 4 MB)</span>
            <input name="arquivo" type="file" required class="block w-full text-base">
        </label>
        <label class="block text-base">
            <span class="mb-1 block font-medium">Anexos do computador (até 5 arquivos, 10 MB cada)</span>
            <input name="anexos_arquivos[]" type="file" multiple class="block w-full text-base">
        </label>
        <div class="flex justify-end">
            <button type="submit" class="rounded-pill bg-areia-clara px-5 py-2 text-base font-semibold  hover:bg-acento-suave">Enviar para Documentos</button>
        </div>
    </form>
</x-layouts.app>
