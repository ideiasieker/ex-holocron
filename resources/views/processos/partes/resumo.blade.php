{{-- Resumo do processo: duas colunas, 70% à esquerda e 30% à direita. --}}
@php
    $ultimosHistoricos = $linhaDoTempo->take(5);
    $proximas = collect()
        ->concat($processo->tarefas->where('situacao', \App\Enums\SituacaoTarefa::Pendente)->map(fn ($tarefa) => ['data' => $tarefa->data, 'tipo' => 'Tarefa', 'titulo' => $tarefa->descricao]))
        ->concat($processo->prazos->map(fn ($prazo) => ['data' => $prazo->data_fim, 'tipo' => 'Prazo', 'titulo' => $prazo->descricao]))
        ->concat($processo->audiencias->map(fn ($audiencia) => ['data' => $audiencia->data_hora, 'tipo' => 'Audiência', 'titulo' => $audiencia->local ?: 'Audiência']))
        ->filter(fn (array $item): bool => $item['data'] !== null && $item['data']->isFuture())
        ->sortBy(fn (array $item): int => $item['data']->timestamp)
        ->values();
    $autor = $processo->contatos()->orderByPivot('principal', 'desc')->first();
@endphp

<div x-show="aba === 'informacoes'" class="grid gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
    {{-- Coluna da esquerda (70%) --}}
    <div class="min-w-0 space-y-6">
        <section data-personalizavel="processos.bloco_dados" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-dados-processo">
            <h2 id="titulo-dados-processo" class="mb-4 font-semibold text-titulo">Dados do processo</h2>
            <dl class="grid gap-x-6 gap-y-3 text-base sm:grid-cols-2">
                <div><dt class="text-texto-secundario">Ação</dt><dd class="text-titulo">{{ $processo->tipo_acao ?: '—' }}</dd></div>
                <div><dt class="text-texto-secundario">Número</dt><dd class="text-titulo">{{ $processo->numeroCnjFormatado() ?? '—' }}</dd></div>
                <div><dt class="text-texto-secundario">Valor da causa</dt><dd class="text-titulo">{{ $processo->valor_causa !== null ? \App\Support\Avisos::dinheiro($processo->valor_causa) : '—' }}</dd></div>
                <div><dt class="text-texto-secundario">Valor da condenação</dt><dd class="text-titulo">{{ $processo->valor_condenacao !== null ? \App\Support\Avisos::dinheiro($processo->valor_condenacao) : '—' }}</dd></div>
                <div><dt class="text-texto-secundario">Distribuído em</dt><dd class="text-titulo">{{ $processo->data_distribuicao?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="text-texto-secundario">Criado em</dt><dd class="text-titulo">{{ $processo->created_at?->format('d/m/Y') ?? '—' }}</dd></div>
                <div class="sm:col-span-2 border-t border-borda pt-3"><dt class="text-texto-secundario">Autor (cliente principal)</dt><dd class="text-titulo">{{ $autor?->nome ?? 'Sem cliente' }}</dd></div>
            </dl>
        </section>

        <section data-personalizavel="processos.bloco_partes" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-partes">
            <h2 id="titulo-partes" class="mb-4 font-semibold text-titulo">Partes</h2>
            <ul class="mb-4 divide-y divide-borda text-base">
                @forelse ($processo->contatos->unique(fn ($contato) => $contato->id.'-'.$contato->pivot->qualificacao_id) as $parte)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span class="font-medium">{{ $parte->nome }}</span>
                        <span class="text-texto-secundario">{{ $qualificacoes->firstWhere('id', $parte->pivot->qualificacao_id)?->nome ?? '—' }}</span>
                    </li>
                @empty
                    <li class="py-2 text-texto-suave">Nenhuma parte cadastrada.</li>
                @endforelse
            </ul>

            @can('processos.editar')
                <form method="POST" action="{{ route('processos.partes.store', $processo) }}" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    @csrf
                    <x-seletor-contato nome="contato_id" rotulo="Adicionar parte" />
                    <div>
                        <label for="parte-qualificacao" class="mb-1 block text-base font-medium">Qualificação</label>
                        <select id="parte-qualificacao" name="qualificacao_id" required class="block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto">
                            <option value="">Escolha</option>
                            @foreach ($qualificacoes->where('ativo', true)->whereNull('deleted_at') as $qualificacao)
                                <option value="{{ $qualificacao->id }}">{{ $qualificacao->nome }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto">Adicionar</button>
                </form>
            @endcan
        </section>

        <section data-personalizavel="processos.bloco_historicos" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-ultimos-historicos">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="titulo-ultimos-historicos" class="font-semibold text-titulo">Últimos históricos</h2>
                <button type="button" @click="aba = 'andamentos'" class="text-base text-acento-forte hover:underline" aria-label="Abrir o histórico completo">Ver histórico ↗</button>
            </div>
            <ul class="divide-y divide-borda text-base">
                @forelse ($ultimosHistoricos as $item)
                    <li class="grid gap-3 py-2 sm:grid-cols-[7rem_9rem_minmax(0,1fr)]">
                        <span class="tabular-nums">{{ $item['data']->format($item['data']->format('H:i') === '00:00' ? 'd/m/Y' : 'd/m/Y H:i') }}</span>
                        <span>{{ $item['descricao'] }}</span>
                        <span class="min-w-0 truncate">{{ $item['conteudo'] }}</span>
                    </li>
                @empty
                    <li class="py-2 text-texto-suave">Nada no histórico ainda.</li>
                @endforelse
            </ul>
        </section>

        <section data-personalizavel="processos.bloco_recursos" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-recursos">
            <h2 id="titulo-recursos" class="mb-2 font-semibold text-titulo">Recursos e desdobramentos</h2>
            <p class="text-base text-texto-suave">Nenhum recurso ou desdobramento cadastrado.</p>
        </section>

        <section data-personalizavel="processos.bloco_apensos" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-apensos">
            <h2 id="titulo-apensos" class="mb-2 font-semibold text-titulo">Apensos</h2>
            @forelse ($processo->vinculados as $vinculo)
                @if ($vinculo->processo && $vinculo->processo->visivelPara(auth()->user()))
                    <p class="text-base"><a href="{{ route('processos.show', $vinculo->processo) }}" class="font-medium text-acento-forte hover:underline">{{ $vinculo->processo->numeroCnjFormatado() ?? 'Extrajudicial' }}</a></p>
                @else
                    <p class="text-base text-texto-secundario">{{ $vinculo->processo?->numeroCnjFormatado() ?? 'Processo restrito' }}</p>
                @endif
            @empty
                <p class="text-base text-texto-suave">Nenhum processo apensado.</p>
            @endforelse
        </section>
    </div>

    {{-- Coluna da direita (30%) --}}
    <div class="min-w-0 space-y-6">
        <section data-personalizavel="processos.bloco_proximas" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-proximas">
            <div class="mb-4 flex items-center justify-between">
                <h2 id="titulo-proximas" class="font-semibold text-titulo">Próximas atividades</h2>
                <button type="button" @click="aba = 'atividades'" class="text-base text-acento-forte hover:underline" aria-label="Abrir atividades">Ver ↗</button>
            </div>
            <ul class="space-y-3 text-base">
                @forelse ($proximas->take(5) as $item)
                    <li>
                        <p class="text-texto-secundario">{{ strtoupper($item['tipo']) }}</p>
                        <p class="text-titulo">{{ $item['titulo'] }}</p>
                        <p class="text-texto-secundario">{{ $item['data']->format('d/m/Y') }}</p>
                    </li>
                @empty
                    <li class="text-texto-suave">Nenhuma atividade futura.</li>
                @endforelse
            </ul>
        </section>

        <section data-personalizavel="processos.bloco_atendimentos" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-atendimentos">
            <h2 id="titulo-atendimentos" class="mb-2 font-semibold text-titulo">Atendimentos</h2>
            <p class="text-base text-texto-suave">Nenhum atendimento relacionado.</p>
        </section>

        <section data-personalizavel="processos.bloco_honorarios" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-honorarios-bloco">
            <h2 id="titulo-honorarios-bloco" class="mb-4 font-semibold text-titulo">Honorários</h2>
            <dl class="space-y-2 text-base">
                <div class="flex justify-between"><dt class="text-texto-secundario">Faturado</dt><dd>{{ \App\Support\Avisos::dinheiro($resumoFinanceiro['honorarios']['faturado']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-texto-secundario">A faturar</dt><dd>{{ \App\Support\Avisos::dinheiro($resumoFinanceiro['honorarios']['a_faturar']) }}</dd></div>
                <div class="flex justify-between border-t border-borda pt-2"><dt class="text-texto-secundario">Total lançado</dt><dd>{{ \App\Support\Avisos::dinheiro($resumoFinanceiro['honorarios']['total']) }}</dd></div>
            </dl>
            <a href="{{ route('processos.exito', $processo) }}" class="mt-3 inline-block text-base text-acento-forte hover:underline">Honorário de êxito</a>
        </section>

        <section data-personalizavel="processos.bloco_despesas" class="rounded-card bg-superficie p-6 shadow-suave" aria-labelledby="titulo-despesas">
            <h2 id="titulo-despesas" class="mb-4 font-semibold text-titulo">Despesas</h2>
            <dl class="space-y-2 text-base">
                <div class="flex justify-between"><dt class="text-texto-secundario">Reembolsado</dt><dd>{{ \App\Support\Avisos::dinheiro($resumoFinanceiro['despesas']['faturado']) }}</dd></div>
                <div class="flex justify-between"><dt class="text-texto-secundario">A reembolsar</dt><dd>{{ \App\Support\Avisos::dinheiro($resumoFinanceiro['despesas']['a_faturar']) }}</dd></div>
                <div class="flex justify-between border-t border-borda pt-2"><dt class="text-texto-secundario">Total lançado</dt><dd>{{ \App\Support\Avisos::dinheiro($resumoFinanceiro['despesas']['total']) }}</dd></div>
            </dl>
        </section>
    </div>
@can('financeiro.acessar')
    @php($lancamentosDoProcesso = \App\Models\Lancamento::query()->where('processo_id', $processo->id)->orderBy('data_vencimento')->get())
    @php($formasPagamento = \App\Models\FormaPagamento::query()->where('ativo', true)->orderBy('nome')->get())
    <div class="mt-6">@include('financeiro.partes.baixas', ['lancamentos' => $lancamentosDoProcesso, 'formas' => $formasPagamento])</div>
@endcan
</div>
