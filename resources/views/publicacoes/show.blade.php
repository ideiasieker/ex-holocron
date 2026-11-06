@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $podeEditar = $podeTratar;
    $aberta = $publicacao->situacao === \App\Enums\SituacaoPublicacao::NaoTratada;
    $processo = $publicacao->processo;
    $responsaveisDoProcesso = $processo?->responsaveis->pluck('id')->all() ?? [];
    $padraoResponsaveis = $responsaveisDoProcesso ?: [auth()->id()];
    $marcados = fn (string $campoOld) => array_map('intval', (array) old($campoOld, $padraoResponsaveis));
    $numero = $processo?->numeroCnjFormatado() ?? \App\Support\NumeroCnj::formatar($publicacao->numero_processo_bruto) ?? $publicacao->numero_processo_bruto;
@endphp

<x-layouts.app titulo="Publicação">
    {{-- Primeiro bloco: etiqueta (à esquerda), situação (ao centro) e fonte (à direita). --}}
    <div class="mb-6 grid grid-cols-3 items-center gap-3 rounded-card bg-superficie p-4 shadow-suave">
        <div class="flex min-w-0 flex-wrap items-center gap-2 justify-self-start">
            @can('publicacoes.editar')
                <form method="POST" action="{{ route('publicacoes.etiquetas', $publicacao) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <x-etiquetas em="publicacao" :selecionadas="$publicacao->etiquetas->pluck('id')->all()" :salvar-ao-alterar="true" apenas-icone />
                </form>
            @endcan
            <x-etiquetas-chips :etiquetas="$publicacao->etiquetas" />
        </div>
        <div class="flex flex-wrap items-center justify-center gap-2 justify-self-center text-base">
            <span class="rounded-pill bg-acento-suave px-3 py-1 font-medium text-acento-forte">{{ $publicacao->situacao->rotulo() }}</span>
            @if ($publicacao->tratada_em)
                <span class="text-texto-secundario">em {{ $publicacao->tratada_em->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</span>
            @endif
        </div>
        <div class="justify-self-end">
            <span class="rounded-pill bg-superficie px-3 py-1 text-base ring-1 ring-borda">{{ $publicacao->fonte->rotulo() }}</span>
        </div>
    </div>

    {{-- Sem o botão de voltar dentro da janela (embed=1): a janela só tem o botão de fechar. --}}
    @php
        $paraNavegar = request()->boolean('embed') ? ['embed' => 1] : [];
    @endphp
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2">
            @if ($anterior)
                <a data-personalizavel="publicacoes.ficha.botao_anterior" href="{{ route('publicacoes.show', [...['publicacao' => $anterior], ...$paraNavegar]) }}" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave" aria-label="Publicação anterior (mais recente)">‹ Anterior</a>
            @endif
            @if ($proxima)
                <a data-personalizavel="publicacoes.ficha.botao_proxima" href="{{ route('publicacoes.show', [...['publicacao' => $proxima], ...$paraNavegar]) }}" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave" aria-label="Próxima publicação (mais antiga)">Próxima ›</a>
            @endif
        </div>
        @unless (request()->boolean('embed'))
            <a data-personalizavel="publicacoes.ficha.botao_voltar_a_lista" href="{{ route('publicacoes.index') }}" class="rounded-pill px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="voltar" pequeno class="inline align-[-0.15em]" /> Voltar à lista</a>
        @endunless
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Texto e informações recebidas (D-102) --}}
        <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
            <dl class="mb-4 grid gap-4 sm:grid-cols-3">
                <div><dt class="text-base text-texto-secundario">Processo</dt><dd class="text-base">@if ($processo && $veProcesso)<a href="{{ route('processos.show', $processo) }}" class="font-medium text-acento-forte hover:underline">{{ $numero ?: '—' }}</a>@else{{ $numero ?: '—' }}@endif</dd></div>
                <div><dt class="text-base text-texto-secundario">Tribunal e órgão</dt><dd class="text-base">{{ collect([$publicacao->tribunal, $publicacao->orgao])->filter()->implode(' · ') }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Tipo</dt><dd class="text-base">{{ $publicacao->tipo_ato ?? '—' }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Disponibilização</dt><dd class="text-base">{{ $publicacao->data_disponibilizacao?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Publicação</dt><dd class="text-base">{{ $publicacao->data_publicacao?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-base text-texto-secundario">Recebida em</dt><dd class="text-base">{{ $publicacao->coletado_em->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</dd></div>
                <div class="sm:col-span-3"><dt class="text-base text-texto-secundario">Encontrada pela OAB</dt><dd class="text-base">{{ $publicacao->oabs->map(fn ($oab) => $oab->nomeExibido().' · '.$oab->inscricao())->implode('; ') ?: '—' }}</dd></div>
            </dl>
            {{-- HTML da publicação, limpo pelo sanitizador (só tags de formatação e tabelas). --}}
            <div class="text-base leading-relaxed [&_p]:mb-2 [&_table]:my-2 [&_table]:w-full [&_td]:px-2 [&_td]:py-1 [&_th]:px-2 [&_th]:py-1 [&_th]:text-left">{!! \App\Support\ConteudoPublicacao::limpar($publicacao->conteudo) !!}</div>
        </section>

        {{-- Processo: tratar exige o vínculo (D-105a) --}}
        <section data-personalizavel="publicacoes.ficha.bloco_processo" class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">Processo</h2>
            @if ($processo && ! $veProcesso)
                {{-- Processo restrito: a publicação aparece, o processo não (D54, D-66). --}}
                <p class="text-base">{{ $processo->numeroCnjFormatado() ?? 'Processo extrajudicial' }}</p>
                <p class="text-base text-texto-secundario">Processo de acesso restrito.{{ $podeTratar ? ' Você recebe a OAB desta publicação e pode tratá-la.' : ' Trata quem vê o processo ou recebe a OAB da publicação.' }}</p>
            @elseif ($processo)
                <a href="{{ route('processos.show', $processo) }}" class="font-medium text-acento-forte hover:underline">{{ $processo->numeroCnjFormatado() ?? 'Processo extrajudicial' }}</a>
                <p class="text-base text-texto-secundario">@foreach ($processo->contatos as $cliente)<a href="{{ route('contatos.show', $cliente) }}" class="hover:text-acento-forte hover:underline">{{ $cliente->nome }}</a>@if (! $loop->last), @endif @endforeach</p>
                @if ($publicacao->prazo)
                    <p class="mt-3 text-base">Prazo gerado: {{ $publicacao->prazo->descricao }}, até {{ $publicacao->prazo->data_fim->format('d/m/Y') }}.</p>
                @endif
            @else
                <p class="mb-4 text-base text-texto-secundario">Sem processo. A publicação fica não tratada até o vínculo.</p>
            @endif

            @if ($podeEditar && $aberta)
                @if ($sugerido)
                    <form method="POST" action="{{ route('publicacoes.vincular', $publicacao) }}" class="mb-4 rounded-card bg-superficie shadow-suave p-4">
                        @csrf
                        <input type="hidden" name="processo_id" value="{{ $sugerido->id }}">
                        <p class="mb-2 text-base">O processo {{ $sugerido->numeroCnjFormatado() }} já está cadastrado. Vincular?</p>
                        <button data-personalizavel="publicacoes.ficha.botao_vincular_a_este_processo" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="vincular" pequeno class="inline align-[-0.15em]" /> Vincular a este processo</button>
                    </form>
                @endif

                <details @if ($errors->vinculo->any() || ! $processo) open @endif>
                    <summary class="cursor-pointer text-base text-acento-forte">{{ $processo ? 'Trocar o processo' : 'Escolher o processo' }}</summary>
                    <form method="POST" action="{{ route('publicacoes.vincular', $publicacao) }}" class="mt-3">
                        @csrf
                        <x-seletor-contato nome="processo_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                        @error('processo_id', 'vinculo') <p class="-mt-3 mb-2 text-base text-red-700">{{ $message }}</p> @enderror
                        <button data-personalizavel="publicacoes.ficha.botao_vincular" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="vincular" pequeno class="inline align-[-0.15em]" /> Vincular</button>
                    </form>
                    @can('processos.criar')
                        <p class="mt-2 text-base text-texto-secundario">Processo não cadastrado? <a href="{{ route('processos.create') }}" target="_blank" rel="noopener" class="text-acento-forte hover:underline">Cadastre</a> em outra aba e busque de novo.</p>
                    @endcan
                </details>
            @endif
        </section>

        {{-- Sugestão de prazo (novo) --}}
        @if ($publicacao->prazo === null && !$erroSugestao)
            <x-sugestao-prazo :sugestao="$sugestaPrazo" :publicacao="$publicacao" :erro="$erroSugestao" />
        @elseif ($erroSugestao)
            <x-sugestao-prazo :sugestao="null" :publicacao="$publicacao" :erro="$erroSugestao" />
        @endif
    </div>

    {{-- Tratamento (D-105): ações opcionais, ao menos uma ou a confirmação. --}}
    @if ($podeEditar && $aberta)
        @if ($errors->tratamento->any())
            <div class="mt-6 rounded-card bg-red-50 px-4 py-3 text-base text-red-700" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->tratamento->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($processo)
            <form
                method="POST"
                action="{{ route('publicacoes.tratar', $publicacao) }}"
                x-data="{ prazo: @js((bool) old('com_prazo')), tarefa: @js((bool) old('com_tarefa')), audiencia: @js((bool) old('com_audiencia')) }"
                class="mt-6 space-y-4"
                data-prazo-form
            >
                @csrf

                {{-- Sugestão de prazo integrada no formulário de Tratar --}}
                <x-sugestao-prazo-tratar :sugestao="$sugestaPrazo" :publicacao="$publicacao" />

                {{-- Um bloco só: prazo, tarefa, audiência e "li a publicação", separados por linhas. --}}
                <section data-personalizavel="publicacoes.ficha.bloco_tratar" class="space-y-6 rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="font-semibold text-titulo">Tratar</h2>

                <div>
                    <label class="flex items-center gap-2 font-medium">
                        <input type="hidden" name="com_prazo" value="0">
                        <input type="checkbox" name="com_prazo" value="1" x-model="prazo" class="accent-acento-forte" @disabled($publicacao->prazo)>
                        Prazo processual {{ $publicacao->prazo ? '(já gerado: uma publicação gera um prazo só)' : '' }}
                    </label>
                    <div x-show="prazo" x-cloak class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <label for="prazo-descricao" class="{{ $rotulo }}">Descrição</label>
                            <input id="prazo-descricao" name="prazo[descricao]" maxlength="255" value="{{ old('prazo.descricao', $publicacao->tipo_ato) }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="prazo-tipo" class="{{ $rotulo }}">Tipo</label>
                            <select id="prazo-tipo" name="prazo[tipo]" class="{{ $campo }}">
                                @foreach ($tiposPrazo as $tipo)
                                    <option value="{{ $tipo->value }}" @selected(old('prazo.tipo', 'legal') === $tipo->value)>{{ $tipo->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="prazo-inicio" class="{{ $rotulo }}">Início</label>
                            <input id="prazo-inicio" name="prazo[data_inicio]" type="date" value="{{ old('prazo.data_inicio', ($publicacao->data_publicacao ?? $publicacao->data_disponibilizacao)?->format('Y-m-d')) }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="prazo-responsavel" class="{{ $rotulo }}">Responsável</label>
                            <select id="prazo-responsavel" name="prazo[responsavel_id]" class="{{ $campo }}">
                                @foreach ($usuarios as $usuario)
                                    <option value="{{ $usuario->id }}" @selected((int) old('prazo.responsavel_id', $padraoResponsaveis[0]) === $usuario->id)>{{ $usuario->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="prazo-dias" class="{{ $rotulo }}">Dias</label>
                            <input id="prazo-dias" name="prazo[dias]" type="number" min="0" max="3650" value="{{ old('prazo.dias', 15) }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="prazo-contagem" class="{{ $rotulo }}">Contagem</label>
                            <select id="prazo-contagem" name="prazo[tipo_contagem]" class="{{ $campo }}">
                                @foreach ($contagens as $contagem)
                                    <option value="{{ $contagem->value }}" @selected(old('prazo.tipo_contagem', 'dias_uteis') === $contagem->value)>{{ $contagem->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="prazo-fim" class="{{ $rotulo }}">Fim (opcional)</label>
                            <input id="prazo-fim" name="prazo[data_fim]" type="date" value="{{ old('prazo.data_fim') }}" class="{{ $campo }}">
                        </div>
                        <p class="text-base text-texto-secundario sm:col-span-3">Sem o fim, o sistema conta os dias a partir do início (dias úteis pulam fins de semana e feriados cadastrados). O cálculo final é do advogado responsável.</p>
                    </div>
                </div>

                <div class="border-t border-borda pt-6">
                    <label class="flex items-center gap-2 font-medium">
                        <input type="hidden" name="com_tarefa" value="0">
                        <input type="checkbox" name="com_tarefa" value="1" x-model="tarefa" class="accent-acento-forte">
                        Tarefa
                    </label>
                    <div x-show="tarefa" x-cloak class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label for="tarefa-descricao" class="{{ $rotulo }}">Descrição</label>
                            <input id="tarefa-descricao" name="tarefa[descricao]" maxlength="255" value="{{ old('tarefa.descricao') }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="tarefa-data" class="{{ $rotulo }}">Data</label>
                            <input id="tarefa-data" name="tarefa[data]" type="date" value="{{ old('tarefa.data') }}" class="{{ $campo }}">
                        </div>
                        <fieldset class="sm:col-span-3">
                            <legend class="{{ $rotulo }}">Responsáveis</legend>
                            <div class="grid gap-1 sm:grid-cols-3">
                                @foreach ($usuarios as $usuario)
                                    <label class="flex items-center gap-2 text-base">
                                        <input type="checkbox" name="tarefa[responsaveis][]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $marcados('tarefa.responsaveis'), true)) class="accent-acento-forte">
                                        {{ $usuario->name }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="border-t border-borda pt-6">
                    <label class="flex items-center gap-2 font-medium">
                        <input type="hidden" name="com_audiencia" value="0">
                        <input type="checkbox" name="com_audiencia" value="1" x-model="audiencia" class="accent-acento-forte">
                        Audiência
                    </label>
                    <div x-show="audiencia" x-cloak class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="audiencia-tipo" class="{{ $rotulo }}">Tipo</label>
                            <select id="audiencia-tipo" name="audiencia[tipo]" class="{{ $campo }}">
                                @foreach ($tiposAudiencia as $tipo)
                                    <option value="{{ $tipo->value }}" @selected(old('audiencia.tipo') === $tipo->value)>{{ $tipo->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="audiencia-data" class="{{ $rotulo }}">Data e hora</label>
                            <input id="audiencia-data" name="audiencia[data_hora]" type="datetime-local" value="{{ old('audiencia.data_hora') }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="audiencia-modalidade" class="{{ $rotulo }}">Modalidade</label>
                            <select id="audiencia-modalidade" name="audiencia[modalidade]" class="{{ $campo }}">
                                @foreach ($modalidades as $modalidade)
                                    <option value="{{ $modalidade->value }}" @selected(old('audiencia.modalidade') === $modalidade->value)>{{ $modalidade->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="audiencia-local" class="{{ $rotulo }}">Local</label>
                            <input id="audiencia-local" name="audiencia[local]" maxlength="255" value="{{ old('audiencia.local') }}" class="{{ $campo }}">
                        </div>
                        <div>
                            <label for="audiencia-link" class="{{ $rotulo }}">Link</label>
                            <input id="audiencia-link" name="audiencia[link]" type="url" maxlength="255" value="{{ old('audiencia.link') }}" placeholder="https://" class="{{ $campo }}">
                        </div>
                        <fieldset class="sm:col-span-3">
                            <legend class="{{ $rotulo }}">Responsáveis</legend>
                            <div class="grid gap-1 sm:grid-cols-3">
                                @foreach ($usuarios as $usuario)
                                    <label class="flex items-center gap-2 text-base">
                                        <input type="checkbox" name="audiencia[responsaveis][]" value="{{ $usuario->id }}" @checked(in_array($usuario->id, $marcados('audiencia.responsaveis'), true)) class="accent-acento-forte">
                                        {{ $usuario->name }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                </div>

                <div class="border-t border-borda pt-6 space-y-2">
                    <label class="flex items-center gap-2 text-base">
                        <input type="hidden" name="sem_acao" value="0">
                        <input type="checkbox" name="sem_acao" value="1" @checked(old('sem_acao')) class="accent-acento-forte">
                        Li a publicação e ela não pede nenhuma ação
                    </label>
                </div>
                </section>

                <button type="submit" class="rounded-pill bg-acento px-6 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Marcar como tratada</button>
            </form>
        @endif

        {{-- Descarte: sem motivo e sem volta (D-108). --}}
        <details class="mt-6">
            <summary class="cursor-pointer text-base text-red-700">Descartar publicação</summary>
            <form method="POST" action="{{ route('publicacoes.descartar', $publicacao) }}" class="mt-3 rounded-card bg-superficie p-4 shadow-suave">
                @csrf
                <p class="mb-3 text-base">O descarte não pode ser desfeito. A publicação continua na lista, com a situação Descartada.</p>
                <button type="submit" class="rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Descartar</button>
            </form>
        </details>
    @endif
</x-layouts.app>
