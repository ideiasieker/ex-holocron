<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    body { margin: 0; padding: 16px; background: #f4f4f1; font-family: Arial, Helvetica, sans-serif; color: #1f1f1f; font-size: 14px; }
    .cartao { max-width: 640px; margin: 0 auto; background: #ffffff; border-radius: 14px; padding: 24px; }
    h1 { font-size: 20px; margin: 0 0 12px; }
    h2 { font-size: 17px; margin: 0 0 10px; }
    h3 { font-size: 15px; margin: 0 0 8px; }
    p { margin: 0 0 12px; line-height: 1.5; }
    hr { border: 0; border-top: 1px solid #e5e5df; margin: 16px 0; }
    img { max-width: 100%; height: auto; border-radius: 14px; }
    ul, ol { padding-left: 22px; margin: 0 0 12px; }
    a { color: #6f6a32; }
    .botao { display: inline-block; margin-top: 12px; padding: 10px 18px; border-radius: 9px; background: #a8a254; color: #1f1f1f; text-decoration: none; font-weight: bold; }
</style>
</head>
<body>
    <div class="cartao">
        <h2>{{ $titulo }}</h2>
        {!! $corpoHtml !!}
        @if ($link)
            <p><a class="botao" href="{{ $link }}">Abrir no Holocron</a></p>
        @endif
    </div>
</body>
</html>
