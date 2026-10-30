import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

// A configuração vem das meta tags da página (partials/reverb), lida em tempo
// de execução. Assim a mesma imagem serve dev e produção, cada um com sua chave.
const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content;

const key = meta('reverb-key');

if (key) {
    const port = Number(meta('reverb-port') ?? 443);

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: meta('reverb-host'),
        wsPort: port,
        wssPort: port,
        forceTLS: (meta('reverb-scheme') ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
