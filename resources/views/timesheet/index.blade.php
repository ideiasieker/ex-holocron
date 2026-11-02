@php
    $horas = fn (int $minutos): string => intdiv($minutos, 60).'h'.str_pad((string) ($minutos % 60), 2, '0', STR_PAD_LEFT);
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-acento-texto';
@endphp

<x-layouts.app titulo="Timesheet">
    <div class="mb-4 flex justify-end"><x-exportar /></div>
    @if ($errors->any())
        <p class="mb-4 rounded-card bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</p>
    @endif

    @if ($proprio)
        <div class="mb-6 grid gap-4 lg:grid-cols-2">
            {{-- Cronômetro --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-3 font-semibold text-titulo">Cronômetro</h2>
                @if ($ativo)
                    <p class="mb-3 text-sm">Contando desde {{ $ativo->iniciado_em->format('d/m H:i') }}: <span class="font-medium">{{ $ativo->atividade }}</span></p>
                    <form method="POST" action="{{ route('cronometro.parar') }}">
                        @csrf
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Parar e lançar</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('cronometro.iniciar') }}" class="space-y-3">
                        @csrf
                        <input name="atividade" maxlength="255" placeholder="Atividade (ex.: elaboração de petição)" aria-label="Atividade" class="{{ $campo }}">
                        <x-seletor-contato nome="processo_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                        <x-seletor-contato nome="caso_id" rotulo="ou Caso" :url="route('casos.buscar')" vazio="Nenhum caso encontrado." />
                        <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Iniciar cronômetro</button>
                    </form>
                    <p class="mt-2 text-xs text-texto-secundario">Também dá para iniciar pela tarefa. O cronômetro continua contando com a aba fechada.</p>
                @endif
            </section>

            {{-- Lançamento manual --}}
            <section class="rounded-card bg-superficie p-6 shadow-suave">
                <h2 class="mb-3 font-semibold text-titulo">Lançar horas</h2>
                <form method="POST" action="{{ route('timesheet.store') }}" class="space-y-3">
                    @csrf
                    <input name="atividade" value="{{ old('atividade') }}" maxlength="255" placeholder="Atividade" aria-label="Atividade" class="{{ $campo }}">
                    <x-seletor-contato nome="processo_id" rotulo="Processo" :url="route('processos.buscar')" vazio="Nenhum processo encontrado." />
                    <x-seletor-contato nome="caso_id" rotulo="ou Caso" :url="route('casos.buscar')" vazio="Nenhum caso encontrado." />
                    <div class="grid grid-cols-3 gap-3">
                        <div><label for="dia" class="mb-1 block text-sm font-medium">Dia</label><input id="dia" type="date" name="dia" value="{{ old('dia', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" required class="{{ $campo }}"></div>
                        <div><label for="inicio" class="mb-1 block text-sm font-medium">Início</label><input id="inicio" type="time" name="inicio" value="{{ old('inicio') }}" required class="{{ $campo }}"></div>
                        <div><label for="fim" class="mb-1 block text-sm font-medium">Fim</label><input id="fim" type="time" name="fim" value="{{ old('fim') }}" required class="{{ $campo }}"></div>
                    </div>
                    <button type="submit" class="rounded-pill bg-acento px-4 py-2 text-sm font-semibold text-titulo hover:bg-acento-texto">Lançar</button>
                </form>
            </section>
        </div>
    @endif

    <section class="rounded-card bg-superficie p-6 shadow-suave">
        <div class="mb-4 flex flex-wrap items-end gap-4">
            <form method="GET" action="{{ route('timesheet.index') }}">
                <label for="usuario" class="mb-1 block text-sm font-medium">Horas de</label>
                <select id="usuario" name="usuario" onchange="this.form.submit()" class="rounded-pill bg-areia-clara px-3 py-2 text-sm outline-none">
                    @foreach ($usuarios as $usuario)
                        <option value="{{ $usuario->id }}" @selected($usuario->id === $usuarioId)>{{ $usuario->name }}</option>
                    @endforeach
                </select>
            </form>
            <p class="ml-auto text-sm">Total no período: <span class="font-semibold text-titulo">{{ $horas($totalMinutos) }}</span></p>
        </div>

        <x-periodo-barra rota="timesheet.index" :modo="$modo" :periodo="$periodo" />

        <ul class="space-y-1 text-sm">
            @forelse ($registros as $registro)
                <li class="flex flex-wrap items-center gap-3 rounded-pill px-3 py-2 hover:bg-areia-clara">
                    <span class="w-36 text-texto-secundario">{{ $registro->iniciado_em->format('d/m/Y H:i') }}</span>
                    <span class="w-16 font-medium">{{ $registro->estaCorrendo() ? 'contando' : $horas((int) $registro->minutos) }}</span>
                    <span class="flex-1">{{ $registro->atividade ?: $registro->tarefa?->descricao }}</span>
                    <span class="text-xs text-texto-secundario">
                        @if ($registro->processo)
                            <a href="{{ route('processos.show', $registro->processo) }}" class="text-acento-forte hover:underline">{{ $registro->processo->numeroCnjFormatado() ?? $registro->processo->objeto }}</a>
                        @elseif ($registro->caso)
                            <a href="{{ route('casos.show', $registro->caso) }}" class="text-acento-forte hover:underline">Caso: {{ \Illuminate\Support\Str::limit($registro->caso->descricao, 40) }}</a>
                        @endif
                    </span>
                    @if ($proprio && ! $registro->estaCorrendo())
                        <form method="POST" action="{{ route('timesheet.destroy', $registro) }}" onsubmit="return confirm('Excluir este lançamento?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-700 hover:underline">Excluir</button>
                        </form>
                    @endif
                </li>
            @empty
                <li class="text-texto-suave">Nenhuma hora lançada no período.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.app>
