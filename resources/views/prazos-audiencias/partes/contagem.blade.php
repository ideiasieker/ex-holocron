{{-- Campos da contagem do prazo, no cadastro e na remarcação. Recebe $usuarios, $contagens e $valores (array). --}}
@php
    $campo = 'block w-full rounded-pill bg-areia-clara px-3 py-2 text-base outline-none focus:ring-2 focus:ring-acento-texto';
    $rotulo = 'mb-1 block text-base font-medium';
    $prefixo = $prefixo ?? 'prazo';
@endphp

<div>
    <label for="{{ $prefixo }}-inicio" class="{{ $rotulo }}">Início</label>
    <input id="{{ $prefixo }}-inicio" name="data_inicio" type="date" required value="{{ old('data_inicio', $valores['data_inicio'] ?? today()->format('Y-m-d')) }}" class="{{ $campo }}">
</div>
<div>
    <label for="{{ $prefixo }}-dias" class="{{ $rotulo }}">Dias</label>
    <input id="{{ $prefixo }}-dias" name="dias" type="number" min="0" max="3650" required value="{{ old('dias', $valores['dias'] ?? 15) }}" class="{{ $campo }}">
</div>
<div>
    <label for="{{ $prefixo }}-contagem" class="{{ $rotulo }}">Contagem</label>
    <select id="{{ $prefixo }}-contagem" name="tipo_contagem" class="{{ $campo }}">
        @foreach ($contagens as $contagem)
            <option value="{{ $contagem->value }}" @selected(old('tipo_contagem', $valores['tipo_contagem'] ?? 'dias_uteis') === $contagem->value)>{{ $contagem->rotulo() }}</option>
        @endforeach
    </select>
</div>
<div>
    <label for="{{ $prefixo }}-fim" class="{{ $rotulo }}">Fim (opcional)</label>
    <input id="{{ $prefixo }}-fim" name="data_fim" type="date" value="{{ old('data_fim', $valores['data_fim'] ?? '') }}" class="{{ $campo }}">
</div>
<div class="sm:col-span-2">
    <label for="{{ $prefixo }}-responsavel" class="{{ $rotulo }}">Responsável (único)</label>
    <select id="{{ $prefixo }}-responsavel" name="responsavel_id" class="{{ $campo }}">
        @foreach ($usuarios as $usuario)
            <option value="{{ $usuario->id }}" @selected((int) old('responsavel_id', $valores['responsavel_id'] ?? auth()->id()) === $usuario->id)>{{ $usuario->name }}</option>
        @endforeach
    </select>
</div>
<p class="text-base text-texto-secundario sm:col-span-4">Sem o fim, o sistema conta os dias a partir do início (dias úteis pulam fins de semana e feriados cadastrados). O cálculo final é do advogado responsável.</p>
