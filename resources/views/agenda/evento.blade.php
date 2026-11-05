@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $dado = function (string $rotulo, ?string $valor): string {
        return '<div><dt class="text-base text-texto-secundario">'.e($rotulo).'</dt><dd class="text-base">'.(filled($valor) ? e($valor) : '<span class="text-texto-suave">—</span>').'</dd></div>';
    };
    $vinculo = $evento->processo ?? $evento->atendimento;
    $linkVinculo = match (true) {
        $evento->processo !== null => route('processos.show', $evento->processo),
        $evento->atendimento !== null => route('atendimentos.show', $evento->atendimento),
        default => null,
    };
    $quando = $evento->dia_inteiro
        ? $evento->inicio->format('d/m/Y').($evento->fim && ! $evento->fim->isSameDay($evento->inicio) ? ' a '.$evento->fim->format('d/m/Y') : '').' · dia inteiro'
        : $evento->inicio->format('d/m/Y H:i').($evento->fim ? ' até '.($evento->fim->isSameDay($evento->inicio) ? $evento->fim->format('H:i') : $evento->fim->format('d/m/Y H:i')) : '');
@endphp

<x-layouts.app titulo="Evento">
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <span class="rounded-pill bg-acento-suave px-3 py-1 text-base font-medium text-acento-forte">{{ $evento->situacao->rotulo() }}</span>
        <div class="ml-auto flex flex-wrap gap-2">
            <a data-personalizavel="agenda.evento.botao_adicionar_ao_google_agenda" href="{{ \App\Support\GoogleAgenda::link($evento->titulo, $evento->inicio, $evento->fim, $evento->dia_inteiro, collect([$evento->descricao, $evento->link_meet ? 'Meet: '.$evento->link_meet : null])->filter()->implode("\n\n"), $evento->local) }}" target="_blank" rel="noopener" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="calendario" pequeno class="inline align-[-0.15em]" /> Adicionar ao Google Agenda</a>
            @if ($evento->link_meet)
                <a data-personalizavel="agenda.evento.botao_entrar_no_meet" href="{{ $evento->link_meet }}" target="_blank" rel="noopener" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave"><x-icone nome="video" pequeno class="inline align-[-0.15em]" /> Entrar no Meet</a>
            @endif
            @can('agenda.editar')
                @if ($evento->situacao === \App\Enums\SituacaoEvento::Agendado)
                    <form method="POST" action="{{ route('eventos.situacao', $evento) }}">@csrf @method('PATCH')<input type="hidden" name="situacao" value="realizado"><button data-personalizavel="agenda.evento.botao_marcar_como_realizado" type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">Marcar como realizado</button></form>
                    <form method="POST" action="{{ route('eventos.situacao', $evento) }}" class="flex items-center gap-2">@csrf @method('PATCH')<input type="hidden" name="situacao" value="cancelado"><input name="motivo_cancelamento" required maxlength="500" placeholder="Motivo do cancelamento" class="rounded-pill bg-areia-clara px-3 py-2 text-base outline-none"><button type="submit" class="rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Cancelar evento</button></form>
                @else
                    <form method="POST" action="{{ route('eventos.situacao', $evento) }}">@csrf @method('PATCH')<input type="hidden" name="situacao" value="agendado"><button data-personalizavel="agenda.evento.botao_voltar_a_agendado" type="submit" class="rounded-pill bg-superficie px-4 py-2 text-base hover:bg-acento-suave">Voltar a agendado</button></form>
                @endif
                <a data-personalizavel="agenda.evento.botao_editar" href="{{ route('eventos.edit', $evento) }}" class="rounded-pill bg-acento px-4 py-2 text-base font-semibold text-titulo hover:bg-acento-texto"><x-icone nome="editar" pequeno class="inline align-[-0.15em]" /> Editar</a>
            @endcan
            @can('agenda.excluir')
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-pill px-4 py-2 text-base text-red-700 hover:bg-red-50">Excluir</summary>
                    <form method="POST" action="{{ route('eventos.destroy', $evento) }}" class="absolute right-0 z-10 mt-2 w-80 rounded-card bg-superficie p-4 shadow-suave">
                        @csrf
                        @method('DELETE')
                        <p class="mb-2 text-base">Para desmarcar, use "Cancelar evento". Excluir é para evento lançado por engano. Só o administrador restaura.</p>
                        <input name="motivo" required maxlength="500" placeholder="Motivo da exclusão" class="mb-2 {{ $campo }}">
                        <button type="submit" class="w-full rounded-pill bg-red-700 px-4 py-2 text-base font-semibold text-superficie hover:bg-red-800">Excluir evento</button>
                    </form>
                </details>
            @endcan
        </div>
    </div>

    @error('motivo')
        <p class="mb-6 rounded-pill bg-red-50 px-4 py-3 text-base text-red-700">{{ $message }}</p>
    @enderror

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <h2 class="mb-1 text-lg font-semibold text-titulo">{{ $evento->titulo }}</h2>
        <x-etiquetas-chips :etiquetas="$evento->etiquetas" class="mb-4" />
        <dl class="grid gap-4 sm:grid-cols-3">
            {!! $dado('Quando', $quando) !!}
            {!! \App\Support\MapaLocal::bloco('Local', $evento->local) !!}
            {!! $dado('Responsáveis', $evento->responsaveis->pluck('name')->implode(', ')) !!}
            <div>
                <dt class="text-base text-texto-secundario">Vínculo</dt>
                <dd class="text-base">
                    @if ($vinculo)
                        <a href="{{ $linkVinculo }}" class="text-acento-forte hover:underline">{{ \App\Http\Controllers\TarefaController::nomeDoVinculo($vinculo) }}</a>
                    @else
                        Sem vínculo
                    @endif
                </dd>
            </div>
            {!! $dado('Criado por', ($evento->criador?->name ?? '—').' em '.$evento->created_at->format('d/m/Y H:i')) !!}
        </dl>
        @if ($evento->descricao)
            <p class="mt-4 whitespace-pre-line text-base">{{ $evento->descricao }}</p>
        @endif
    </section>
</x-layouts.app>
