@php
    $parametros = array_filter([
        'numero_cnj' => $linha['numero_cnj'],
        'tribunal' => $linha['tribunal'] ?? null,
        'orgao_julgador' => $linha['orgao_julgador'] ?? null,
        'tipo_acao' => $linha['classe'] ?? null,
    ], fn ($valor): bool => filled($valor));
    $parametrosAdicionar = array_filter([
        'numero' => $linha['numero_cnj'],
        'tribunal' => $linha['tribunal'] ?? null,
        'orgao_julgador' => $linha['orgao_julgador'] ?? null,
    ], fn ($valor): bool => filled($valor));
@endphp

@if ($existente)
    <span class="text-texto-suave">Já cadastrado</span>
@elseif (auth()->user()->can('processos.criar'))
    @if ($principal)
        @foreach (\App\Enums\TipoVinculoProcesso::cases() as $tipo)
            <a href="{{ route('processos.create', [...$parametros, 'origem' => $principal->codigo_publico, 'vinculo' => $tipo->value]) }}" class="block text-titulo hover:underline">Cadastrar como {{ mb_strtolower($tipo->rotulo()) }}</a>
        @endforeach
    @else
        <a href="{{ route('processos.create', $parametros) }}" class="block text-titulo hover:underline">Cadastrar processo</a>
    @endif
@else
    <span class="text-texto-suave">Não cadastrado</span>
@endif
