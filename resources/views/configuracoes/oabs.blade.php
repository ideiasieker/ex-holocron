@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $escolhidos = array_map('intval', (array) old('destinatarios', []));
@endphp

<x-layouts.app titulo="OABs monitoradas">
    <p class="mb-6 max-w-3xl text-texto-secundario">
        Advogados e sociedades de advogados pesquisados nos canais de publicação (Comunica e DataJud), e quem recebe as publicações de cada um. A pesquisa automática começa com a integração (Fase 4). Toda publicação aparece na lista de Publicações; quem recebe a OAB pode tratá-la mesmo quando o processo é restrito.
    </p>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    {{-- Advogados do escritório com OAB no cadastro: só falta dizer quem recebe. --}}
    @if ($semDestinatarios->isNotEmpty())
        <section class="mb-6 rounded-card bg-superficie shadow-suave p-6">
            <h2 class="mb-1 font-semibold text-titulo">Advogados do escritório com OAB no cadastro</h2>
            <p class="mb-4 text-base">Diga quem recebe as publicações de cada um para incluí-los na pesquisa.</p>
            <div class="space-y-4">
                @foreach ($semDestinatarios as $advogado)
                    <form method="POST" action="{{ route('configuracoes.integracoes.oabs.store') }}" class="rounded-card bg-superficie p-4">
                        @csrf
                        <input type="hidden" name="origem" value="usuario">
                        <input type="hidden" name="usuario_id" value="{{ $advogado->id }}">
                        <p class="mb-2 font-medium">{{ $advogado->name }} <span class="text-base font-normal text-texto-secundario">· OAB/{{ $advogado->oab_uf }} {{ $advogado->oab_numero }}</span></p>
                        <p class="mb-1 text-base">Quem recebe:</p>
                        <div class="mb-3 grid gap-1 sm:grid-cols-3">
                            @foreach ($usuarios as $usuario)
                                <label class="flex items-center gap-2 text-base">
                                    <input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked($usuario->id === $advogado->id) class="accent-acento-forte">
                                    {{ $usuario->name }}
                                </label>
                            @endforeach
                        </div>
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Incluir na pesquisa</button>
                    </form>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Incluir advogado (do escritório ou de fora) ou sociedade. --}}
    <section class="mb-6 rounded-card bg-superficie p-6 shadow-suave" x-data="{ origem: @js(old('origem', 'usuario')) }">
        <h2 class="mb-4 font-semibold text-titulo">Incluir OAB na pesquisa</h2>

        @if ($errors->nova->any())
            <ul class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700">
                @foreach ($errors->nova->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ route('configuracoes.integracoes.oabs.store') }}" class="space-y-4">
            @csrf
            <div class="flex flex-wrap gap-4 text-base">
                <label class="flex items-center gap-2"><input type="radio" name="origem" value="usuario" x-model="origem" class="accent-acento-forte"> Advogado do escritório</label>
                <label class="flex items-center gap-2"><input type="radio" name="origem" value="externo" x-model="origem" class="accent-acento-forte"> Advogado de fora</label>
                <label class="flex items-center gap-2"><input type="radio" name="origem" value="sociedade" x-model="origem" class="accent-acento-forte"> Sociedade de advogados</label>
            </div>

            <div class="grid gap-4 sm:grid-cols-4">
                <div x-show="origem === 'usuario'" class="sm:col-span-2">
                    <label for="usuario_id" class="{{ $rotulo }}">Advogado</label>
                    <select id="usuario_id" name="usuario_id" :disabled="origem !== 'usuario'" class="{{ $campo }}">
                        <option value="">—</option>
                        @foreach ($usuarios as $usuario)
                            <option value="{{ $usuario->id }}" @selected((int) old('usuario_id') === $usuario->id)>{{ $usuario->name }}{{ $usuario->oab_numero ? ' · OAB/'.$usuario->oab_uf.' '.$usuario->oab_numero : '' }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-base text-texto-secundario">Sem OAB no cadastro do usuário, a informada ao lado vai para o cadastro dele.</p>
                </div>
                <div x-show="origem !== 'usuario'" class="sm:col-span-2">
                    <label for="nome" class="{{ $rotulo }}" x-text="origem === 'sociedade' ? 'Razão social da sociedade' : 'Nome do advogado'"></label>
                    <input id="nome" name="nome" maxlength="255" value="{{ old('nome') }}" :disabled="origem === 'usuario'" class="{{ $campo }}">
                </div>
                <div>
                    <label for="oab_numero" class="{{ $rotulo }}" x-text="origem === 'sociedade' ? 'Registro na OAB' : 'Número da OAB'"></label>
                    <input id="oab_numero" name="oab_numero" maxlength="20" value="{{ old('oab_numero') }}" placeholder="123456" class="{{ $campo }}">
                </div>
                <div>
                    <label for="oab_uf" class="{{ $rotulo }}">Seccional</label>
                    <select id="oab_uf" name="oab_uf" class="{{ $campo }}">
                        <option value="">—</option>
                        @foreach ($ufs as $uf)
                            <option value="{{ $uf }}" @selected(old('oab_uf') === $uf)>{{ $uf }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <fieldset>
                <legend class="{{ $rotulo }}">Quem recebe as publicações</legend>
                <div class="grid gap-1 sm:grid-cols-3">
                    @foreach ($usuarios as $usuario)
                        <label class="flex items-center gap-2 text-base">
                            <input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $escolhidos, true)) class="accent-acento-forte">
                            {{ $usuario->name }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Incluir</button>
        </form>
    </section>

    {{-- OABs na pesquisa --}}
    <section class="space-y-3">
        @forelse ($monitoradas as $oab)
            @php $marcados = $oab->destinatarios->pluck('id')->all(); @endphp
            <article @class(['rounded-card bg-superficie p-6 shadow-suave', 'opacity-70' => ! $oab->ativo])>
                <div class="mb-3 flex flex-wrap items-center gap-3">
                    <h3 class="font-semibold text-titulo">{{ $oab->nomeExibido() }}</h3>
                    <span class="text-base text-texto-secundario">{{ $oab->inscricao() }}</span>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $oab->usuario_id ? 'Do escritório' : $oab->tipo->rotulo().($oab->tipo === \App\Enums\TipoOabMonitorada::Advogado ? ' de fora' : '') }}</span>
                    @unless ($oab->ativo)
                        <span class="rounded-pill bg-areia px-3 py-1 text-base">Pesquisa pausada</span>
                    @endunless
                </div>

                @if ($errors->{'oab'.$oab->id}->any())
                    <p class="mb-2 text-base text-red-700">{{ $errors->{'oab'.$oab->id}->first() }}</p>
                @endif

                <form method="POST" action="{{ route('configuracoes.integracoes.oabs.update', $oab) }}">
                    @csrf
                    @method('PUT')
                    <p class="mb-1 text-base">Quem recebe:</p>
                    <div class="mb-3 grid gap-1 sm:grid-cols-3">
                        @foreach ($usuarios as $usuario)
                            <label class="flex items-center gap-2 text-base">
                                <input type="checkbox" name="destinatarios[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $marcados, true)) class="accent-acento-forte">
                                {{ $usuario->name }}
                            </label>
                        @endforeach
                    </div>
                    <label class="mb-3 flex items-center gap-2 text-base">
                        <input type="hidden" name="ativo" value="0">
                        <input type="checkbox" name="ativo" value="1" @checked($oab->ativo) class="accent-acento-forte">
                        Pesquisar esta OAB
                    </label>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
                    </div>
                </form>

                <details class="mt-3">
                    <summary class="cursor-pointer text-base text-red-700">Tirar da lista</summary>
                    <form method="POST" action="{{ route('configuracoes.integracoes.oabs.destroy', $oab) }}" class="mt-2 flex flex-wrap gap-2">
                        @csrf
                        @method('DELETE')
                        <input name="motivo" required maxlength="500" placeholder="Motivo" class="{{ $campo }} max-w-sm">
                        <button type="submit" class="rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Tirar</button>
                    </form>
                </details>
            </article>
        @empty
            <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma OAB na pesquisa ainda.</p>
        @endforelse
    </section>
</x-layouts.app>
