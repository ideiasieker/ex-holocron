@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $pendentes = $prazo->solicitacoes->where('situacao', \App\Enums\SituacaoSolicitacao::Pendente);
@endphp

<x-layouts.app titulo="Prazo">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">{{ $prazo->estado?->nome }}</span>
        @if ($prazo->estaAtrasado())
            <span class="rounded-pill bg-red-100 px-3 py-1 text-base font-medium text-red-800">Atrasado</span>
        @elseif ($prazo->estaEm(\App\Enums\SituacaoPrazo::Aberto) && $prazo->data_fim->isToday())
            <span class="rounded-pill bg-red-100 px-3 py-1 text-base font-medium text-red-800">Vence hoje</span>
        @endif
        <span class="rounded-pill bg-superficie px-3 py-1 text-base">Versão {{ $prazo->versao }}</span>

        <div class="ml-auto flex flex-wrap gap-2">
            <a data-personalizavel="prazos.prazo.botao_adicionar_ao_google_agenda" href="{{ \App\Support\GoogleAgenda::link('Prazo: '.$prazo->descricao, $prazo->data_fim, null, true, collect([$prazo->processo?->numeroCnjFormatado() ? 'Processo '.$prazo->processo->numeroCnjFormatado() : null, route('prazos.show', $prazo)])->filter()->implode("\n")) }}" target="_blank" rel="noopener" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="calendario" pequeno class="inline align-[-0.15em]" /> Adicionar ao Google Agenda</a>
            @can('prazos_audiencias.editar')
                <form method="POST" action="{{ route('prazos.estado', $prazo) }}" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <label for="estado_id" class="text-base">Estado</label>
                    <select id="estado_id" name="estado_id" onchange="this.form.submit()" class="rounded-pill bg-superficie px-3 py-2 text-base outline-none">
                        @foreach ($estados as $estado)
                            <option value="{{ $estado->id }}" @selected($prazo->estado_id === $estado->id)>{{ $estado->nome }}</option>
                        @endforeach
                    </select>
                </form>
            @endcan
            @can('prazos_audiencias.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('prazos.destroy', $prazo) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base">Excluir é para prazo lançado por engano. Prazo que não corre mais muda de estado (cancelado, suspenso). Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                        <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir prazo</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-card bg-superficie p-6 shadow-suave lg:col-span-2">
            <h2 class="mb-4 text-lg font-semibold text-titulo">{{ $prazo->descricao }}</h2>
            <dl class="grid gap-4 sm:grid-cols-3">
                {!! $dado('Fim', $prazo->data_fim->format('d/m/Y')) !!}
                {!! $dado('Início', $prazo->data_inicio?->format('d/m/Y')) !!}
                {!! $dado('Contagem', $prazo->dias.' '.($prazo->tipo_contagem === \App\Enums\TipoContagem::DiasUteis ? 'dias úteis' : 'dias corridos')) !!}
                {!! $dado('Tipo', $prazo->tipo?->rotulo()) !!}
                {!! $dado('Responsável', $prazo->responsavel?->name) !!}
                <div>
                    <dt class="text-base text-texto-secundario">Processo</dt>
                    <dd class="text-base">
                        @if ($prazo->processo)
                            <a href="{{ route('processos.show', $prazo->processo) }}" class="text-acento-forte hover:underline">{{ $prazo->processo->numeroCnjFormatado() ?? 'Processo extrajudicial' }}</a>
                        @endif
                    </dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-base text-texto-secundario">Origem</dt>
                    <dd class="text-base">
                        @if ($prazo->publicacao)
                            <a href="{{ route('publicacoes.show', $prazo->publicacao) }}" class="text-acento-forte hover:underline">Publicação de {{ $prazo->publicacao->data_disponibilizacao?->format('d/m/Y') }}</a>
                        @elseif ($prazo->andamento)
                            Andamento de {{ $prazo->andamento->data->format('d/m/Y') }}
                        @else
                            Lançado à mão
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Remarcação: quem decide remarca direto; os demais pedem (D-85a). --}}
        <section class="rounded-card bg-superficie p-6 shadow-suave">
            <h2 class="mb-1 font-semibold text-titulo">{{ $decide ? 'Remarcar' : 'Pedir remarcação' }}</h2>
            <p class="mb-4 text-base text-texto-secundario">{{ $decide ? 'A versão atual fica no histórico.' : 'O administrador ou o advogado principal decide.' }}</p>
            @if ($errors->remarcacao->any())
                <p class="mb-3 text-base text-red-700">{{ $errors->remarcacao->first() }}</p>
            @endif
            <details @if ($errors->remarcacao->any()) open @endif>
                <summary class="cursor-pointer text-base text-acento-forte">Abrir formulário</summary>
                <form method="POST" action="{{ route('prazos.remarcar', $prazo) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                    @csrf
                    @include('prazos-audiencias.partes.contagem', [
                        'prefixo' => 'remarcar',
                        'valores' => [
                            'data_inicio' => $prazo->data_inicio?->format('Y-m-d'),
                            'dias' => $prazo->dias,
                            'tipo_contagem' => $prazo->tipo_contagem?->value,
                            'data_fim' => $prazo->data_fim->format('Y-m-d'),
                            'responsavel_id' => $prazo->responsavel_id,
                        ],
                    ])
                    <div class="sm:col-span-2">
                        <label for="remarcar-motivo" class="mb-1 block text-base font-medium">Motivo</label>
                        <input id="remarcar-motivo" name="motivo" required maxlength="1000" value="{{ old('motivo') }}" class="{{ $campo }}">
                    </div>
                    <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto sm:col-span-2">{{ $decide ? 'Remarcar' : 'Enviar pedido' }}</button>
                </form>
            </details>
        </section>
    </div>

    @if ($pendentes->isNotEmpty())
        <section data-personalizavel="prazos.prazo.bloco_pedidos_de_remarcacao_pendentes" class="mt-6 rounded-card bg-amber-100 p-6">
            <h2 class="mb-3 font-semibold text-amber-900">Pedidos de remarcação pendentes</h2>
            @foreach ($pendentes as $solicitacao)
                <div class="mb-3">
                    @include('prazos-audiencias.partes.proposta', ['solicitacao' => $solicitacao, 'ePrazo' => true, 'usuarios' => $usuarios])
                    <p class="text-base">Motivo: {{ $solicitacao->motivo }} · {{ $solicitacao->solicitante?->name }}, {{ $solicitacao->created_at->format('d/m/Y H:i') }}</p>
                    @if ($decide)
                        @include('prazos-audiencias.partes.decidir', ['solicitacao' => $solicitacao])
                    @endif
                </div>
            @endforeach
        </section>
    @endif

    {{-- Histórico de versões (D08): nunca sobrescreve. --}}
    <section data-personalizavel="prazos.prazo.bloco_historico_de_versoes" class="mt-6 rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-4 font-semibold text-titulo">Histórico de versões</h2>
        <ul class="space-y-3 text-base">
            @foreach ($prazo->historico->sortByDesc('versao') as $versao)
                <li>
                    <span class="font-medium">Versão {{ $versao->versao }}</span>: fim {{ $versao->data_fim?->format('d/m/Y') }}, {{ $versao->dias }} {{ $versao->tipo_contagem === \App\Enums\TipoContagem::DiasUteis ? 'dias úteis' : 'dias corridos' }} desde {{ $versao->data_inicio?->format('d/m/Y') }}, responsável {{ $usuarios->firstWhere('id', $versao->responsavel_id)?->name ?? '—' }}
                    <span class="block text-base text-texto-secundario">{{ $versao->motivo }} · {{ $versao->autor?->name }}, {{ $versao->criado_em?->format('d/m/Y H:i') }}</span>
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.app>
