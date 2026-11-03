@php
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $nomesQualificacao = $qualificacoes->pluck('nome', 'id');
    $podeEditar = auth()->user()->can('casos.editar');
    $podeConverter = $podeEditar && auth()->user()->can('processos.criar') && ! $caso->foiConvertido();

    $abas = [
        'informacoes' => 'Informações',
        'envolvidos' => 'Envolvidos ('.$caso->contatos->count().')',
        'historico' => 'Histórico ('.$caso->historico->count().')',
        'tarefas' => 'Tarefas ('.$caso->tarefas->count().')',
    ];

    $abaComErro = match (true) {
        $errors->envolvido->any(), $errors->has('envolvido') => 'envolvidos',
        default => null,
    };
    $abaInicial = $abaComErro ?? (array_key_exists((string) request('aba'), $abas) ? request('aba') : 'informacoes');
@endphp

<x-layouts.app titulo="Caso">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">{{ $caso->situacao->rotulo() }}</span>
        @if ($caso->acessoRestrito())
            <span class="rounded-pill bg-areia px-3 py-1 text-base">Acesso: {{ $caso->nivel_acesso->rotulo() }}</span>
        @endif
        @if ($caso->foiConvertido())
            <span class="rounded-pill bg-superficie px-3 py-1 text-base">Convertido em processo</span>
        @endif
        @if ($caso->regra_rateio_id === null)
            <span class="rounded-pill bg-amber-100 px-3 py-1 text-base font-medium text-amber-800">Regra de rateio pendente</span>
        @endif

        <x-etiquetas-chips :etiquetas="$caso->etiquetas" />

        <div class="ml-auto flex flex-wrap gap-2">
            @if ($podeConverter)
                <details class="relative" @if ($errors->conversao->any()) open @endif>
                    <summary class="cursor-pointer list-none rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">Converter em processo</summary>
                    <form
                        method="POST"
                        action="{{ route('casos.converter', $caso) }}"
                        x-data="{ tipo: @js(old('tipo', 'judicial')) }"
                        class="absolute right-0 z-10 mt-2 w-96 space-y-3 rounded-card bg-superficie p-4 shadow-suave"
                    >
                        @csrf
                        <p class="text-base text-texto">Envolvidos, responsáveis, acesso e regra de rateio passam ao processo. A descrição do caso vira o objeto. Um caso gera um processo só.</p>

                        @if ($errors->conversao->any())
                            <ul class="rounded-card bg-red-50 px-3 py-2 text-base text-red-700">
                                @foreach ($errors->conversao->all() as $erro)
                                    <li>{{ $erro }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="flex gap-4 text-base">
                            @foreach ($tiposProcesso as $tipo)
                                <label class="flex items-center gap-2"><input type="radio" name="tipo" value="{{ $tipo->value }}" x-model="tipo" class="accent-acento-forte"> {{ $tipo->rotulo() }}</label>
                            @endforeach
                        </div>

                        <div x-show="tipo === 'judicial'">
                            <label for="numero_cnj" class="{{ $rotulo }}">Número CNJ</label>
                            <input id="numero_cnj" name="numero_cnj" :disabled="tipo !== 'judicial'" value="{{ old('numero_cnj') }}" placeholder="0000000-00.0000.0.00.0000" class="{{ $campo }}">
                        </div>

                        <div>
                            <label for="conversao-area" class="{{ $rotulo }}">Área</label>
                            <select id="conversao-area" name="area_id" required class="{{ $campo }}">
                                <option value="">—</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}" @selected((int) old('area_id', $caso->area_id) === $area->id)>{{ $area->nome }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3" x-show="tipo === 'judicial'">
                            <div>
                                <label for="tribunal" class="{{ $rotulo }}">Tribunal</label>
                                <input id="tribunal" name="tribunal" maxlength="30" value="{{ old('tribunal') }}" placeholder="TJRJ" class="{{ $campo }}">
                            </div>
                            <div>
                                <label for="instancia" class="{{ $rotulo }}">Instância</label>
                                <select id="instancia" name="instancia" class="{{ $campo }}">
                                    <option value="">—</option>
                                    @foreach ($instancias as $instancia)
                                        <option value="{{ $instancia->value }}" @selected(old('instancia') === $instancia->value)>{{ $instancia->rotulo() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-2">
                                <label for="orgao_julgador" class="{{ $rotulo }}">Órgão julgador</label>
                                <input id="orgao_julgador" name="orgao_julgador" maxlength="255" value="{{ old('orgao_julgador') }}" class="{{ $campo }}">
                            </div>
                            <div>
                                <label for="data_distribuicao" class="{{ $rotulo }}">Distribuição</label>
                                <input id="data_distribuicao" name="data_distribuicao" type="date" value="{{ old('data_distribuicao') }}" class="{{ $campo }}">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="tipo_acao" class="{{ $rotulo }}">Tipo de ação</label>
                                <input id="tipo_acao" name="tipo_acao" maxlength="255" value="{{ old('tipo_acao') }}" class="{{ $campo }}">
                            </div>
                            <div>
                                <label for="valor_causa" class="{{ $rotulo }}">Valor da causa (R$)</label>
                                <input id="valor_causa" name="valor_causa" inputmode="decimal" value="{{ old('valor_causa') }}" placeholder="10.000,00" class="{{ $campo }}">
                            </div>
                        </div>

                        <button type="submit" class="w-full rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Converter</button>
                    </form>
                </details>
            @endif
            @if ($podeEditar)
                <a href="{{ route('casos.edit', $caso) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
            @endif
            @can('casos.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('casos.destroy', $caso) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base text-texto">O caso sai das listas. O processo gerado por ele continua. Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                        <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir caso</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    <div x-data="{ aba: @js($abaInicial) }">
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Abas da ficha">
            @foreach ($abas as $chave => $titulo)
                <button
                    type="button"
                    @click="aba = '{{ $chave }}'"
                    :class="aba === '{{ $chave }}' ? 'bg-acento font-medium text-titulo' : 'bg-superficie text-texto hover:bg-acento-suave'"
                    class="rounded-pill px-4 py-2 text-base"
                >{{ $titulo }}</button>
            @endforeach
        </nav>

        {{-- Informações --}}
        <div x-show="aba === 'informacoes'" class="grid gap-6 lg:grid-cols-2">
            @if ($caso->atendimento)
                <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                    <h2 class="mb-2 font-semibold text-titulo">Atendimento de origem</h2>
                    <p class="text-base text-texto-secundario">
                        {{ $caso->atendimento->realizado_em?->format('d/m/Y H:i') ?? 'Sem data' }}
                        @if ($caso->atendimento->link_gravacao)
                            · <a href="{{ $caso->atendimento->link_gravacao }}" target="_blank" rel="noopener" class="text-acento-forte hover:underline"><x-icone nome="video" pequeno class="inline align-[-0.15em]" /> Gravação da reunião</a>
                        @elseif ($caso->atendimento->link_meet)
                            · gravação ainda não encontrada no Google (pode levar até 24 horas)
                        @endif
                    </p>
                </section>
            @endif
            <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                <h2 class="mb-2 font-semibold text-titulo">Descrição</h2>
                <p class="whitespace-pre-line text-base">{{ $caso->descricao }}</p>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Dados do caso</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    {!! $dado('Área', $caso->area?->nome) !!}
                    {!! $dado('Responsáveis', $caso->responsaveis->pluck('name')->implode(', ')) !!}
                    {!! $dado('Acesso', $caso->nivel_acesso->rotulo().($caso->equipe ? ' · '.$caso->equipe->nome : '')) !!}
                    {!! $dado('Regra de rateio', auth()->user()->can('gerir-regras-rateio') ? ($caso->regraRateio?->nome ?? 'Pendente') : ($caso->regra_rateio_id ? 'Escolhida' : 'Pendente')) !!}
                    {!! $dado('Aberto em', $caso->created_at->format('d/m/Y H:i')) !!}
                </dl>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Origem e processo</h2>
                <dl class="grid gap-4">
                    <div>
                        <dt class="text-base text-texto-secundario">Origem</dt>
                        <dd class="text-base">
                            @if ($caso->atendimento)
                                <a href="{{ route('atendimentos.show', $caso->atendimento) }}" class="text-acento-forte hover:underline">Atendimento de {{ $caso->atendimento->realizado_em?->format('d/m/Y') ?? 'data não informada' }}</a>
                            @elseif ($caso->atendimento_id)
                                Atendimento excluído
                            @else
                                Aberto direto, sem atendimento
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-base text-texto-secundario">Processo gerado</dt>
                        <dd class="text-base">
                            @if ($caso->processo)
                                <a href="{{ route('processos.show', $caso->processo) }}" class="text-acento-forte hover:underline">{{ $caso->processo->numeroCnjFormatado() ?? 'Extrajudicial' }}</a>
                                <span class="text-texto-secundario">· em {{ $caso->convertido_em?->format('d/m/Y H:i') }}{{ $caso->convertidoPor ? ' por '.$caso->convertidoPor->name : '' }}</span>
                            @else
                                <span class="text-texto-suave">Ainda não virou processo</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        {{-- Envolvidos com a qualificação (D-72) --}}
        <div x-show="aba === 'envolvidos'" x-cloak class="space-y-4">
            @error('envolvido')
                <p class="rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
            @enderror

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <ul class="space-y-2">
                    @foreach ($caso->contatos as $contato)
                        <li class="flex flex-wrap items-center gap-3 text-base">
                            <a href="{{ route('contatos.show', $contato) }}" class="min-w-48 flex-1 font-medium text-acento-forte hover:underline">{{ $contato->nome }}</a>
                            <span>{{ $nomesQualificacao[$contato->pivot->qualificacao_id] ?? '' }}</span>
                            <x-polo-do-vinculo :acao="route('casos.envolvidos.update', [$caso, $contato->pivot->id])" :polo="$contato->pivot->polo" :pode="$podeEditar" />
                            @if ($contato->pivot->principal)
                                <span class="rounded-pill bg-acento-suave px-2 text-base text-acento-forte">principal</span>
                            @endif
                            @if ($podeEditar)
                                <form method="POST" action="{{ route('casos.envolvidos.destroy', [$caso, $contato->pivot->id]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-base text-red-700 hover:underline"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Retirar</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($podeEditar)
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-4 font-semibold text-titulo">Incluir envolvido</h2>
                    <form method="POST" action="{{ route('casos.envolvidos.store', $caso) }}" class="grid gap-4 sm:grid-cols-3">
                        @csrf
                        <div class="sm:col-span-3">
                            <x-seletor-contato nome="contato_id" rotulo="Contato" />
                            @error('contato_id', 'envolvido') <p class="-mt-3 mb-2 text-base text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qualificacao_id" class="{{ $rotulo }}">Qualificação</label>
                            <select id="qualificacao_id" name="qualificacao_id" required class="{{ $campo }}">
                                @foreach ($qualificacoes->where('ativo', true)->whereNull('deleted_at') as $qualificacao)
                                    <option value="{{ $qualificacao->id }}" @selected((int) old('qualificacao_id') === $qualificacao->id)>{{ $qualificacao->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="polo" class="{{ $rotulo }}">Polo</label>
                            <select id="polo" name="polo" class="{{ $campo }}">
                                <option value="">O da qualificação</option>
                                @foreach ($polos as $polo)
                                    <option value="{{ $polo->value }}" @selected(old('polo') === $polo->value)>{{ $polo->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Incluir</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        {{-- Histórico com autor, data e hora (D40) --}}
        <div x-show="aba === 'historico'" x-cloak class="space-y-2">
            @forelse ($caso->historico->sortByDesc('ocorrido_em') as $evento)
                <article class="rounded-card bg-superficie p-4 shadow-suave">
                    <p class="font-medium">{{ $evento->tipo->rotulo() }}</p>
                    <p class="text-base">{{ $evento->descricao }}</p>
                    <p class="mt-1 text-base text-texto-secundario">{{ $evento->usuario?->name ?? 'Sistema' }} · {{ $evento->ocorrido_em->format('d/m/Y H:i') }}</p>
                </article>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Sem eventos.</p>
            @endforelse
        </div>

        {{-- Tarefas do caso --}}
        <div x-show="aba === 'tarefas'" x-cloak class="space-y-2">
            @can('tarefas.criar')
                <div class="flex justify-end"><a data-lightbox href="{{ route('tarefas.create', ['caso' => $caso->codigo_publico]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Nova tarefa</a></div>
            @endcan
            @forelse ($caso->tarefas as $tarefa)
                <a href="{{ route('tarefas.show', $tarefa) }}" class="flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $tarefa->descricao }}</p>
                        <p class="text-base text-texto-secundario">{{ $tarefa->responsaveis->pluck('name')->implode(', ') }}</p>
                    </div>
                    <span class="text-base">{{ $tarefa->data->format('d/m/Y') }}</span>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $tarefa->situacao->rotulo() }}</span>
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma tarefa ligada a este caso. A tela de Tarefas vem no bloco C.</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
