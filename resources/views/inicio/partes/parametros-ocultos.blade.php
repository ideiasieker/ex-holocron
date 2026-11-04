{{-- Repete na URL do formulário os parâmetros atuais da Início, exceto os listados em $excecoes. --}}
@php
    $parametros = \Illuminate\Support\Arr::except(request()->query(), $excecoes);
@endphp

@foreach (\Illuminate\Support\Arr::dot($parametros) as $nome => $valor)
    @php
        $partes = explode('.', $nome);
        $campo = array_shift($partes).collect($partes)->map(fn ($parte) => is_numeric($parte) ? '[]' : "[{$parte}]")->implode('');
    @endphp
    <input type="hidden" name="{{ $campo }}" value="{{ $valor }}">
@endforeach
