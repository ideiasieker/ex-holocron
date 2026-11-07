@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $areaTexto = 'block w-full rounded-card bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $botao = 'rounded-pill px-4 py-2 text-base font-semibold';
    $vinculo = $tarefa->processo ?? $tarefa->atendimento;
    $linkVinculo = match (true) {
        $tarefa->processo !== null => route('processos.show', $tarefa->processo),
        $tarefa->atendimento !== null => route('atendimentos.show', $tarefa->atendimento),
        default => null,
    };
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
@endphp

<x-layouts.app titulo="Tarefa">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-titulo">{{ $tarefa->situacao->rotulo() }}</span>
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">Prioridade {{ mb_strtolower($tarefa->prioridade->rotulo()) }}</span>
        @if ($tarefa->estaAtrasada())
            <span class="rounded-pill bg-red-100 px-3 py-1 text-base font-medium text-red-800">Atrasada</span>
        @endif

        <div class="ml-auto flex flex-wrap gap-2">
            @if ($pode['editar'])
                <a href="{{ route('tarefas.edit', $tarefa) }}" class="{{ $botao }} bg-superficie font-normal hover:bg-acento-suave"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
            @endif
            @can('tarefas.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('tarefas.destroy', $tarefa) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base text-texto">Excluir é para tarefa criada por engano. Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                        <button type="submit" class="w-full {{ $botao }} bg-red-700 text-superficie hover:bg-red-800">Excluir tarefa</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @if ($errors->acao->any() || $errors->has('acao') || $errors->has('motivo'))
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $errors->acao->first() ?: ($errors->first('acao') ?: $errors->first('motivo')) }}</p>
    @endif

    {{-- Ao concluir, o sistema pergunta pela próxima tarefa (núcleo D-46). --}}
    @if ($sugerirProxima && auth()->user()->can('tarefas.criar'))
        <section x-data="{ visivel: true }" x-show="visivel" class="mb-6 flex flex-wrap items-center gap-4 rounded-card bg-superficie shadow-suave p-6">
            <p class="flex-1 text-base"><span class="font-semibold text-titulo">Criar a próxima tarefa{{ $vinculo ? ' deste '.($tarefa->processo ? 'processo' : 'atendimento') : '' }}?</span> Ela fica ligada a esta, formando o histórico.</p>
            <a data-lightbox href="{{ route('tarefas.create', ['anterior' => $tarefa->codigo_publico]) }}" class="{{ $botao }} bg-acento text-titulo hover:bg-acento-texto">Criar a próxima</a>
            <button type="button" @click="visivel = false" class="rounded-pill px-3 py-2 text-base hover:bg-superficie">Agora não</button>
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
            <h2 class="mb-1 text-lg font-semibold text-titulo">{{ $tarefa->descricao }}</h2>
            <x-etiquetas-chips :etiquetas="$tarefa->etiquetas" class="mb-3" />
            @if ($tarefa->detalhes)
                <p class="mb-4 whitespace-pre-line text-base">{{ $tarefa->detalhes }}</p>
            @endif

            <dl class="grid gap-4 sm:grid-cols-3">
                {!! $dado('Data', $tarefa->data->format('d/m/Y')) !!}
                {!! $dado('Lista', $tarefa->lista?->nome) !!}
                {!! $dado('Responsáveis', $tarefa->responsaveis->pluck('name')->implode(', ')) !!}
                <div class="sm:col-span-3">
                    <dt class="text-base text-texto-secundario">Vínculo</dt>
                    <dd class="text-base">
                        @if ($vinculo)
                            <a href="{{ $linkVinculo }}" class="text-titulo hover:underline">{{ \App\Http\Controllers\TarefaController::nomeDoVinculo($vinculo) }}</a>
                        @else
                            Tarefa avulsa
                        @endif
                    </dd>
                </div>
                @if ($tarefa->prazo)
                    {!! $dado('Prazo processual', $tarefa->prazo->descricao.' · até '.$tarefa->prazo->data_fim->format('d/m/Y')) !!}
                @endif
            </dl>

            {{-- Ações conforme a situação (núcleo D-44, D-52; D44) --}}
            <div class="mt-6 flex flex-wrap gap-2">
                @if ($pode['feita'])
                    <form method="POST" action="{{ route('tarefas.feita', $tarefa) }}">@csrf<button type="submit" class="{{ $botao }} bg-acento text-titulo hover:bg-acento-texto">Marcar como feita</button></form>
                @endif
                @if ($pode['concluir'])
                    <form method="POST" action="{{ route('tarefas.concluir', $tarefa) }}">@csrf<button type="submit" class="{{ $botao }} bg-acento text-titulo hover:bg-acento-texto">Concluir</button></form>
                @endif
                @if ($pode['pendente'])
                    <form method="POST" action="{{ route('tarefas.pendente', $tarefa) }}">@csrf<button type="submit" class="{{ $botao }} bg-areia-clara font-normal  hover:bg-acento-suave">Voltar a pendente</button></form>
                @endif
                @if ($pode['reabrir'])
                    <details class="relative">
                        <summary class="cursor-pointer list-none {{ $botao }} bg-areia-clara font-normal  hover:bg-acento-suave">Reabrir</summary>
                        <form method="POST" action="{{ route('tarefas.reabrir', $tarefa) }}" class="absolute left-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                            @csrf
                            <input name="motivo" required maxlength="500" placeholder="Motivo para reabrir" class="mb-2 {{ $campo }}">
                            <button type="submit" class="w-full {{ $botao }} bg-acento text-titulo hover:bg-acento-texto">Reabrir tarefa</button>
                        </form>
                    </details>
                @endif
            </div>
            @if ($tarefa->situacao === \App\Enums\SituacaoTarefa::Feita && ! $pode['concluir'])
                <p class="mt-3 text-base text-texto-secundario">Aguardando a conferência de um administrador ou advogado principal.</p>
            @endif
        </section>

        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-4 font-semibold text-titulo">Histórico</h2>
            <ul class="space-y-2 text-base">
                <li>Criada por {{ $tarefa->criador?->name ?? 'sistema' }} em {{ $tarefa->created_at->format('d/m/Y H:i') }}{{ $tarefa->origem !== \App\Enums\OrigemTarefa::Manual ? ' ('.mb_strtolower($tarefa->origem->rotulo()).')' : '' }}</li>
                @if ($tarefa->feita_em)
                    <li>Feita em {{ $tarefa->feita_em->format('d/m/Y H:i') }}</li>
                @endif
                @if ($tarefa->concluida_em)
                    <li>Concluída por {{ $tarefa->concluidaPor?->name }} em {{ $tarefa->concluida_em->format('d/m/Y H:i') }}</li>
                @endif
                @if ($tarefa->tarefaAnterior)
                    <li>Depois de <a href="{{ route('tarefas.show', $tarefa->tarefaAnterior) }}" class="text-titulo hover:underline">{{ $tarefa->tarefaAnterior->descricao }}</a></li>
                @endif
                @foreach ($proximas as $proxima)
                    <li>Seguida por <a href="{{ route('tarefas.show', $proxima) }}" class="text-titulo hover:underline">{{ $proxima->descricao }}</a></li>
                @endforeach
            </ul>
        </section>
    </div>

    {{-- Comentários em thread (especificação 8.1) --}}
    <section class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-3 text-lg font-medium text-titulo">Anexos</h2>
        @if (session('status') && ! session('errors'))
            <p class="mb-3 text-base text-titulo">{{ session('status') }}</p>
        @endif
        @if ($erroAnexos)
            <p class="mb-3 text-base text-red-700">{{ $erroAnexos }}</p>
        @endif
        @if ($tarefa->processo_id === null)
            <p class="text-base text-texto-secundario">Esta tarefa não está ligada a um processo. Anexos ficam na pasta do processo.</p>
        @else
            <form method="POST" action="{{ route('tarefas.anexos.store', $tarefa) }}" enctype="multipart/form-data" class="mb-4 flex flex-wrap items-center gap-3">
                @csrf
                <input type="file" name="arquivo" required class="text-base">
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-medium text-titulo hover:opacity-90">Anexar no OneDrive</button>
                @error('arquivo', 'anexo')<span class="text-base text-red-700">{{ $message }}</span>@enderror
            </form>
            <form method="POST" action="{{ route('tarefas.anexos.onedrive', $tarefa) }}" class="mb-4 space-y-2">
                @csrf
                <x-anexos-onedrive />
                <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-medium text-titulo hover:opacity-90">Anexar selecionados do OneDrive</button>
                @error('anexos_onedrive', 'anexo')<span class="block text-base text-red-700">{{ $message }}</span>@enderror
            </form>
            <ul class="space-y-1 text-base">
                @forelse ($anexos as $anexo)
                    <li><a href="{{ $anexo['url'] }}" target="_blank" rel="noopener" class="text-titulo hover:underline">{{ $anexo['nome'] }}</a></li>
                @empty
                    <li class="text-texto-secundario">Nenhum anexo.</li>
                @endforelse
            </ul>
        @endif
    </section>

    <section class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Comentários</h2>

        <div class="mb-6 space-y-4">
            @forelse ($tarefa->comentarios as $comentario)
                <article id="comentario-{{ $comentario->id }}" x-data="{ respondendo: false }">
                    <p class="whitespace-pre-line text-base">{{ \App\Support\Mencoes::destacar($comentario->texto, $comentario->mencionados) }}</p>
                    <p class="mt-1 text-base text-texto-secundario">
                        {{ $comentario->autor?->name }} · {{ $comentario->created_at->format('d/m/Y H:i') }}
                        <button type="button" class="ml-2 text-titulo hover:underline" @click="respondendo = ! respondendo"><x-icone nome="resposta" pequeno class="inline align-[-0.15em]" /> Responder</button>
                    </p>

                    @if ($comentario->respostas->isNotEmpty())
                        <div class="ml-6 mt-3 space-y-3 rounded-card bg-superficie shadow-suave p-3">
                            @foreach ($comentario->respostas->sortBy('id') as $resposta)
                                <div id="comentario-{{ $resposta->id }}">
                                    <p class="whitespace-pre-line text-base">{{ \App\Support\Mencoes::destacar($resposta->texto, $resposta->mencionados) }}</p>
                                    <p class="mt-1 text-base text-texto-secundario">{{ $resposta->autor?->name }} · {{ $resposta->created_at->format('d/m/Y H:i') }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form x-show="respondendo" x-cloak method="POST" action="{{ route('tarefas.comentarios.store', $tarefa) }}" class="ml-6 mt-3">
                        @csrf
                        <input type="hidden" name="resposta_a_id" value="{{ $comentario->id }}">
                        <x-texto-com-mencoes name="texto" rows="2" placeholder="Sua resposta (use @ para mencionar)" aria-label="Resposta" :class="$areaTexto" />
                        <button type="submit" class="mt-2 {{ $botao }} bg-acento text-titulo hover:bg-acento-texto"><x-icone nome="resposta" pequeno class="inline align-[-0.15em]" /> Responder</button>
                    </form>
                </article>
            @empty
                <p class="text-base text-texto-secundario">Nenhum comentário.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('tarefas.comentarios.store', $tarefa) }}">
            @csrf
            <label for="comentario-texto" class="mb-1 block text-base font-medium">Novo comentário</label>
            <x-texto-com-mencoes id="comentario-texto" name="texto" rows="3" placeholder="Escreva o comentário. Use @ para mencionar alguém." :class="$areaTexto" :valor="old('texto')" />
            @error('texto', 'comentario') <p class="mt-1 text-base text-red-700">{{ $message }}</p> @enderror
            <button type="submit" class="mt-2 {{ $botao }} bg-acento text-titulo hover:bg-acento-texto">Comentar</button>
        </form>
    </section>
</x-layouts.app>
