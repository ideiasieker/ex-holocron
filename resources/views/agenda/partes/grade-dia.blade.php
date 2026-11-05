{{-- Grade de um dia: linha de dia inteiro e uma linha a cada 30 minutos (00:00 às 23:30).
     Recebe $dia (Carbon) e $itens (coleção de itens da agenda). Clicar numa linha vazia cria um evento naquele horário. --}}
@php
    $diaInteiro = $itens->filter(fn (array $item): bool => $item['dia_inteiro']);
    $comHora = $itens->reject(fn (array $item): bool => $item['dia_inteiro'])
        ->groupBy(fn (array $item): string => $item['inicio']->format('H').':'.($item['inicio']->minute >= 30 ? '30' : '00'));
    $criarEm = fn (?string $horario) => route('eventos.create', ['data' => $horario ? $dia->format('Y-m-d').' '.$horario : $dia->format('Y-m-d')]);
@endphp

<section class="overflow-hidden rounded-card bg-superficie shadow-suave">
    <div class="flex cursor-pointer gap-3 border-b border-borda px-4 py-3 hover:bg-areia-clara" data-agenda-slot="{{ $criarEm(null) }}" title="Criar evento de dia inteiro">
        <span class="w-14 shrink-0 text-base font-medium text-texto-secundario">Dia</span>
        <div class="flex-1 space-y-1">
            @forelse ($diaInteiro as $item)
                @include('agenda.partes.item')
            @empty
                <span class="text-base text-texto-suave">Sem compromissos de dia inteiro</span>
            @endforelse
        </div>
    </div>

    @for ($minutos = 0; $minutos < 24 * 60; $minutos += 30)
        @php
            $chave = sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
            $noHorario = $comHora->get($chave, collect());
        @endphp
        <div class="flex cursor-pointer gap-3 border-b border-borda px-4 py-2 last:border-0 hover:bg-areia-clara" data-agenda-slot="{{ $criarEm($chave) }}" title="Criar evento às {{ $chave }}">
            <span class="w-14 shrink-0 font-mono text-base text-texto-secundario">{{ $chave }}</span>
            <div class="flex-1 space-y-1">
                @foreach ($noHorario as $item)
                    @include('agenda.partes.item')
                @endforeach
            </div>
        </div>
    @endfor
</section>
