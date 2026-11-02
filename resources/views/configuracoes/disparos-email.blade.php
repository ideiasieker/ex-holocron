<x-layouts.app titulo="Disparos de e-mail">
    @php
        $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto';
        $rotulosDestinatarios = ['cliente' => 'Cliente', 'usuario' => 'Usuário', 'responsavel' => 'Responsável', 'administrador' => 'Administrador'];
        $grupos = $itens->groupBy(fn ($item) => $item['definicao']['grupo']);
    @endphp

    <p class="mb-6 max-w-3xl text-sm text-texto-secundario">
        Configure cada tipo de e-mail automático do Holocron: se está ligado, quem recebe, com quanto tempo de antecedência e o texto.
        Os textos aceitam estas variáveis: @foreach ($variaveis as $variavel => $descricao)<code class="rounded bg-areia-clara px-1">{{ $variavel }}</code> {{ $descricao }}; @endforeach
    </p>

    @if (session('status'))
        <p class="mb-4 rounded-card bg-acento-suave px-4 py-3 text-sm text-acento-forte" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @foreach ($grupos as $grupo => $itensDoGrupo)
        <h2 class="mb-3 mt-6 text-sm font-semibold uppercase tracking-wide text-texto-secundario">{{ $grupo }}</h2>

        @foreach ($itensDoGrupo as $item)
            @php $definicao = $item['definicao']; $config = $item['config']; @endphp
            <form method="POST" action="{{ route('configuracoes.disparos.salvar', $item['tipo']) }}" class="mb-4 max-w-3xl space-y-4 rounded-card bg-superficie p-6 shadow-suave">
                @csrf
                <div>
                    <h3 class="font-semibold text-titulo">{{ $definicao['rotulo'] }}</h3>
                    <p class="text-sm text-texto-secundario">{{ $definicao['descricao'] }}</p>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="ativo" value="1" @checked($config['ativo']) class="accent-acento-forte"> Ligado
                </label>

                @if ($definicao['editavel_destinatarios'])
                    <fieldset class="text-sm">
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
                    <p class="text-sm"><span class="font-medium">Quem recebe:</span> {{ collect($config['destinatarios'])->map(fn ($d) => $rotulosDestinatarios[$d])->implode(', ') }}</p>
                @endif

                @if ($definicao['antecedencia_horas'] !== null)
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium">Antecedência (horas)</span>
                        <input name="antecedencia_horas" type="number" min="1" max="168" required value="{{ old('antecedencia_horas', $config['antecedencia_horas']) }}" class="{{ $campo }} max-w-xs">
                    </label>
                @endif

                <label class="block text-sm">
                    <span class="mb-1 block font-medium">Assunto</span>
                    <input name="assunto" required maxlength="255" value="{{ old('assunto', $config['assunto']) }}" class="{{ $campo }}">
                </label>

                @if ($definicao['corpo'] !== '')
                    <label class="block text-sm">
                        <span class="mb-1 block font-medium">Texto</span>
                        <textarea name="corpo" rows="5" maxlength="5000" class="{{ $campo }} rounded-card">{{ old('corpo', $config['corpo']) }}</textarea>
                    </label>
                @else
                    <p class="text-xs text-texto-secundario">O corpo deste e-mail é montado automaticamente com as tarefas, audiências e publicações do dia.</p>
                @endif

                <button type="submit" class="rounded-pill bg-acento px-5 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Salvar</button>
            </form>
        @endforeach
    @endforeach
</x-layouts.app>
