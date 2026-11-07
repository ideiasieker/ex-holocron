@php
    $editando = $processo->exists;
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $valor = fn (string $nome) => old($nome, $processo->{$nome} instanceof \BackedEnum ? $processo->{$nome}->value : $processo->{$nome});
    $data = fn (string $nome) => old($nome, $processo->{$nome}?->format('Y-m-d'));
    $valorCausa = old('valor_causa', $processo->valor_causa !== null ? number_format((float) $processo->valor_causa, 2, ',', '.') : '');
@endphp

<x-layouts.app :titulo="$editando ? 'Editar processo' : 'Novo processo'">
    @if ($errors->any())
        <div class="mb-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">
            <p class="font-medium">Confira os campos:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        method="POST"
        action="{{ $editando ? route('processos.update', $processo) : route('processos.store') }}"
        x-data="{ tipo: @js($valor('tipo') ?? 'judicial'), nivel: @js($valor('nivel_acesso') ?? 'publico') }"
        class="space-y-6"
    >
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        @if (! $editando && ($atendimentoOrigem ?? null))
            <input type="hidden" name="atendimento_codigo" value="{{ $atendimentoOrigem->codigo_publico }}">
            <p class="rounded-card bg-superficie shadow-suave p-4 text-base text-titulo">Convertendo o atendimento: {{ $atendimentoOrigem->descricao }}. O registro do atendimento passa a acompanhar este processo.</p>
        @endif

        @if (! $editando && ($origem ?? null))
            <input type="hidden" name="vinculo_origem_id" value="{{ $origem->id }}">
            <input type="hidden" name="vinculo_tipo" value="{{ $tipoVinculo->value }}">
            <p class="rounded-card bg-superficie shadow-suave p-4 text-base text-titulo">
                Novo {{ mb_strtolower($tipoVinculo->rotulo()) }} do processo {{ $origem->numeroCnjFormatado() ?? 'extrajudicial' }}. Cliente, área, acesso e responsáveis vêm da origem; mude o que precisar.
            </p>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Identificação</h2>

                <div class="mb-4 flex gap-4 text-base">
                    @foreach ($tipos as $tipo)
                        <label class="flex items-center gap-2"><input type="radio" name="tipo" value="{{ $tipo->value }}" x-model="tipo" class="accent-acento-forte"> {{ $tipo->rotulo() }}</label>
                    @endforeach
                </div>

                <div x-show="tipo === 'judicial'" class="mb-4">
                    <label for="numero_cnj" class="{{ $rotulo }}">Número CNJ</label>
                    <input id="numero_cnj" name="numero_cnj" :disabled="tipo !== 'judicial'" value="{{ old('numero_cnj', $processo->numeroCnjFormatado()) }}" placeholder="0000000-00.0000.0.00.0000" class="{{ $campo }}">
                    <p class="mt-1 text-base text-texto-secundario">Conferido pelos dígitos verificadores. A consulta ao DataJud entra na Fase 4.</p>
                </div>

                @unless ($editando)
                    <x-campo-partes
                        nome="clientes"
                        novos="clientes_novos"
                        rotulo="Clientes"
                        :url="route('contatos.buscar')"
                        :iniciais="$cliente ? [['id' => $cliente->id, 'nome' => $cliente->nome]] : []"
                        tipo-novo="Cliente"
                        ajuda="O primeiro cliente é o principal. Pelo menos um cliente é obrigatório."
                    />
                    @unless ($editando)
                    <label class="mb-4 block text-base">
                        <span class="mb-1 block font-medium">Qualificação do cliente</span>
                        <select name="qualificacao_cliente_id" required class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                            <option value="">Escolha</option>
                            @foreach ($qualificacoes->where('ativo', true)->where('representa_cliente', true) as $qualificacao)
                                <option value="{{ $qualificacao->id }}" @selected((string) old('qualificacao_cliente_id') === (string) $qualificacao->id)>{{ $qualificacao->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    @endunless
                    <x-campo-partes
                        nome="outros_envolvidos"
                        novos="outros_novos"
                        rotulo="Outros envolvidos"
                        :url="route('contatos.buscar')"
                        :iniciais="[]"
                        tipo-novo="Contato"
                        ajuda="Opcional. Pode ter nenhum, um ou vários."
                    />
                    @if (! $editando)
                    <label class="mb-4 block text-base">
                        <span class="mb-1 block font-medium">Qualificação dos outros envolvidos</span>
                        <select name="qualificacao_outros_id" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                            <option value="">Outros envolvidos (padrão)</option>
                            @foreach ($qualificacoes->where('ativo', true)->where('representa_cliente', false) as $qualificacao)
                                <option value="{{ $qualificacao->id }}" @selected((string) old('qualificacao_outros_id') === (string) $qualificacao->id)>{{ $qualificacao->nome }}</option>
                            @endforeach
                        </select>
                    </label>
                    @endif
                    @can('contatos.criar')
                        <p class="-mt-2 mb-4 text-base text-texto-secundario">
                            Não achou? <a href="{{ route('contatos.create') }}" target="_blank" rel="noopener" class="text-titulo hover:underline">Cadastre o contato</a> em outra aba. As outras partes entram na ficha, depois de salvar.
                        </p>
                    @endcan
                @endunless

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="area_id" class="{{ $rotulo }}">Área</label>
                        <select id="area_id" name="area_id" required class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}" @selected((int) $valor('area_id') === $area->id)>{{ $area->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($editando)
                        <div>
                            <label for="situacao" class="{{ $rotulo }}">Situação</label>
                            <select id="situacao" name="situacao" class="{{ $campo }}">
                                @foreach ($situacoes as $situacao)
                                    <option value="{{ $situacao->value }}" @selected($valor('situacao') === $situacao->value)>{{ $situacao->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label for="etapa" class="{{ $rotulo }}">Etapa</label>
                        <select id="etapa" name="etapa" class="{{ $campo }}">
                            @foreach ($etapas as $etapa)
                                <option value="{{ $etapa->value }}" @selected(($valor('etapa') ?: 'fazer') === $etapa->value)>{{ $etapa->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="motivo_conclusao" class="{{ $rotulo }}">Motivo da conclusão <span class="font-normal text-texto-secundario">(obrigatório ao concluir)</span></label>
                        <input id="motivo_conclusao" name="motivo_conclusao" maxlength="255" value="{{ $valor('motivo_conclusao') }}" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="fase" class="{{ $rotulo }}">Fase</label>
                        <input id="fase" name="fase" list="fases" maxlength="40" value="{{ $valor('fase') }}" class="{{ $campo }}">
                        <datalist id="fases">
                            @foreach ($fases as $fase)
                                <option value="{{ $fase }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="tipo_acao" class="{{ $rotulo }}">Tipo de ação</label>
                        <input id="tipo_acao" name="tipo_acao" list="tipos-acao" maxlength="255" value="{{ $valor('tipo_acao') }}" class="{{ $campo }}">
                        <datalist id="tipos-acao">
                            @foreach ($tiposAcao as $tipoAcao)
                                <option value="{{ $tipoAcao }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="assunto" class="{{ $rotulo }}">Assunto</label>
                        <input id="assunto" name="assunto" maxlength="255" value="{{ $valor('assunto') }}" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="valor_causa" class="{{ $rotulo }}">Valor da causa (R$)</label>
                        <input id="valor_causa" name="valor_causa" inputmode="decimal" value="{{ $valorCausa }}" placeholder="10.000,00" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="valor_condenacao" class="{{ $rotulo }}">Valor da condenação (R$)</label>
                        <input id="valor_condenacao" name="valor_condenacao" inputmode="decimal" value="{{ old('valor_condenacao', $processo->valor_condenacao !== null ? number_format((float) $processo->valor_condenacao, 2, ',', '.') : '') }}" placeholder="10.000,00" class="{{ $campo }}">
                    </div>
                </div>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave" x-show="tipo === 'judicial'">
                <h2 class="mb-4 font-semibold text-titulo">Juízo</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tribunal" class="{{ $rotulo }}">Tribunal</label>
                        <input id="tribunal" name="tribunal" maxlength="30" value="{{ $valor('tribunal') }}" placeholder="TJRJ" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="instancia" class="{{ $rotulo }}">Instância</label>
                        <select id="instancia" name="instancia" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($instancias as $instancia)
                                <option value="{{ $instancia->value }}" @selected($valor('instancia') === $instancia->value)>{{ $instancia->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="orgao_julgador" class="{{ $rotulo }}">Órgão julgador</label>
                        <input id="orgao_julgador" name="orgao_julgador" maxlength="255" value="{{ $valor('orgao_julgador') }}" class="{{ $campo }}">
                    </div>
                    <div>
                        <label for="classe_id" class="{{ $rotulo }}">Classe</label>
                        <select id="classe_id" name="classe_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($classes as $classe)
                                <option value="{{ $classe->id }}" @selected((int) $valor('classe_id') === $classe->id)>{{ $classe->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="data_distribuicao" class="{{ $rotulo }}">Distribuição</label>
                        <input id="data_distribuicao" name="data_distribuicao" type="date" value="{{ $data('data_distribuicao') }}" class="{{ $campo }}">
                    </div>
                </div>
            </section>
        </div>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <label for="objeto" class="mb-1 block font-semibold text-titulo">Objeto</label>
            <textarea id="objeto" name="objeto" rows="4" maxlength="20000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ $valor('objeto') }}</textarea>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Responsáveis com papel livre (D-63, D-65). --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-1 font-semibold text-titulo">Responsáveis</h2>
                <p class="mb-4 text-base text-texto-secundario">Marque quem trabalha no processo e, se quiser, o papel de cada um.</p>
                <datalist id="papeis">
                    @foreach ($papeis as $papel)
                        <option value="{{ $papel }}"></option>
                    @endforeach
                </datalist>
                <div class="space-y-2">
                    @foreach ($usuarios as $usuario)
                        @php $marcado = array_key_exists($usuario->id, $responsaveis); @endphp
                        <div class="flex items-center gap-3" x-data="{ marcado: @js($marcado) }">
                            <label class="flex flex-1 items-center gap-2 text-base">
                                <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" x-model="marcado" class="accent-acento-forte">
                                {{ $usuario->name }}
                            </label>
                            <input x-show="marcado" name="papeis[{{ $usuario->id }}]" list="papeis" maxlength="40" value="{{ $responsaveis[$usuario->id] ?? '' }}" placeholder="Papel" aria-label="Papel de {{ $usuario->name }}" class="w-40 rounded-pill bg-areia-clara px-3 py-1 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-1 font-semibold text-titulo">Quem pode ver</h2>
                <p class="mb-4 text-base text-texto-secundario">Privado: só administrador, advogado principal e responsáveis. Todo acesso a processo restrito fica registrado.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nivel_acesso" class="{{ $rotulo }}">Acesso</label>
                        <select id="nivel_acesso" name="nivel_acesso" x-model="nivel" class="{{ $campo }}">
                            @foreach ($niveis as $nivel)
                                <option value="{{ $nivel->value }}">{{ $nivel->rotulo() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="nivel === 'equipe'" x-cloak>
                        <label for="equipe_id" class="{{ $rotulo }}">Equipe</label>
                        <select id="equipe_id" name="equipe_id" class="{{ $campo }}">
                            <option value="">—</option>
                            @foreach ($equipes as $equipe)
                                <option value="{{ $equipe->id }}" @selected((int) $valor('equipe_id') === $equipe->id)>{{ $equipe->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label class="mt-4 flex items-center gap-2 text-base">
                    <input type="hidden" name="segredo_justica" value="0">
                    <input type="checkbox" name="segredo_justica" value="1" @checked((bool) $valor('segredo_justica')) class="accent-acento-forte">
                    Segredo de justiça (fica privado, qualquer que seja o acesso escolhido)
                </label>

                <h2 class="mb-1 mt-6 font-semibold text-titulo">Regra de rateio</h2>
                @can('gerir-regras-rateio')
                    <select id="regra_rateio_id" name="regra_rateio_id" class="{{ $campo }}">
                        @if ($processo->regra_rateio_id === null)
                            <option value="">Pendente</option>
                        @endif
                        @foreach ($regras as $regra)
                            <option value="{{ $regra->id }}" @selected((int) $valor('regra_rateio_id') === $regra->id)>{{ $regra->nome }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-base text-texto-secundario">Sem regra, pagamentos e rateios do processo ficam bloqueados.</p>
                @else
                    <p class="text-base">{{ $processo->regra_rateio_id ? 'Escolhida' : 'Pendente' }} <span class="text-texto-secundario">· escolhida pelo administrador</span></p>
                @endcan
            </section>
        </div>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <x-etiquetas em="processo" :selecionadas="$processo->exists ? $processo->etiquetas->pluck('id')->all() : []" />
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $editando ? 'Salvar' : 'Cadastrar processo' }}</button>
            <a href="{{ $editando ? route('processos.show', $processo) : route('processos.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Cancelar</a>
        </div>
    </form>
</x-layouts.app>
