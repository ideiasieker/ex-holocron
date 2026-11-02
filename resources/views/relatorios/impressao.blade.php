<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #222; margin: 0; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p.periodo { margin: 0 0 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #E5E5DF; font-weight: bold; }
        td.numero { text-align: right; white-space: nowrap; }
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
        }
    </style>
    @if ($imprimirAoAbrir)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</head>
<body>
    <h1>{{ $titulo }}</h1>
    <p class="periodo">Período: {{ $de->format('d/m/Y') }} a {{ $ate->format('d/m/Y') }}</p>
    <table>
        <thead>
            <tr>
                @foreach ($colunas as $coluna)<th>{{ $coluna }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($linhas as $linha)
                <tr>
                    @foreach ($linha as $valor)
                        <td @class(['numero' => is_int($valor) || is_float($valor)])>{{ is_float($valor) ? number_format($valor, 2, ',', '.') : $valor }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($colunas) }}">Nada no período.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
