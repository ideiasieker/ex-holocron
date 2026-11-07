{{-- Cabeçalho da ficha: título e etiquetas à esquerda; Voltar, Estrela, Etiquetas, ⋮ e + à direita. --}}
@php($criador = \App\Models\User::query()->find($processo->criado_por))
<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="min-w-0 flex-1">
        <p class="text-[calc(1rem_+_6px)] font-bold text-titulo"><span class="mr-2 rounded-pill bg-areia-clara px-2 text-base font-medium">{{ $processo->rotuloNatureza() }}</span>{{ $principal?->nome ?? 'Sem cliente' }}</p>
        <div class="mt-1 flex flex-wrap items-center gap-2">
            <x-etiquetas-chips :etiquetas="$processo->etiquetas" />
        </div>
        <dl class="mt-1 flex flex-col text-base leading-tight">
            <div class="flex gap-2"><dt class="text-texto-secundario">Processo:</dt>
                <dd><button type="button" class="font-medium text-titulo underline hover:no-underline" title="Copiar número" x-data @click="navigator.clipboard.writeText(@js($processo->numeroCnjFormatado() ?? ''))">{{ $processo->numeroCnjFormatado() ?? 'Extrajudicial' }}</button></dd></div>
            <div class="flex gap-2"><dt class="text-texto-secundario">Pasta:</dt>
                <dd class="text-titulo">{{ $processo->codigo_pasta ?: '—' }}</dd></div>
            <div class="flex flex-wrap items-center gap-2"><dt class="text-texto-secundario">Status:</dt>
                <dd class="flex flex-wrap items-center gap-2">
                    <span class="rounded-pill bg-acento-suave px-3 py-0.5 text-titulo">{{ $processo->situacao->rotulo() }}</span>
                    <span class="text-texto">{{ $processo->instancia?->rotulo() ?? '—' }}</span>
                    @if ($processo->monitoramento)
                        <span @class(['inline-flex', 'text-green-700' => $processo->monitoramento->ativo, 'text-texto' => ! $processo->monitoramento->ativo]) title="{{ $processo->monitoramento->ativo ? 'Vinculado ao DataJud' : 'Não vinculado ao DataJud' }}"><x-icone nome="wifi" pequeno class="text-current" /></span>
                    @endif
                </dd></div>
            <div class="flex gap-2"><dt class="text-texto-secundario">Responsável:</dt>
                <dd class="text-titulo">{{ $processo->responsaveis->pluck('name')->implode(', ') ?: '—' }}</dd></div>
            <div class="flex gap-2"><dt class="text-texto-secundario">Criado por:</dt>
                <dd class="text-titulo">{{ $criador?->name ?? '—' }}</dd></div>
        </dl>
    </div>

    <div class="flex shrink-0 items-center gap-2">
        <button type="button" onclick="history.back()" class="rounded-pill p-2 text-texto hover:bg-areia-clara" aria-label="Voltar" title="Voltar"><x-icone nome="voltar" /></button>
        <form method="POST" action="{{ route('processos.importante', $processo) }}">
            @csrf
            <button type="submit" class="rounded-pill p-2 hover:bg-areia-clara {{ $importante ? 'text-yellow-400' : 'text-texto' }}" aria-pressed="{{ $importante ? 'true' : 'false' }}" aria-label="Importante" title="{{ $importante ? 'Importante (clique para desmarcar)' : 'Marcar como importante' }}">★</button>
        </form>
        @if ($podeEditar)
            <form method="POST" action="{{ route('processos.etiquetas', $processo) }}">
                @csrf
                <x-etiquetas em="processo" :selecionadas="$processo->etiquetas->pluck('id')->all()" :salvar-ao-alterar="true" apenas-icone />
            </form>
        @endif

        {{-- ⋮: ações do processo. As que ainda não existem aparecem sem ação. --}}
        <details class="relative">
            <summary class="cursor-pointer list-none rounded-pill p-2 text-texto hover:bg-areia-clara" aria-label="Mais ações" title="Mais ações"><span aria-hidden="true">⋮</span></summary>
            <div class="absolute right-0 z-30 mt-2 w-72 space-y-1 rounded-card bg-superficie p-2 text-base shadow-suave ring-1 ring-borda">
                @if ($podeEditar && $processo->etapa === \App\Enums\EtapaProcesso::Fazer)
                    <form method="POST" action="{{ route('processos.transformar.processo', $processo) }}" class="space-y-2 px-3 py-2">
                        @csrf
                        <label class="block">
                            <span class="mb-1 block font-medium text-titulo">Transformar em processo</span>
                            <input name="numero_cnj" value="{{ old('numero_cnj') }}" placeholder="Número CNJ (opcional)" class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                        </label>
                        <p class="text-texto-secundario">Sem CNJ, o processo fica extrajudicial e a data de distribuição é a de hoje.</p>
                        @error('numero_cnj')<p class="text-red-700">{{ $message }}</p>@enderror
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 font-semibold text-titulo hover:bg-acento-texto">Transformar em processo</button>
                    </form>
                @elseif ($podeEditar)
                    <form method="POST" action="{{ route('processos.transformar.caso', $processo) }}">
                        @csrf
                        <button type="submit" class="block w-full rounded-pill px-3 py-2 text-left hover:bg-areia-clara">Transformar em caso</button>
                    </form>
                @endif
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Apensar outro processo a este</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Apensar este processo a outro</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Alterar instância atual</span>
                @if ($processo->monitoramento)
                    <form method="POST" action="{{ route('processos.monitoramento', $processo) }}">
                        @csrf
                        <input type="hidden" name="vinculado" value="{{ $processo->monitoramento->ativo ? '0' : '1' }}">
                        <button type="submit" class="block w-full rounded-pill px-3 py-2 text-left hover:bg-areia-clara">{{ $processo->monitoramento->ativo ? 'Desvincular do Tribunal (DataJud)' : 'Vincular ao Tribunal (DataJud)' }}</button>
                    </form>
                @endif
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Imprimir relatório</span>
                <hr class="my-1 border-borda">
                @if ($podeEditar)
                    <a href="{{ route('processos.edit', $processo) }}" class="block rounded-pill px-3 py-2 hover:bg-areia-clara">Editar</a>
                @endif
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Encerrar</span>
                @can('processos.excluir')
                    <details>
                        <summary class="cursor-pointer list-none rounded-pill px-3 py-2 text-red-700 hover:bg-red-50">Excluir</summary>
                        <form method="POST" action="{{ route('processos.destroy', $processo) }}" class="mt-2 space-y-2 p-2">
                            @csrf
                            @method('DELETE')
                            <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="{{ $campo }}">
                            <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir processo</button>
                        </form>
                    </details>
                @endcan
            </div>
        </details>

        {{-- +: novos registros do processo. Os que ainda não existem aparecem sem ação. --}}
        <details class="relative">
            <summary class="cursor-pointer list-none rounded-pill p-2 text-texto hover:bg-areia-clara" aria-label="Adicionar" title="Adicionar"><span aria-hidden="true" class="text-lg leading-none">+</span></summary>
            <div class="absolute right-0 z-30 mt-2 w-72 space-y-1 rounded-card bg-superficie p-2 text-base shadow-suave ring-1 ring-borda">
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Tarefa</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Evento</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Prazo</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Audiência</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Histórico manual</span>
                <hr class="my-1 border-borda">
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Atendimento</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Honorário</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Honorário com % no êxito</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Despesa</span>
                <hr class="my-1 border-borda">
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Documentos</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Gerador de documentos</span>
                <hr class="my-1 border-borda">
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Recurso</span>
                <span class="block rounded-pill px-3 py-2 text-texto-suave">Desdobramento</span>
            </div>
        </details>
    </div>
</div>

{{-- Palavra de segurança do cliente principal, abaixo da linha de título e dos botões. --}}
@php($principal = $processo->contatos()->orderByPivot('principal', 'desc')->first())
<p class="mb-4 text-base"><span class="text-texto-secundario">Palavra de segurança:</span>
    <strong class="text-titulo">{{ $principal ? (\App\Services\PalavrasSeguranca::doContato($principal)?->palavra ?? 'será gerada com o primeiro contrato') : 'sem cliente' }}</strong></p>

