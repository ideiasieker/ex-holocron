@php
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $areaTexto = 'block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';

    $aceita = $atendimento->propostaAceita();
    $ultima = $atendimento->ultimaProposta();
    $propostas = $atendimento->propostas->sortByDesc('versao');

    $abas = [
        'informacoes' => 'Informações',
        'proposta' => 'Proposta'.($propostas->isNotEmpty() ? ' (v'.$ultima->versao.')' : ''),
        'documentos' => 'Documentos pedidos ('.$atendimento->documentos->count().')',
        'registros' => 'Registros ('.$atendimento->registros->count().')',
        'tarefas' => 'Tarefas ('.$atendimento->tarefas->count().')',
    ];

    // Abre a aba pedida na volta de uma ação, ou a que tem erro.
    $abaComErro = match (true) {
        $errors->proposta->any(), $errors->envio->any(), $errors->has('canal'), $errors->has('aceite') => 'proposta',
        $errors->documento->any() => 'documentos',
        $errors->registro->any() => 'registros',
        $errors->tarefa->any() => 'tarefas',
        default => null,
    };
    $abaInicial = $abaComErro ?? (array_key_exists((string) request('aba'), $abas) ? request('aba') : 'informacoes');
@endphp

<x-layouts.app titulo="Atendimento">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">{{ $atendimento->realizado_em?->format('d/m/Y H:i') ?? 'Sem data' }}</span>
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">{{ $atendimento->modalidade->rotulo() }}</span>
        @if ($atendimento->resultado)
            <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">{{ $atendimento->resultado->rotulo() }}</span>
        @endif
        @if ($atendimento->gravacaoPendente())
            <span class="rounded-pill bg-amber-100 px-3 py-1 text-base font-medium text-amber-800">Gravação pendente</span>
        @endif

        <x-etiquetas-chips :etiquetas="$atendimento->etiquetas" />

        <div class="ml-auto flex flex-wrap gap-2">
            @if ($atendimento->link_meet)
                <a data-personalizavel="atendimentos.ficha.botao_entrar_no_meet" href="{{ $atendimento->link_meet }}" target="_blank" rel="noopener" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="video" pequeno class="inline align-[-0.15em]" /> Entrar no Meet</a>
            @endif
            @can('agenda.criar')
                <a data-personalizavel="atendimentos.ficha.botao_agendar" data-lightbox href="{{ route('eventos.create', ['atendimento' => $atendimento->codigo_publico]) }}" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">Agendar</a>
            @endcan
            @can('atendimento.editar')
                <a data-personalizavel="atendimentos.ficha.botao_editar" href="{{ route('atendimentos.edit', $atendimento) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
            @endcan
            @can('atendimento.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('atendimentos.destroy', $atendimento) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base text-texto">O atendimento sai das listas. Casos abertos por ele continuam. Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                        <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir atendimento</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    {{-- Tarefa sugerida ao salvar, não obrigatória (D-81). --}}
    @if ($sugerirTarefa && auth()->user()->can('tarefas.criar'))
        <section data-personalizavel="atendimentos.ficha.bloco_criar_uma_tarefa_para_este_atendimento" x-data="{ visivel: true }" x-show="visivel" class="mb-6 rounded-card bg-superficie shadow-suave p-6">
            <div class="mb-4 flex items-start justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-titulo">Criar uma tarefa para este atendimento?</h2>
                    <p class="text-base text-texto-secundario">Sugestão. Se não precisar, é só dispensar.</p>
                </div>
                <button type="button" @click="visivel = false" class="rounded-pill px-3 py-1 text-base hover:bg-superficie">Agora não</button>
            </div>
            @include('atendimentos.partes.tarefa')
        </section>
    @endif

    <div>

        {{-- Informações --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <section data-personalizavel="atendimentos.ficha.bloco_contatos" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Contatos</h2>
                <ul class="space-y-3">
                    @foreach ($atendimento->contatos as $contato)
                        <li class="text-base">
                            <a href="{{ route('contatos.show', $contato) }}" class="font-medium text-acento-forte hover:underline">{{ $contato->nome }}</a>
                            @if ($contato->pivot->principal)
                                <span class="ml-1 rounded-pill bg-acento-suave px-2 text-base text-acento-forte">principal</span>
                            @endif
                            <p class="text-texto-secundario">
                                {{ collect([$contato->telefonePrincipal()?->numeroFormatado(), $contato->emailPrincipal()])->filter()->implode(' · ') ?: 'Sem telefone ou e-mail' }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section data-personalizavel="atendimentos.ficha.bloco_quando_e_como" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Quando e como</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    {!! $dado('Data e hora', $atendimento->realizado_em?->format('d/m/Y H:i')) !!}
                    {!! $dado('Modalidade', $atendimento->modalidade->rotulo()) !!}
                    {!! $dado('Área', $atendimento->area?->nome) !!}
                    {!! $dado('Responsáveis', $atendimento->responsaveis->pluck('name')->implode(', ')) !!}
                    @if ($atendimento->modalidade === \App\Enums\ModalidadeAtendimento::Virtual)
                        <div>
                            <dt class="text-base text-texto-secundario">Gravação</dt>
                            <dd class="text-base">
                                @if ($atendimento->link_gravacao)
                                    <a href="{{ $atendimento->link_gravacao }}" target="_blank" rel="noopener" class="text-acento-forte hover:underline">Abrir gravação</a>
                                @else
                                    <span class="text-amber-800">Pendente. Inclua o link em Editar.</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section data-personalizavel="atendimentos.ficha.bloco_o_que_foi_conversado" class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
                <h2 class="mb-2 font-semibold text-titulo">O que foi conversado</h2>
                <p class="whitespace-pre-line text-base">{{ $atendimento->descricao }}</p>
            </section>

            <section data-personalizavel="atendimentos.ficha.bloco_resultado" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Resultado</h2>
                <dl class="grid gap-4">
                    {!! $dado('Resultado', $atendimento->resultado?->rotulo()) !!}
                    {!! $dado('Detalhe', $atendimento->resultado_detalhe) !!}
                </dl>
            </section>

            <section data-personalizavel="atendimentos.ficha.bloco_para_o_contrato_e_a_procuracao" class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-4 font-semibold text-titulo">Para o contrato e a procuração</h2>
                <dl class="grid gap-4">
                    <div>
                        <dt class="text-base text-texto-secundario">Poderes para a procuração</dt>
                        <dd class="whitespace-pre-line text-base">{{ $atendimento->poderes_procuracao ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-base text-texto-secundario">Cláusulas do contrato</dt>
                        <dd class="whitespace-pre-line text-base">{{ $atendimento->clausulas_contrato ?: '—' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        {{-- Proposta versionada (D-83, D-86, D-87) --}}
        <div class="space-y-4">
            @if ($errors->has('canal') || $errors->has('aceite') || $errors->envio->any())
                <p class="rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $errors->first('canal') ?: $errors->first('aceite') ?: $errors->envio->first() }}</p>
            @endif

            @if ($aceita)
                <p class="rounded-card bg-superficie shadow-suave p-4 text-base text-acento-forte">
                    Versão {{ $aceita->versao }} aceita em {{ $aceita->aceita_em->format('d/m/Y H:i') }}. O caso foi aberto com a tarefa Inicial.
                </p>
            @endif

            @forelse ($propostas as $proposta)
                <article @class(['rounded-card bg-superficie p-6 shadow-suave', 'opacity-70' => $aceita && ! $proposta->is($aceita)])>
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-titulo">Versão {{ $proposta->versao }}</h2>
                        @if ($proposta->aceita_em)
                            <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">Aceita</span>
                        @endif
                        @if ($proposta->enviada_em)
                            <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">Enviada por {{ $proposta->canal_envio === 'whatsapp' ? 'WhatsApp' : 'e-mail' }} em {{ $proposta->enviada_em->format('d/m/Y H:i') }}</span>
                        @endif
                        <span class="ml-auto text-base text-texto-secundario">{{ $proposta->autor?->name }} · {{ $proposta->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    <dl class="grid gap-4 sm:grid-cols-3">
                        {!! $dado('Honorários', $proposta->tipo_honorario->rotulo().', '.\App\Support\Avisos::dinheiro($proposta->valor)) !!}
                        {!! $dado('Forma de pagamento', $proposta->forma_pagamento) !!}
                        {!! $dado('Condições', $proposta->condicoes) !!}
                    </dl>

                    @if (! $aceita && auth()->user()->can('atendimento.editar'))
                        <div class="mt-4 flex flex-wrap gap-2">
                            <details class="relative">
                                <summary class="cursor-pointer list-none rounded-pill bg-areia-clara px-4 py-2 text-base hover:bg-acento-suave">Enviar ao cliente</summary>
                                {{-- Abre em outra aba o WhatsApp ou o e-mail com o texto pronto; esta página recarrega com o envio registrado. --}}
                                <form method="POST" action="{{ route('atendimentos.propostas.enviar', [$atendimento, $proposta]) }}" target="_blank" @submit="setTimeout(() => window.location.reload(), 1500)" class="absolute left-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                                    @csrf
                                    <p class="mb-2 text-base font-medium">Para {{ $principal?->nome ?? 'o contato principal' }}, por</p>
                                    <div class="mb-3 flex gap-4 text-base">
                                        <label class="flex items-center gap-2"><input type="radio" name="canal" value="whatsapp" checked class="accent-acento-forte"> WhatsApp</label>
                                        <label class="flex items-center gap-2"><input type="radio" name="canal" value="email" class="accent-acento-forte"> E-mail</label>
                                    </div>
                                    <p class="mb-1 text-base font-medium">O que enviar</p>
                                    <div class="mb-3 space-y-1">
                                        @foreach ($camposEnvio as $chave => $rotuloCampo)
                                            <label class="flex items-center gap-2 text-base"><input type="checkbox" name="campos[]" value="{{ $chave }}" checked class="accent-acento-forte"> {{ $rotuloCampo }}</label>
                                        @endforeach
                                    </div>
                                    <button data-personalizavel="atendimentos.ficha.botao_abrir_mensagem" type="submit" class="w-full rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Abrir mensagem</button>
                                </form>
                            </details>

                            @can('processos.criar')
                                <details class="relative">
                                    <summary class="cursor-pointer list-none rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Registrar aceite</summary>
                                    <form method="POST" action="{{ route('atendimentos.propostas.aceitar', [$atendimento, $proposta]) }}" class="absolute left-0 z-10 mt-2 w-[32rem] max-w-[calc(100vw-2rem)] rounded-card bg-superficie p-4 shadow-suave" x-data="{ casos: [{ objeto: '', area_id: '{{ $atendimento->area_id }}', tarefa: true }] }">
                                        @csrf
                                        <p class="mb-3 text-base">O cliente aceitou a versão {{ $proposta->versao }}? Cada caso abre um processo na etapa Fazer, com {{ $principal?->nome ?? 'o contato principal' }} como cliente.</p>
                                        <template x-for="(caso, indice) in casos" :key="indice">
                                            <div class="mb-3 space-y-2 rounded-card bg-areia-clara p-3">
                                                <input :name="`casos[${indice}][objeto]`" x-model="caso.objeto" placeholder="Objeto (vazio = descrição do atendimento)" class="block w-full rounded-pill bg-superficie px-3 py-2 text-base outline-none">
                                                <select :name="`casos[${indice}][area_id]`" x-model="caso.area_id" class="block w-full rounded-pill bg-superficie px-3 py-2 text-base outline-none">
                                                    <option value="">Área do atendimento</option>
                                                    @foreach ($areas as $area)
                                                        <option value="{{ $area->id }}">{{ $area->nome }}</option>
                                                    @endforeach
                                                </select>
                                                <label class="flex items-center gap-2 text-base">
                                                    <input type="checkbox" :name="`casos[${indice}][tarefa]`" value="1" x-model="caso.tarefa">
                                                    Criar a tarefa Inicial de 15 dias para os responsáveis
                                                </label>
                                                <button type="button" x-show="casos.length > 1" @click="casos.splice(indice, 1)" class="text-base text-red-700 hover:underline">Remover este caso</button>
                                            </div>
                                        </template>
                                        <button type="button" @click="casos.push({ objeto: '', area_id: '', tarefa: false })" class="mb-3 text-base text-acento-forte hover:underline">+ Adicionar outro caso</button>
                                        <button data-personalizavel="atendimentos.ficha.botao_confirmar_aceite" type="submit" class="w-full rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Confirmar aceite</button>
                                    </form>
                                </details>
                            @endcan
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma proposta ainda.</p>
            @endforelse

            @can('processos.criar')
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-3 font-semibold text-titulo">Casos e processos deste atendimento</h2>
                    <ul class="mb-4 space-y-1 text-base">
                        @forelse ($atendimento->processos as $casoDoAtendimento)
                            <li><a href="{{ route('processos.show', $casoDoAtendimento) }}" class="text-acento-forte hover:underline">{{ $casoDoAtendimento->objeto ?: ($casoDoAtendimento->numeroCnjFormatado() ?? 'Sem objeto') }}</a> <span class="text-texto-secundario">· {{ $casoDoAtendimento->etapa->rotulo() }}</span></li>
                        @empty
                            <li class="text-texto-suave">Nenhum caso ou processo vinculado.</li>
                        @endforelse
                    </ul>

                    <p class="mb-4 text-base"><span class="font-medium text-titulo">Contratos e procurações:</span>
                        @forelse ($atendimento->contratos as $contratoDoAtendimento)
                            <span class="mr-3 text-texto-secundario">{{ $contratoDoAtendimento->tipo === 'procuracao' ? 'Procuração' : 'Contrato' }} · {{ $contratoDoAtendimento->situacao === 'assinado' ? 'assinado' : 'gerado' }}</span>
                        @empty
                            <span class="text-texto-suave">nenhum</span>
                        @endforelse
                    </p>

                    <div class="grid gap-6 md:grid-cols-2">
                        <form method="POST" action="{{ route('atendimentos.casos.store', $atendimento) }}" class="space-y-2 text-base">
                            @csrf
                            <p class="font-medium text-titulo">Abrir outro caso</p>
                            <input name="objeto" placeholder="Objeto (vazio = descrição do atendimento)" class="block w-full rounded-pill bg-areia-clara px-3 py-2 outline-none">
                            <select name="area_id" class="block w-full rounded-pill bg-areia-clara px-3 py-2 outline-none">
                                <option value="">Área do atendimento</option>
                                @foreach ($areas as $area)
                                    <option value="{{ $area->id }}">{{ $area->nome }}</option>
                                @endforeach
                            </select>
                            <label class="flex items-center gap-2"><input type="checkbox" name="tarefa" value="1"> Criar a tarefa Inicial de 15 dias</label>
                            <button type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Abrir caso</button>
                        </form>

                        <form method="POST" action="{{ route('atendimentos.processos.associar', $atendimento) }}" class="space-y-2 text-base">
                            @csrf
                            <p class="font-medium text-titulo">Associar processo existente</p>
                            <input name="processo" required placeholder="Número CNJ do processo" class="block w-full rounded-pill bg-areia-clara px-3 py-2 outline-none">
                            <button type="submit" class="rounded-pill bg-superficie px-4 py-2 font-semibold ring-1 ring-acento hover:bg-acento-suave">Associar</button>
                        </form>
                    </div>
                </section>
            @endcan

            @if (! $aceita && auth()->user()->can('atendimento.editar'))
                <section class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-1 font-semibold text-titulo">{{ $ultima ? 'Nova versão da proposta' : 'Proposta' }}</h2>
                    <p class="mb-4 text-base text-texto-secundario">Cada mudança vira uma versão nova. As anteriores ficam guardadas.</p>

                    <form method="POST" action="{{ route('atendimentos.propostas.store', $atendimento) }}" class="grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label for="tipo_honorario" class="mb-1 block text-base font-medium">Tipo de honorário</label>
                            <select id="tipo_honorario" name="tipo_honorario" class="{{ $campo }}">
                                @foreach ($tiposHonorario as $tipo)
                                    <option value="{{ $tipo->value }}" @selected(old('tipo_honorario', $ultima?->tipo_honorario->value) === $tipo->value)>{{ $tipo->rotulo() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="valor" class="mb-1 block text-base font-medium">Valor (R$)</label>
                            <input id="valor" name="valor" required inputmode="decimal" placeholder="1.500,00" value="{{ old('valor', $ultima ? number_format((float) $ultima->valor, 2, ',', '.') : '') }}" class="{{ $campo }}">
                            @error('valor', 'proposta') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="forma_pagamento" class="mb-1 block text-base font-medium">Forma de pagamento</label>
                            <input id="forma_pagamento" name="forma_pagamento" maxlength="255" value="{{ old('forma_pagamento', $ultima?->forma_pagamento) }}" placeholder="Ex.: entrada e 5 parcelas no Pix" class="{{ $campo }}">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="condicoes" class="mb-1 block text-base font-medium">Condições</label>
                            <textarea id="condicoes" name="condicoes" rows="3" maxlength="5000" class="{{ $areaTexto }}">{{ old('condicoes', $ultima?->condicoes) }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <button data-personalizavel="atendimentos.ficha.botao_versao_1_registrar_proposta" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">{{ $ultima ? 'Registrar versão '.($ultima->versao + 1) : 'Registrar proposta' }}</button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        {{-- Documentos solicitados (especificação 8.1) --}}
        <div class="space-y-4">
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <ul class="space-y-2">
                    @forelse ($atendimento->documentos as $documento)
                        <li class="flex flex-wrap items-center gap-3 text-base">
                            <span class="min-w-48 flex-1">{{ $documento->nome }}</span>
                            @can('atendimento.editar')
                                <form method="POST" action="{{ route('atendimentos.documentos.update', [$atendimento, $documento]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="situacao" onchange="this.form.submit()" aria-label="Situação de {{ $documento->nome }}" class="rounded-pill bg-areia-clara px-3 py-1 text-base outline-none">
                                        @foreach ($situacoesDocumento as $situacao)
                                            <option value="{{ $situacao->value }}" @selected($documento->situacao === $situacao)>{{ $situacao->rotulo() }}</option>
                                        @endforeach
                                    </select>
                                </form>
                                <form method="POST" action="{{ route('atendimentos.documentos.destroy', [$atendimento, $documento]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-base text-red-700 hover:underline"><x-icone nome="cancelar" pequeno class="inline align-[-0.15em]" /> Tirar</button>
                                </form>
                            @else
                                <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $documento->situacao->rotulo() }}</span>
                            @endcan
                        </li>
                    @empty
                        <li class="text-base text-texto-secundario">Nenhum documento pedido.</li>
                    @endforelse
                </ul>

                @can('atendimento.editar')
                    <form method="POST" action="{{ route('atendimentos.documentos.store', $atendimento) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <div class="min-w-64 flex-1">
                            <label for="documento-nome" class="mb-1 block text-base font-medium">Pedir documento</label>
                            <input id="documento-nome" name="nome" required maxlength="255" placeholder="Ex.: comprovante de residência" class="{{ $campo }}">
                            @error('nome', 'documento') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                        </div>
                        <button data-personalizavel="atendimentos.ficha.botao_incluir" type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="mais" pequeno class="inline align-[-0.15em]" /> Incluir</button>
                    </form>
                @endcan
            </section>
        </div>

        {{-- Registros adicionais, com data e autor (D-84) --}}
        <div class="space-y-4">
            @can('atendimento.editar')
                <form method="POST" action="{{ route('atendimentos.registros.store', $atendimento) }}" class="rounded-card bg-superficie p-6 shadow-suave">
                    @csrf
                    <label for="registro-texto" class="mb-1 block text-base font-medium">Novo registro</label>
                    <textarea id="registro-texto" name="texto" rows="3" required maxlength="10000" class="{{ $areaTexto }}">{{ old('texto') }}</textarea>
                    @error('texto', 'registro') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
                    <button data-personalizavel="atendimentos.ficha.botao_registrar" type="submit" class="mt-3 rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="salvar" pequeno class="inline align-[-0.15em]" /> Registrar</button>
                </form>
            @endcan

            @forelse ($atendimento->registros as $registro)
                <article class="rounded-card bg-superficie p-4 shadow-suave">
                    <p class="whitespace-pre-line text-base">{{ $registro->texto }}</p>
                    <p class="mt-1 text-base text-texto-secundario">{{ $registro->autor?->name ?? 'Sistema' }} · {{ $registro->created_at->format('d/m/Y H:i') }}</p>
                </article>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhum registro adicional.</p>
            @endforelse
        </div>

        {{-- Tarefas do atendimento --}}
        <div class="space-y-4">
            @forelse ($atendimento->tarefas as $tarefa)
                <a data-lightbox href="{{ route('tarefas.show', $tarefa) }}" class="flex flex-wrap items-center gap-4 rounded-card bg-superficie p-4 shadow-suave hover:bg-acento-suave">
                    <div class="min-w-64 flex-1">
                        <p class="font-medium">{{ $tarefa->descricao }}</p>
                        <p class="text-base text-texto-secundario">{{ $tarefa->responsaveis->pluck('name')->implode(', ') }}</p>
                    </div>
                    <span class="text-base">{{ $tarefa->data->format('d/m/Y') }}</span>
                    <span class="rounded-pill bg-areia-clara px-3 py-1 text-base">{{ $tarefa->situacao->rotulo() }}</span>
                </a>
            @empty
                <p class="rounded-card bg-superficie p-6 text-texto-secundario shadow-suave">Nenhuma tarefa ligada a este atendimento.</p>
            @endforelse

            @if (! $sugerirTarefa && auth()->user()->can('tarefas.criar'))
                <section data-personalizavel="atendimentos.ficha.bloco_nova_tarefa" class="rounded-card bg-superficie p-6 shadow-suave">
                    <h2 class="mb-4 font-semibold text-titulo">Nova tarefa</h2>
                    @include('atendimentos.partes.tarefa')
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
