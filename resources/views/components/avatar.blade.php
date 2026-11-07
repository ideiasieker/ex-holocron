{{-- Avatar redondo: foto do usuário ou a inicial do nome, como na topbar. --}}
@props(['nome' => '', 'usuario' => null, 'tamanho' => 'size-8'])

@if ($usuario?->foto_caminho)
    <img src="{{ route('perfil.foto.show', $usuario) }}" alt="" {{ $attributes->class(["$tamanho shrink-0 rounded-full object-cover"]) }}>
@else
    <span {{ $attributes->class(["flex $tamanho shrink-0 items-center justify-center rounded-full bg-acento text-base font-semibold text-titulo"]) }} aria-hidden="true">
        {{ mb_strtoupper(mb_substr((string) $nome, 0, 1)) }}
    </span>
@endif
