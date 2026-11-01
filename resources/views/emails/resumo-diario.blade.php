@foreach ($secoes as $secao)
{{ $secao['titulo'] }}
@foreach ($secao['itens'] as $item)
- {{ $item }}
@endforeach

@endforeach
Abrir o Holocron: {{ config('app.url') }}
