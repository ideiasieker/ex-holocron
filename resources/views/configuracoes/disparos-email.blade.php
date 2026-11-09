<x-layouts.app titulo="Disparos de e-mail">
    @php
        $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
        $rotulosDestinatarios = ['cliente' => 'Cliente', 'usuario' => 'Usuário', 'responsavel' => 'Responsável', 'administrador' => 'Administrador'];
        $grupos = $itens->groupBy(fn ($item) => $item['definicao']['grupo']);
    @endphp
<div x-data="{ aba: sessionStorage.getItem('aba:'+location.pathname) || '{{ $grupos->keys()->first() ? Str::slug($grupos->keys()->first()) : 'modelos' }}', trocar(n) { this.aba = n; sessionStorage.setItem('aba:'+location.pathname, n) } }">

    <p class="mb-6 max-w-3xl text-base text-texto-secundario">
        Configure cada tipo de e-mail automático do Holocron: se está ligado, quem recebe, com quanto tempo de antecedência e o texto.
        Os textos aceitam estas variáveis: @foreach ($variaveis as $variavel => $descricao)<code class="rounded bg-areia-clara px-1">{{ $variavel }}</code> {{ $descricao }}; @endforeach
    </p>

    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif
    <nav role="tablist" aria-label="Grupos de disparos" class="mb-6 flex flex-wrap gap-2 text-base">
        @foreach ($grupos as $grupo => $itensDoGrupo)
            <button type="button" role="tab" @click="trocar('{{ Str::slug($grupo) }}')" :aria-selected="aba === '{{ Str::slug($grupo) }}'" :class="aba === '{{ Str::slug($grupo) }}' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">{{ $grupo }}</button>
        @endforeach
        <button type="button" role="tab" @click="trocar('modelos')" :aria-selected="aba === 'modelos'" :class="aba === 'modelos' ? 'bg-ativo font-medium text-white' : 'bg-superficie hover:bg-acento-suave'" class="rounded-pill px-4 py-2">Modelos próprios</button>
    </nav>

    @foreach ($grupos as $grupo => $itensDoGrupo)
        <div x-show="aba === '{{ Str::slug($grupo) }}'" x-cloak>
        <h2 class="mb-3 mt-6 text-base font-semibold uppercase tracking-wide text-texto-secundario">{{ $grupo }}</h2>

        @foreach ($itensDoGrupo as $item)
            @php $definicao = $item['definicao']; $config = $item['config']; @endphp
            <form method="POST" action="{{ route('configuracoes.disparos.salvar', $item['tipo']) }}" class="mb-4 max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
                @csrf
                <div>
                    <h3 class="font-semibold text-titulo">{{ $definicao['rotulo'] }}</h3>
                    <p class="text-base text-texto-secundario">{{ $definicao['descricao'] }}</p>
                </div>

                <label class="flex items-center gap-2 text-base">
                    <input type="checkbox" name="ativo" value="1" @checked($config['ativo']) class="accent-acento-forte"> Ligado
                </label>

                @if ($definicao['editavel_destinatarios'])
                    <fieldset class="text-base">
                        <legend class="mb-1 font-medium">Quem recebe</legend>
                        <div class="flex flex-wrap gap-4">
                            @foreach (['responsavel', 'administrador'] as $opcao)
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="destinatarios[]" value="{{ $opcao }}" @checked(in_array($opcao, $config['destinatarios'], true)) class="accent-acento-forte">
                                    {{ $rotulosDestinatarios[$opcao] }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <p class="text-base"><span class="font-medium">Quem recebe:</span> {{ collect($config['destinatarios'])->map(fn ($d) => $rotulosDestinatarios[$d])->implode(', ') }}</p>
                @endif

                @if ($definicao['antecedencia_horas'] !== null)
                    <label class="block text-base">
                        <span class="mb-1 block font-medium">Antecedência (horas)</span>
                        <input name="antecedencia_horas" type="number" min="1" max="168" required value="{{ old('antecedencia_horas', $config['antecedencia_horas']) }}" class="{{ $campo }} max-w-xs">
                    </label>
                @endif

                <label class="block text-base">
                    <span class="mb-1 block font-medium">Assunto</span>
                    <input name="assunto" required maxlength="255" value="{{ old('assunto', $config['assunto']) }}" class="{{ $campo }}">
                </label>

                @if (isset($definicao['secoes_opcionais']))
                    <fieldset class="text-base">
                        <legend class="mb-1 font-medium">Seções que entram no resumo</legend>
                        <div class="flex flex-wrap gap-4">
                            @foreach ($definicao['secoes_opcionais'] as $secao)
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="flex items-center gap-2"><input type="checkbox" name="secoes[]" value="{{ $secao }}" @checked(in_array($secao, old('secoes', $config['secoes'] ?? []), true)) class="accent-acento-forte"> {{ \App\Services\Disparos::SECOES_RESUMO[$secao] }}</label>
                                    <input name="rotulos[{{ $secao }}]" maxlength="80" value="{{ old('rotulos.'.$secao, $config['rotulos'][$secao] ?? '') }}" placeholder="{{ \App\Services\Disparos::SECOES_RESUMO[$secao] }}" aria-label="Título da seção {{ \App\Services\Disparos::SECOES_RESUMO[$secao] }}" class="{{ $campo }} w-64">
                                </div>
                                <div class="ml-7 mt-1 flex flex-col gap-1 text-base">
                                    <label class="flex flex-wrap items-center gap-2 text-texto-secundario">Formato de cada item:
                                        <input name="formatos[{{ $secao }}]" maxlength="300" value="{{ old('formatos.'.$secao, $config['formatos'][$secao] ?? '') }}" placeholder="{{ \App\Support\ResumoEmail::FORMATOS_PADRAO[$secao] }}" aria-label="Formato dos itens de {{ \App\Services\Disparos::SECOES_RESUMO[$secao] }}" class="{{ $campo }} w-96">
                                    </label>
                                    <label class="flex items-center gap-2 text-texto-secundario"><input type="checkbox" name="separadores[{{ $secao }}]" value="1" @checked(old('separadores.'.$secao, $config['separadores'][$secao] ?? false)) class="accent-acento-forte"> Linha separadora entre os itens</label>
                                    <p class="text-texto-secundario">Etiquetas:@foreach (\App\Support\ResumoEmail::ETIQUETAS[$secao] as $etiqueta => $finalidade)<code class="rounded bg-areia-clara px-1">{{ $etiqueta }}</code> {{ $finalidade }}@if (! $loop->last) · @endif @endforeach</p>
                                </div>
                            @endforeach
                        </div>
                        <p class="mt-1 text-texto-secundario">Seções sem itens no dia não aparecem. Se nenhuma seção tiver itens, o resumo não é enviado.</p>
                    </fieldset>
                @endif

                @if ($definicao['corpo'] !== '')
                    <label class="block text-base">
                        <span class="mb-1 block font-medium">Texto</span>
                        <x-editor-email name="corpo" :value="old('corpo', $config['corpo'])" :variaveis="isset($definicao['secoes_opcionais']) ? \App\Services\Disparos::VARIAVEIS_RESUMO : $variaveis" />
                    </label>
                @endif

                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
            </form>
        @endforeach
        </div>
    @endforeach
    <div x-show="aba === 'modelos'" x-cloak>
    <h2 class="mb-3 mt-10 text-base font-semibold uppercase tracking-wide text-texto-secundario">Modelos próprios</h2>
    <p class="mb-4 max-w-3xl text-base text-texto-secundario">Modelos automáticos que você cria. Cada um sai ao cliente com e-mail cadastrado, no momento definido pela antecedência, uma vez por compromisso ou lançamento.</p>

    @foreach ($modelos as $modelo)
        <form method="POST" action="{{ route('configuracoes.disparos.modelos.salvar', $modelo->id) }}" class="mb-4 max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <label class="text-base"><span class="mb-1 block font-medium">Nome</span>
                    <input name="nome" required maxlength="120" value="{{ old('nome', $modelo->nome) }}" class="{{ $campo }}"></label>
                <label class="text-base"><span class="mb-1 block font-medium">Gatilho</span>
                    <select name="gatilho" class="{{ $campo }}">
                        @foreach ($gatilhos as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected($modelo->gatilho === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select></label>
                <label class="text-base"><span class="mb-1 block font-medium">Antecedência (horas)</span>
                    <input name="antecedencia_horas" type="number" min="1" max="720" required value="{{ old('antecedencia_horas', $modelo->antecedencia_horas) }}" class="{{ $campo }}"></label>
                <label class="flex items-end gap-2 text-base pb-2"><input type="checkbox" name="ativo" value="1" @checked($modelo->ativo) class="accent-acento-forte"> Ligado</label>
            </div>
            <label class="block text-base"><span class="mb-1 block font-medium">Assunto</span>
                <input name="assunto" required maxlength="255" value="{{ old('assunto', $modelo->assunto) }}" class="{{ $campo }}"></label>
            <label class="block text-base"><span class="mb-1 block font-medium">Texto</span>
                <x-editor-email name="corpo" :value="old('corpo', $modelo->corpo)" :variaveis="$variaveis" /></label>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
            </div>
        </form>
        <form method="POST" action="{{ route('configuracoes.disparos.modelos.excluir', $modelo->id) }}" class="-mt-2 mb-6 max-w-3xl" onsubmit="return confirm('Excluir este modelo? Os envios já feitos continuam no histórico.')">
            @csrf
            <div class="flex flex-wrap items-center gap-3">
                <input name="motivo" required maxlength="255" placeholder="Motivo da exclusão" class="{{ $campo }} max-w-sm">
                <button type="submit" class="text-base text-red-700 hover:underline">Excluir "{{ $modelo->nome }}"</button>
            </div>
        </form>
    @endforeach

    <h3 class="mb-2 mt-6 font-semibold text-titulo">Novo modelo</h3>
    <form method="POST" action="{{ route('configuracoes.disparos.modelos.criar') }}" class="mb-4 max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
        @csrf
        <div class="grid gap-4 md:grid-cols-2">
            <label class="text-base"><span class="mb-1 block font-medium">Nome</span>
                <input name="nome" required maxlength="120" value="{{ old('nome') }}" class="{{ $campo }}"></label>
            <label class="text-base"><span class="mb-1 block font-medium">Gatilho</span>
                <select name="gatilho" class="{{ $campo }}">
                    @foreach ($gatilhos as $valor => $rotulo)
                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                    @endforeach
                </select></label>
            <label class="text-base"><span class="mb-1 block font-medium">Antecedência (horas)</span>
                <input name="antecedencia_horas" type="number" min="1" max="720" required value="{{ old('antecedencia_horas', 24) }}" class="{{ $campo }}"></label>
            <label class="flex items-end gap-2 text-base pb-2"><input type="checkbox" name="ativo" value="1" class="accent-acento-forte"> Ligado</label>
        </div>
        <label class="block text-base"><span class="mb-1 block font-medium">Assunto</span>
            <input name="assunto" required maxlength="255" value="{{ old('assunto') }}" class="{{ $campo }}"></label>
        <label class="block text-base"><span class="mb-1 block font-medium">Texto</span>
            <x-editor-email name="corpo" :value="old('corpo')" :variaveis="$variaveis" /></label>
        <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Criar modelo</button>
    </form>
    </div>
    </div>
</x-layouts.app>
