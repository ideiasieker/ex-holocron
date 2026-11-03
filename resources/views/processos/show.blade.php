@php
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $nomesQualificacao = $qualificacoes->pluck('nome', 'id');
    $podeEditar = auth()->user()->can('processos.editar');
    $titulo = $processo->numeroCnjFormatado() ?? 'Processo extrajudicial';

    $abas = [
        'informacoes' => 'Informações',
        'partes' => 'Partes ('.$processo->contatos->count().')',
        'equipe' => 'Equipe',
        'andamentos' => 'Linha do tempo ('.$linhaDoTempo->count().')',
        'agenda' => 'Prazos e audiências ('.($processo->prazos->count() + $processo->audiencias->count()).')',
        'tarefas' => 'Tarefas ('.$processo->tarefas->count().')',
        ...($lancamentos !== null ? ['financeiro' => 'Financeiro ('.$lancamentos->count().')'] : []),
    ];

    $abaComErro = match (true) {
        $errors->parte->any(), $errors->has('parte') => 'partes',
        $errors->advogado->any() => 'equipe',
        $errors->andamento->any() => 'andamentos',
        default => null,
    };
    $abaInicial = $abaComErro ?? (array_key_exists((string) request('aba'), $abas) ? request('aba') : 'informacoes');
@endphp

<x-layouts.app :titulo="$titulo">
@php
                $origem = $processo->vinculoDeOrigem;
                $vinculadosVisiveis = $processo->vinculados->filter(fn ($vinculo) => $vinculo->processo && $vinculo->processo->visivelPara(auth()->user()));
                $nomeProcesso = fn ($item) => $item->numeroCnjFormatado() ?? 'Extrajudicial · '.\Illuminate\Support\Str::limit((string) $item->objeto, 50);
@endphp
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">{{ $processo->situacao->rotulo() }}</span>
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">{{ $processo->tipo->rotulo() }}</span>
        <x-etiquetas-chips :etiquetas="$processo->etiquetas" />
        @php($principal = $processo->contatos()->orderByPivot('principal', 'desc')->first())
        <p class="mt-2 text-base"><span class="text-texto-secundario">Palavra de segurança:</span>
            <strong class="text-titulo">{{ $principal ? (\App\Services\PalavrasSeguranca::doContato($principal)?->palavra ?? 'será gerada com o primeiro contrato') : 'sem cliente' }}</strong></p>
        <p class="mt-2 text-base"><a href="{{ route('processos.exito', $processo) }}" class="text-acento-forte hover:underline">Honorário de êxito</a></p>
        @if ($processo->segredo_justica)
            <span class="rounded-pill bg-areia px-3 py-1 text-base">Segredo de justiça</span>
        @elseif ($processo->acessoRestrito())
            <span class="rounded-pill bg-areia px-3 py-1 text-base">Acesso: {{ $processo->nivel_acesso->rotulo() }}</span>
        @endif
        @if ($processo->regra_rateio_id === null)
            <span class="rounded-pill bg-amber-100 px-3 py-1 text-base font-medium text-amber-800">Regra de rateio pendente</span>
        @endif

        <div class="ml-auto flex flex-wrap gap-2">
            @can('documentos.acessar')
                <a href="{{ route('arquivos.index', ['processo' => $processo->codigo_publico]) }}" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">Arquivos</a>
            @endcan
            <form method="POST" action="{{ route('processos.importante', $processo) }}">
                @csrf
                <button type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave" title="Marcação só sua">
                    {{ $importante ? '★ Importante' : '☆ Marcar como importante' }}
                </button>
            </form>
            <form method="POST" action="{{ route('processos.favorito', $processo) }}">
                @csrf
                <button type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave" title="Favorito só seu">
                    {{ $favorito ? '♥ Favorito' : '♡ Favoritar' }}
                </button>
            </form>
            @if ($podeEditar)
                <a href="{{ route('processos.edit', $processo) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
            @endif
            @can('processos.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('processos.destroy', $processo) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base text-texto">O processo sai das listas. Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                        <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir processo</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    {{-- Conflito de interesse: alerta para análise, não bloqueia (D-17, D-17a). --}}
    @foreach ($alertas as $alerta)
        <div class="mb-4 rounded-card bg-amber-100 p-4 text-base text-amber-900" role="alert">
            <p class="font-semibold">Possível conflito de interesse: {{ $alerta['contato']->nome }}</p>
            <p>Este contato aparece como cliente e como parte contrária em registros do escritório visíveis para você.</p>
        </div>
    @endforeach

    <div x-data="{ aba: @js($abaInicial) }">
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Abas da ficha">
            @foreach ($abas as $chave => $tituloAba)
                <button
                    type="button"
                    @click="aba = '{{ $chave }}'"
                    :class="aba === '{{ $chave }}' ? 'bg-acento font-medium text-titulo' : 'bg-superficie text-texto hover:bg-acento-suave'"
                    class="rounded-pill px-4 py-2 text-base"
                >{{ $tituloAba }}</button>
            @endforeach
        </nav>

        {{-- Informações --}}
        <div x-show="aba === 'informacoes'" class="grid gap-6 lg:grid-cols-2">
            @if ($processo->caso?->atendimento)
                <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                    <h2 class="mb-2 font-semibold text-titulo">Atendimento de origem</h2>
                    <p class="text-base text-texto-secundario">
                        {{ $processo->caso->atendimento->realizado_em?->format('d/m/Y H:i') ?? 'Sem data' }}
                        @if ($processo->caso->atendimento->link_gravacao)
                            · <a href="{{ $processo->caso->atendimento->link_gravacao }}" target="_blank" rel="noopener" class="text-acento-forte hover:underline"><x-icone nome="video" pequeno class="inline align-[-0.15em]" /> Gravação da reunião</a>
                        @elseif ($processo->caso->atendimento->link_meet)
                            · gravação ainda não encontrada no Google (pode levar até 24 horas)
                        @endif
                    </p>
                </section>
            @endif
            <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                <h2 class="mb-2 font-semibold text-titulo">Monitoramento</h2>
                @if ($monitoramento)
                    <p class="text-base text-texto-secundario">
                        {{ $monitoramento->ativo ? 'Monitorado no DataJud' : 'Monitoramento pausado' }}
                        · última consulta: {{ $monitoramento->ultima_consulta_em?->format('d/m/Y H:i') ?? 'ainda não consultado' }}
                        @if ($monitoramento->ultimo_erro)
                            · <span class="text-red-700">erro na última consulta: {{ $monitoramento->ultimo_erro }}</span>
                        @endif
                    </p>
                @else
                    <p class="text-base text-texto-secundario">Sem monitoramento automático: só processos judiciais com número CNJ válido entram no DataJud.</p>
                @endif
            </section>
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Dados do processo</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    {!! $dado('Número CNJ', $processo->numeroCnjFormatado()) !!}
                    {!! $dado('Área', $processo->area?->nome) !!}
                    {!! $dado('Tipo de ação', $processo->tipo_acao) !!}
                    {!! $dado('Assunto', $processo->assunto) !!}
                    {!! $dado('Fase', $processo->fase) !!}
                    {!! $dado('Valor da causa', $processo->valor_causa !== null ? \App\Support\Avisos::dinheiro($processo->valor_causa) : null) !!}
                    @if ($processo->tipo === \App\Enums\TipoProcesso::Judicial)
                        {!! $dado('Tribunal', $processo->tribunal) !!}
                        {!! $dado('Instância', $processo->instancia?->rotulo()) !!}
                        {!! $dado('Órgão julgador', $processo->orgao_julgador) !!}
                        {!! $dado('Classe', $processo->classe?->nome) !!}
                        {!! $dado('Distribuição', $processo->data_distribuicao?->format('d/m/Y')) !!}
                    @endif
                </dl>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Acesso e origem</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    {!! $dado('Acesso', $processo->nivel_acesso->rotulo().($processo->equipe ? ' · '.$processo->equipe->nome : '')) !!}
                    {!! $dado('Segredo de justiça', $processo->segredo_justica ? 'Sim' : 'Não') !!}
                    {!! $dado('Regra de rateio', auth()->user()->can('gerir-regras-rateio') ? ($processo->regraRateio?->nome ?? 'Pendente') : ($processo->regra_rateio_id ? 'Escolhida' : 'Pendente')) !!}
                    <div>
                        <dt class="text-base text-texto-secundario">Origem</dt>
                        <dd class="text-base">
                            @if ($processo->caso)
                                <a href="{{ route('casos.show', $processo->caso) }}" class="text-acento-forte hover:underline">Convertido de um caso</a>
                            @else
                                Cadastrado direto
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                <h2 class="mb-2 font-semibold text-titulo">Objeto</h2>
                <p class="whitespace-pre-line text-base">{{ $processo->objeto ?: '—' }}</p>
            </section>

            {{-- Recursos, desdobramentos e apensos. Processo que a pessoa não pode ver não aparece (D-66). --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                <h2 class="mb-4 font-semibold text-titulo">Recursos, desdobramentos e apensos</h2>
                @if ($podeEditar && auth()->user()->can('processos.criar'))
                    <a href="{{ route('processos.consulta', ['principal' => $processo->codigo_publico]) }}" class="-mt-2 mb-4 inline-block text-base text-acento-forte hover:underline">Buscar recursos e outros processos nos tribunais</a>
                @endif

                @php($origem = $processo->vinculoDeOrigem)
                @if ($origem && $origem->principal && $origem->principal->visivelPara(auth()->user()))
                    <p class="mb-4 text-base">
                        Este processo é {{ mb_strtolower($origem->tipo->rotulo()) }} de
                        <a href="{{ route('processos.show', $origem->principal) }}" class="font-medium text-acento-forte hover:underline">{{ $nomeProcesso($origem->principal) }}</a>.
                        @if ($podeEditar)
                            <form method="POST" action="{{ route('processos.vinculos.destroy', [$processo, $origem->id]) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ml-2 text-base text-red-700 hover:underline">Desfazer vínculo</button>
                            </form>
                        @endif
                    </p>
                @endif

                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ($tiposVinculo as $tipoVinculo)
                        <div>
                            <h3 class="mb-2 text-base text-texto-secundario">{{ $tipoVinculo === \App\Enums\TipoVinculoProcesso::Apenso ? 'Apensos' : $tipoVinculo->rotulo().'s' }}</h3>
                            <ul class="space-y-1 text-base">
                                @forelse ($vinculadosVisiveis->where('tipo', $tipoVinculo) as $vinculo)
                                    <li>
                                        <a href="{{ route('processos.show', $vinculo->processo) }}" class="text-acento-forte hover:underline">{{ $nomeProcesso($vinculo->processo) }}</a>
                                        @if ($vinculo->observacao) <span class="text-texto-secundario">· {{ $vinculo->observacao }}</span> @endif
                                        @if ($podeEditar)
                                            <form method="POST" action="{{ route('processos.vinculos.destroy', [$processo, $vinculo->id]) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="ml-1 text-base text-red-700 hover:underline">Desfazer</button>
                                            </form>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-texto-suave">Nenhum.</li>
                                @endforelse
                            </ul>
                            @if ($podeEditar && auth()->user()->can('processos.criar'))
                                <a href="{{ route('processos.create', ['origem' => $processo->codigo_publico, 'vinculo' => $tipoVinculo->value]) }}" class="mt-2 inline-block text-base text-acento-forte hover:underline" title="{{ $tipoVinculo->ajuda() }}">+ Cadastrar {{ mb_strtolower($tipoVinculo->rotulo()) }} novo</a>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($podeEditar)
                    <details class="mt-4" @if ($errors->vinculo->any()) open @endif>
                        <summary class="cursor-pointer text-base text-acento-forte">Vincular um processo já cadastrado</summary>
                        <form method="POST" action="{{ route('processos.vinculos.store', $processo) }}" class="mt-3 grid gap-4 sm:grid-cols-3">
                            @csrf
                            <div class="sm:col-span-3">
                                <x-seletor-contato nome="processo_vinculado_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                                @error('processo_vinculado_id', 'vinculo') <p class="-mt-3 mb-2 text-base text-red-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="vinculo-tipo" class="{{ $rotulo }}">É deste processo um</label>
                                <select id="vinculo-tipo" name="tipo" class="{{ $campo }}">
                                    @foreach ($tiposVinculo as $tipoVinculo)
                                        <option value="{{ $tipoVinculo->value }}" title="{{ $tipoVinculo->ajuda() }}">{{ $tipoVinculo->rotulo() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="vinculo-observacao" class="{{ $rotulo }}">Observação</label>
                                <input id="vinculo-observacao" name="observacao" maxlength="255" placeholder="Ex.: agravo contra a liminar" class="{{ $campo }}">
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="vincular" pequeno class="inline align-[-0.15em]" /> Vincular</button>
                            </div>
                        </form>
                        <p class="mt-2 text-base text-texto-secundario">O recurso nos próprios autos mantém o número do processo e entra como andamento.</p>
                    </details>
                @endif
            </section>
        </div>

        {{-- Partes com a qualificação (D-56) --}}
        <div x-show="aba === 'partes'" x-cloak class="space-y-4">
            @error('parte')
                <p class="rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
            @enderror

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <ul class="space-y-2">
                    @foreach ($processo->contatos as $contato)
                        <li class="flex flex-wrap items-center gap-3 text-base">
                            <a href="{{ route('contatos.show', $contato) }}" class="min-w-48 flex-1 font-medium text-acento-forte hover:underline">{{ $contato->nome }}</a>
                            <span>{{ $nomesQualificacao[$contato->pivot->qualificacao_id] ?? '' }}</span>
                            <x-polo-do-vinculo :acao="route('processos.partes.update', [$processo, $contato->pivot->id])" :polo="$contato->pivot->polo" :pode="$podeEditar" />
                            @if ($contato->pivot->principal)
                                <span class="rounded-pill bg-acento-suave px-2 text-base text-acento-forte">principal</span>
                            @endif
                            @if ($podeEditar)
                                <form method="POST" action="{{ route('processos.partes.destroy', [$processo, $contato->pivot->id]) }}">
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
                    <h2 class="mb-4 font-semibold text-titulo">Incluir parte</h2>
                    <form method="POST" action="{{ route('processos.partes.store', $processo) }}" class="grid gap-4 sm:grid-cols-3">
                        @csrf
                        <div class="sm:col-span-3">
                            <x-seletor-contato nome="contato_id" rotulo="Contato" />
                            @error('contato_id', 'parte') <p class="-mt-3 mb-2 text-base text-red-700">{{ $message }}</p> @enderror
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

        {{-- Equipe: responsáveis com papel e advogados (D-63, D-65) --}}
        <div x-show="aba === 'equipe'" x-cloak class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Responsáveis</h2>
                <ul class="space-y-1 text-base">
                    @forelse ($processo->responsaveis as $responsavel)
                        <li>{{ $responsavel->name }} @if ($responsavel->pivot->papel) <span class="text-texto-secundario">· {{ $responsavel->pivot->papel }}</span> @endif</li>
                    @empty
                        <li class="text-texto-suave">Nenhum responsável.</li>
                    @endforelse
                </ul>
                @if ($podeEditar)
                    <p class="mt-4 text-base text-texto-secundario">Responsáveis e papéis mudam em Editar.</p>
                @endif
            </section>

            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Advogados</h2>
                <ul class="mb-4 space-y-2 text-base">
                    @forelse ($processo->advogados as $advogado)
                        <li class="flex flex-wrap items-center gap-3">
                            <span class="flex-1">
                                {{ $advogado->usuario?->name ?? $advogado->nome_externo }}
                                @if ($advogado->oab_numero) <span class="text-texto-secundario">· OAB {{ $advogado->oab_numero }}/{{ $advogado->oab_uf }}</span> @endif
                            </span>
                            <span class="text-texto-secundario">{{ $advogado->lado->rotulo() }}</span>
                            @if ($podeEditar)
                                <form method="POST" action="{{ route('processos.advogados.destroy', [$processo, $advogado]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-base text-red-700 hover:underline"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Retirar</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-texto-suave">Nenhum advogado cadastrado.</li>
                    @endforelse
                </ul>

                @if ($podeEditar)
                    <form method="POST" action="{{ route('processos.advogados.store', $processo) }}" class="grid gap-3 sm:grid-cols-2" x-data="{ escritorio: @js(old('lado', 'nosso') === 'nosso') }">
                        @csrf
                        @if ($errors->advogado->any())
                            <p class="text-base text-red-700 sm:col-span-2">{{ $errors->advogado->first() }}</p>
                        @endif
                        <div class="sm:col-span-2 flex gap-4 text-base">
                            @foreach ($lados as $lado)
                                <label class="flex items-center gap-2"><input type="radio" name="lado" value="{{ $lado->value }}" @checked(old('lado', 'nosso') === $lado->value) @change="escritorio = $event.target.value === 'nosso'" class="accent-acento-forte"> {{ $lado->rotulo() }}</label>
                            @endforeach
                        </div>
                        <div x-show="escritorio" class="sm:col-span-2">
                            <label for="advogado-usuario" class="{{ $rotulo }}">Usuário do escritório</label>
                            <select id="advogado-usuario" name="usuario_id" :disabled="! escritorio" class="{{ $campo }}">
                                <option value="">— externo —</option>
                                @foreach ($usuarios as $usuario)
                                    <option value="{{ $usuario->id }}">{{ $usuario->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="advogado-nome" class="{{ $rotulo }}">Nome (advogado externo)</label>
                            <input id="advogado-nome" name="nome_externo" maxlength="255" value="{{ old('nome_externo') }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="advogado-oab" class="{{ $rotulo }}">OAB</label>
                            <input id="advogado-oab" name="oab_numero" maxlength="20" value="{{ old('oab_numero') }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="advogado-uf" class="{{ $rotulo }}">UF</label>
                            <input id="advogado-uf" name="oab_uf" maxlength="2" value="{{ old('oab_uf') }}" class="{{ $campo }} uppercase">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Incluir advogado</button>
                        </div>
                    </form>
                @endif
            </section>
        </div>

        {{-- Andamentos --}}
        <div x-show="aba === 'andamentos'" x-cloak class="space-y-4">
            @php($pendenciasDataJud = in_array(auth()->user()->perfil, [\App\Enums\Perfil::Administrador, \App\Enums\Perfil::AdvogadoPrincipal], true) ? \App\Services\CapaDataJud::pendentes($processo) : collect())
            @if ($pendenciasDataJud->isNotEmpty())
                <section class="space-y-3 rounded-card bg-superficie p-6 shadow-suave" aria-label="Trocas pendentes do DataJud">
                    <h2 class="font-semibold text-titulo">Trocas pendentes do DataJud</h2>
                    @foreach ($pendenciasDataJud as $pendencia)
                        <div class="flex flex-wrap items-center gap-3 text-base">
                            <span><strong>{{ $pendencia->data['rotulo'] }}:</strong> {{ $pendencia->data['atual'] }} → {{ $pendencia->data['novo'] }}</span>
                            <form method="POST" action="{{ route('processos.datajud.pendencia', [$processo, $pendencia->id]) }}">@csrf<input type="hidden" name="acao" value="aprovar"><button type="submit" class="rounded-pill bg-acento px-3 py-1 font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="aprovar" pequeno class="inline align-[-0.15em]" /> Aprovar</button></form>
                            <form method="POST" action="{{ route('processos.datajud.pendencia', [$processo, $pendencia->id]) }}">@csrf<input type="hidden" name="acao" value="recusar"><button type="submit" class="rounded-pill px-3 py-1 text-red-700 hover:bg-superficie"><x-icone nome="recusar" pequeno class="inline align-[-0.15em]" /> Recusar</button></form>
                        </div>
                    @endforeach
                </section>
            @endif

            @if ($podeEditar)
                <form method="POST" action="{{ route('processos.datajud', $processo) }}" class="flex flex-wrap items-center gap-3 text-base">
                    @csrf
                    <button type="submit" class="rounded-pill bg-superficie px-4 py-2 ring-1 ring-acento hover:bg-acento-suave">Atualizar pelo DataJud</button>
                    <span class="text-texto-secundario">Busca as movimentações do processo na base pública do CNJ e acrescenta as novas.</span>
                </form>

                <form method="POST" action="{{ route('processos.andamentos.store', $processo) }}" class="grid gap-3 rounded-card bg-superficie p-6 shadow-suave sm:grid-cols-4">
                    @csrf
                    <div>
                        <label for="andamento-data" class="{{ $rotulo }}">Data</label>
                        <input id="andamento-data" name="data" type="datetime-local" required value="{{ old('data', now()->format('Y-m-d\TH:i')) }}" class="{{ $campo }}">
                    </div>
                    <div class="sm:col-span-3">
                        <label for="andamento-descricao" class="{{ $rotulo }}">Andamento</label>
                        <textarea id="andamento-descricao" name="descricao" rows="2" required maxlength="10000" class="block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">{{ old('descricao') }}</textarea>
                    </div>
                    @if ($errors->andamento->any())
                        <p class="text-base text-red-700 sm:col-span-4">{{ $errors->andamento->first() }}</p>
                    @endif
                    <div class="sm:col-span-4">
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Registrar andamento</button>
                        <span class="ml-2 text-base text-texto-secundario">Os andamentos automáticos do DataJud entram na Fase 4.</span>
                    </div>
                </form>
            @endif

            {{-- Linha do tempo: andamentos e publicações, do mais recente ao mais antigo. --}}
            @forelse ($linhaDoTempo as $item)
                @if ($item instanceof \App\Models\Publicacao)
                    <a href="{{ route('publicacoes.show', $item) }}" class="block rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                        <p class="mb-1 flex flex-wrap gap-2 text-base">
                            <span class="rounded-pill bg-acento-suave px-2 text-acento-forte">Publicação</span>
                            @if ($item->tipo_ato) <span class="rounded-pill bg-areia-clara px-2">{{ $item->tipo_ato }}</span> @endif
                            <span class="rounded-pill bg-areia-clara px-2">{{ $item->situacao->rotulo() }}</span>
                        </p>
                        <p class="text-base">{{ \Illuminate\Support\Str::limit((string) $item->conteudo, 400) }}</p>
                        <p class="mt-1 text-base text-texto-secundario">{{ $item->data_disponibilizacao?->format('d/m/Y') ?? $item->coletado_em->format('d/m/Y') }} · {{ $item->tribunal }}{{ $item->orgao ? ' · '.$item->orgao : '' }}</p>
                    </a>
                @else
                    <article class="rounded-card bg-superficie p-4 shadow-suave">
                        <p class="mb-1 text-base"><span class="rounded-pill bg-areia-clara px-2">Andamento</span></p>
                        <p class="whitespace-pre-line text-base">{{ $item->descricao }}</p>
                        <p class="mt-1 text-base text-texto-secundario">{{ $item->data->format('d/m/Y H:i') }} · {{ $item->fonte === \App\Enums\FontePublicacao::Manual ? 'manual' : $item->fonte->rotulo() }}</p>
                    </article>
                @endif
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nada na linha do tempo ainda.</p>
            @endforelse
        </div>

        {{-- Financeiro do processo: lançamentos do processo (só para quem acessa o financeiro) --}}
        @if ($lancamentos !== null)
            <div x-show="aba === 'financeiro'" x-cloak>
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-4 font-semibold text-titulo">Lançamentos do processo</h2>
                    <ul class="space-y-1 text-base">
                        @forelse ($lancamentos as $lancamento)
                            <li class="flex flex-wrap gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                                <span class="w-24 shrink-0 text-texto-secundario">{{ $lancamento->data_competencia?->format('d/m/Y') }}</span>
                                <span class="flex-1">{{ $lancamento->descricao }}</span>
                                <span class="text-texto-secundario">{{ $lancamento->situacao->rotulo() }}</span>
                                <span class="tabular-nums">R$ {{ number_format((float) $lancamento->valor, 2, ',', '.') }}</span>
                            </li>
                        @empty
                            <li class="px-3 py-2 text-texto-suave">Nenhum lançamento neste processo.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        @endif

        {{-- Prazos e audiências do processo --}}
        <div x-show="aba === 'agenda'" x-cloak class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold text-titulo">Prazos</h2>
                    @can('prazos_audiencias.criar')
                        <a data-lightbox href="{{ route('prazos.create', ['processo' => $processo->codigo_publico]) }}" class="text-base text-acento-forte hover:underline">+ Novo prazo</a>
                    @endcan
                </div>
                <ul class="space-y-2 text-base">
                    @forelse ($processo->prazos->sortBy('data_fim') as $prazo)
                        <li>
                            <a href="{{ route('prazos.show', $prazo) }}" class="font-medium text-acento-forte hover:underline">{{ $prazo->data_fim?->format('d/m/Y') }} · {{ $prazo->descricao }}</a>
                            <span class="text-texto-secundario">· {{ $prazo->estado?->nome }} · {{ $prazo->responsavel?->name }}</span>
                        </li>
                    @empty
                        <li class="text-texto-suave">Nenhum prazo.</li>
                    @endforelse
                </ul>
            </section>
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold text-titulo">Audiências</h2>
                    @can('prazos_audiencias.criar')
                        <a data-lightbox href="{{ route('audiencias.create', ['processo' => $processo->codigo_publico]) }}" class="text-base text-acento-forte hover:underline">+ Nova audiência</a>
                    @endcan
                </div>
                <ul class="space-y-2 text-base">
                    @forelse ($processo->audiencias->sortBy('data_hora') as $audiencia)
                        <li>
                            <a href="{{ route('audiencias.show', $audiencia) }}" class="font-medium text-acento-forte hover:underline">{{ $audiencia->data_hora?->format('d/m/Y H:i') }} · {{ $audiencia->tipo?->rotulo() }}</a>
                            <span class="text-texto-secundario">· {{ $audiencia->situacao?->rotulo() }}</span>
                        </li>
                    @empty
                        <li class="text-texto-suave">Nenhuma audiência.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        {{-- Tarefas --}}
        <div x-show="aba === 'tarefas'" x-cloak class="space-y-2">
            @can('tarefas.criar')
                <div class="flex justify-end"><a data-lightbox href="{{ route('tarefas.create', ['processo' => $processo->codigo_publico]) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Nova tarefa</a></div>
            @endcan
            @forelse ($processo->tarefas as $tarefa)
                <a href="{{ route('tarefas.show', $tarefa) }}" class="flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $tarefa->descricao }}</p>
                        <p class="text-base text-texto-secundario">{{ $tarefa->responsaveis->pluck('name')->implode(', ') }}</p>
                    </div>
                    <span class="text-base">{{ $tarefa->data->format('d/m/Y') }}</span>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $tarefa->situacao->rotulo() }}</span>
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma tarefa ligada a este processo.</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
