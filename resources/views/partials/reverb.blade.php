{{-- Configuração pública do WebSocket (Reverb), lida por resources/js/echo.js. Incluir no <head> do layout. --}}
@if (config('broadcasting.default') === 'reverb' && filled(config('broadcasting.connections.reverb.key')))
    <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.public.host') }}">
    <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.public.port') }}">
    <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.public.scheme') }}">
@endif
