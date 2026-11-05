@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $areaTexto = 'block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $designada = $audiencia->situacao === \App\Enums\SituacaoAudiencia::Designada;
    $podeEditar = auth()->user()->can('prazos_audiencias.editar');
    $pendentes = $audiencia->solicitacoes->where('situacao', \App\Enums\SituacaoSolicitacao::Pendente);
    $marcados = $audiencia->responsaveis->pluck('id')->all();
@endphp

<x-layouts.app titulo="Audiência">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">{{ $audiencia->situacao->rotulo() }}</span>
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">{{ $audiencia->modalidade->rotulo() }}</span>
        <x-etiquetas-chips :etiquetas="$audiencia->etiquetas" />
        <a data-personalizavel="prazos.audiencia.botao_adicionar_ao_google_agenda" href="{{ \App\Support\GoogleAgenda::link('Audiência de '.mb_strtolower($audiencia->tipo->rotulo()).($audiencia->processo?->numeroCnjFormatado() ? ' · '.$audiencia->processo->numeroCnjFormatado() : ''), $audiencia->data_hora, null, false, collect([$audiencia->orgao, $audiencia->link ? 'Sala virtual: '.$audiencia->link : null, route('audiencias.show', $audiencia)])->filter()->implode("\n"), $audiencia->local) }}" target="_blank" rel="noopener" class="ml-auto rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="calendario" pequeno class="inline align-[-0.15em]" /> Adicionar ao Google Agenda</a>
        @if ($audiencia->link)
            <a data-personalizavel="prazos.audiencia.botao_entrar_na_sala" href="{{ $audiencia->link }}" target="_blank" rel="noopener" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">Entrar na sala</a>
        @endif
        @can('prazos_audiencias.excluir')
            <details class="relative">
                <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                <form method="POST" action="{{ route('audiencias.destroy', $audiencia) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                    @csrf
                    @method('DELETE')
                    <p class="mb-2 text-base">Excluir é para audiência lançada por engano. Audiência que não vai acontecer recebe o resultado "cancelada". Só o administrador restaura.</p>
                    <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                    <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir audiência</button>
                </form>
            </details>
        @endcan
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    {{-- Tarefas sugeridas conforme o tipo da audiência e o lado do cliente (núcleo D-16). --}}
    @if ($sugestoes !== [] && auth()->user()->can('tarefas.criar'))
        <details class="mb-6 rounded-card bg-superficie shadow-suave p-6" @if ($sugerirTarefa || $errors->sugestoes->any()) open @endif>
            <summary class="cursor-pointer font-semibold text-titulo">Tarefas sugeridas para esta audiência</summary>
            <p class="mt-2 text-base text-texto-secundario">
                Lado do cliente: {{ $poloCliente?->rotulo() ?? 'não informado (informe o polo do cliente nas partes do processo)' }}. Marque, ajuste a data e crie. Os prazos citados não substituem o prazo processual.
            </p>
            @if ($errors->sugestoes->any())
                <p class="mt-2 text-base text-red-700">{{ $errors->sugestoes->first() }}</p>
            @endif
            <form method="POST" action="{{ route('audiencias.tarefas', $audiencia) }}" class="mt-4 space-y-3">
                @csrf
                @foreach ($sugestoes as $sugestao)
                    <div class="flex flex-wrap items-start gap-3 rounded-card bg-superficie p-3">
                        <input type="hidden" name="sugestoes[{{ $sugestao['chave'] }}][criar]" value="0">
                        <input type="checkbox" name="sugestoes[{{ $sugestao['chave'] }}][criar]" value="1" checked aria-label="Criar: {{ $sugestao['descricao'] }}" class="mt-2 accent-acento-forte">
                        <div class="min-w-64 flex-1">
                            <input name="sugestoes[{{ $sugestao['chave'] }}][descricao]" value="{{ $sugestao['descricao'] }}" maxlength="255" aria-label="Descrição" class="{{ $campo }}">
                            @if ($sugestao['detalhes'])
                                <p class="mt-1 text-base text-texto-secundario">{{ $sugestao['detalhes'] }}</p>
                            @endif
                        </div>
                        <input type="date" name="sugestoes[{{ $sugestao['chave'] }}][data]" value="{{ $sugestao['data']->format('Y-m-d') }}" aria-label="Data" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none">
                        <span class="rounded-pill bg-areia-clara px-3 py-2 text-base">{{ $sugestao['prioridade']->rotulo() }}</span>
                    </div>
                @endforeach
                <button data-personalizavel="prazos.audiencia.botao_criar_as_tarefas_marcadas" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Criar as tarefas marcadas</button>
            </form>
        </details>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
            <h2 class="mb-4 text-lg font-semibold text-titulo">{{ $audiencia->tipo->rotulo() }} · {{ $audiencia->data_hora->format('d/m/Y H:i') }}</h2>
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-base text-texto-secundario">Processo</dt>
                    <dd class="text-base">
                        @if ($audiencia->processo)
                            <a href="{{ route('processos.show', $audiencia->processo) }}" class="text-acento-forte hover:underline">{{ $audiencia->processo->numeroCnjFormatado() ?? 'Processo extrajudicial' }}</a>
                        @endif
                    </dd>
                </div>
                {!! $dado('Órgão', $audiencia->orgao) !!}
                {!! \App\Support\MapaLocal::bloco('Local', $audiencia->local) !!}
                {!! $dado('Responsáveis', $audiencia->responsaveis->pluck('name')->implode(', ')) !!}
                {!! $dado('Observações', $audiencia->observacoes) !!}
                @if ($audiencia->resultado)
                    <div class="sm:col-span-3">
                        <dt class="text-base text-texto-secundario">{{ $audiencia->situacao === \App\Enums\SituacaoAudiencia::Realizada ? 'Anotações' : 'Motivo' }}</dt>
                        <dd class="whitespace-pre-line text-base">{{ $audiencia->resultado }}</dd>
                    </div>
                @endif
                @if ($audiencia->audienciaAnterior)
                    <div class="sm:col-span-3 text-base">Redesignada a partir da <a href="{{ route('audiencias.show', $audiencia->audienciaAnterior) }}" class="text-acento-forte hover:underline">audiência de {{ $audiencia->audienciaAnterior->data_hora->format('d/m/Y H:i') }}</a>.</div>
                @endif
                @if ($audiencia->audienciaSeguinte)
                    <div class="sm:col-span-3 text-base">Redesignada para a <a href="{{ route('audiencias.show', $audiencia->audienciaSeguinte) }}" class="text-acento-forte hover:underline">audiência de {{ $audiencia->audienciaSeguinte->data_hora->format('d/m/Y H:i') }}</a>.</div>
                @endif
            </dl>

            @if ($serie->count() > 1)
                <h3 class="mb-2 mt-6 text-base text-texto-secundario">Série recorrente ({{ $serie->count() }} audiências)</h3>
                <ul class="flex flex-wrap gap-2 text-base">
                    @foreach ($serie as $ocorrencia)
                        <li>
                            <a href="{{ route('audiencias.show', $ocorrencia) }}" @class(['rounded-pill px-3 py-1', 'bg-acento font-medium text-titulo' => $ocorrencia->is($audiencia), 'bg-areia-clara hover:bg-acento-suave' => ! $ocorrencia->is($audiencia)])>
                                {{ $ocorrencia->data_hora->format('d/m') }} · {{ $ocorrencia->situacao->rotulo() }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-6">
            {{-- Resultado (D-86a). Redesignar é remarcar. --}}
            @if ($designada && $podeEditar)
                <section data-personalizavel="prazos.audiencia.bloco_resultado" class="rounded-card bg-superficie p-6 shadow-suave" x-data="{ situacao: @js(old('situacao', 'realizada')) }">
                    <h2 class="mb-4 font-semibold text-titulo">Resultado</h2>
                    @if ($errors->resultado->any())
                        <p class="mb-3 text-base text-red-700">{{ $errors->resultado->first() }}</p>
                    @endif
                    <form method="POST" action="{{ route('audiencias.resultado', $audiencia) }}" class="space-y-3">
                        @csrf
                        <div class="flex flex-wrap gap-3 text-base">
                            <label class="flex items-center gap-2"><input type="radio" name="situacao" value="realizada" x-model="situacao" class="accent-acento-forte"> Realizada</label>
                            <label class="flex items-center gap-2"><input type="radio" name="situacao" value="adiada" x-model="situacao" class="accent-acento-forte"> Adiada</label>
                            <label class="flex items-center gap-2"><input type="radio" name="situacao" value="cancelada" x-model="situacao" class="accent-acento-forte"> Cancelada</label>
                        </div>
                        <textarea name="resultado" rows="3" maxlength="10000" :placeholder="situacao === 'realizada' ? 'Anotações (opcional)' : 'Motivo (obrigatório)'" aria-label="Anotações ou motivo" class="{{ $areaTexto }}">{{ old('resultado') }}</textarea>
                        <button data-personalizavel="prazos.audiencia.botao_registrar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Registrar</button>
                    </form>
                    <p class="mt-2 text-base text-texto-secundario">Com nova data, use "Redesignar".</p>
                </section>
            @endif

            @if ($designada)
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-1 font-semibold text-titulo">{{ $decide ? 'Redesignar' : 'Pedir remarcação' }}</h2>
                    <p class="mb-3 text-base text-texto-secundario">{{ $decide ? 'Esta fica "redesignada" e nasce a nova, com os mesmos responsáveis.' : 'O administrador ou o advogado principal decide.' }}</p>
                    @if ($errors->remarcacao->any())
                        <p class="mb-3 text-base text-red-700">{{ $errors->remarcacao->first() }}</p>
                    @endif
                    <details @if ($errors->remarcacao->any()) open @endif>
                        <summary class="cursor-pointer text-base text-acento-forte">Abrir formulário</summary>
                        <form method="POST" action="{{ route('audiencias.remarcar', $audiencia) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label for="nova-data" class="{{ $rotulo }}">Nova data e hora</label>
                                <input id="nova-data" name="data_hora" type="datetime-local" required value="{{ old('data_hora') }}" class="{{ $campo }}">
                            </div>
                            <div>
                                <label for="nova-modalidade" class="{{ $rotulo }}">Modalidade</label>
                                <select id="nova-modalidade" name="modalidade" class="{{ $campo }}">
                                    @foreach ($modalidades as $modalidade)
                                        <option value="{{ $modalidade->value }}" @selected(old('modalidade', $audiencia->modalidade->value) === $modalidade->value)>{{ $modalidade->rotulo() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <input name="local" maxlength="255" value="{{ old('local', $audiencia->local) }}" placeholder="Local" aria-label="Local" class="{{ $campo }}">
                            <input name="link" type="url" maxlength="255" value="{{ old('link', $audiencia->link) }}" placeholder="Link (https://)" aria-label="Link" class="{{ $campo }}">
                            <input name="motivo" required maxlength="1000" value="{{ old('motivo') }}" placeholder="Motivo" aria-label="Motivo" class="{{ $campo }}">
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $decide ? 'Redesignar' : 'Enviar pedido' }}</button>
                        </form>
                    </details>
                </section>
            @endif

            @if ($podeEditar)
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <details>
                        <summary class="cursor-pointer font-semibold text-titulo">Responsáveis, órgão e observações</summary>
                        <form method="POST" action="{{ route('audiencias.update', $audiencia) }}" class="mt-3 space-y-3">
                            @csrf
                            @method('PUT')
                            <div class="space-y-1">
                                @foreach ($usuarios as $usuario)
                                    <label class="flex items-center gap-2 text-base">
                                        <input type="checkbox" name="responsaveis[]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $marcados, true)) class="accent-acento-forte">
                                        {{ $usuario->name }}
                                    </label>
                                @endforeach
                            </div>
                            <x-etiquetas em="audiencia" :selecionadas="$audiencia->etiquetas->pluck('id')->all()" />
                            <input name="orgao" maxlength="255" value="{{ $audiencia->orgao }}" placeholder="Órgão" aria-label="Órgão" class="{{ $campo }}">
                            <textarea name="observacoes" rows="2" maxlength="5000" placeholder="Observações" aria-label="Observações" class="{{ $areaTexto }}">{{ $audiencia->observacoes }}</textarea>
                            <button data-personalizavel="prazos.audiencia.botao_salvar" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Salvar</button>
                        </form>
                    </details>
                </section>
            @endif
        </div>
    </div>

    @if ($pendentes->isNotEmpty())
        <section data-personalizavel="prazos.audiencia.bloco_pedidos_de_remarcacao_pendentes" class="mt-6 rounded-card bg-amber-100 p-6">
            <h2 class="mb-3 font-semibold text-amber-900">Pedidos de remarcação pendentes</h2>
            @foreach ($pendentes as $solicitacao)
                <div class="mb-3">
                    @include('prazos-audiencias.partes.proposta', ['solicitacao' => $solicitacao, 'ePrazo' => false, 'usuarios' => $usuarios])
                    <p class="text-base">Motivo: {{ $solicitacao->motivo }} · {{ $solicitacao->solicitante?->name }}, {{ $solicitacao->created_at->format('d/m/Y H:i') }}</p>
                    @if ($decide)
                        @include('prazos-audiencias.partes.decidir', ['solicitacao' => $solicitacao])
                    @endif
                </div>
            @endforeach
        </section>
    @endif
</x-layouts.app>
