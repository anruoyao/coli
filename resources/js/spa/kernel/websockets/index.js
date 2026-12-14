import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.ColibriBRConnected = false;
window.Pusher = Pusher;
window.Echo = Echo;
Pusher.logToConsole = import.meta.env.PUSHER_DEBUG_CONSOLE;
const isDevelopment = import.meta.env.DEV;
const pageLocation = window.location;
const reverbConfig = window.BackendEmbeds?.websockets?.reverb;
const reverbEnabled = isDevelopment
    ? import.meta.env.VITE_REVERB_CONNECTION_STATUS === 'on'
    : Boolean(reverbConfig?.enabled);
const reverbHost = isDevelopment ? import.meta.env.VITE_REVERB_HOST : pageLocation.hostname;
const reverbScheme = isDevelopment
    ? (import.meta.env.VITE_REVERB_SCHEME ?? 'http')
    : pageLocation.protocol.replace(':', '');
const reverbPort = isDevelopment
    ? (import.meta.env.VITE_REVERB_PORT ?? (reverbScheme === 'https' ? 443 : 80))
    : (pageLocation.port || (reverbScheme === 'https' ? 443 : 80));
const reverbKey = isDevelopment ? import.meta.env.VITE_REVERB_APP_KEY : reverbConfig?.key;

try {
    if (reverbEnabled && reverbKey) {
        window.ColibriBRD = new Echo({
            namespace: 'null',
            broadcaster: 'reverb',
            key: reverbKey,
            wsHost: reverbHost,
            wsPort: reverbPort,
            wssPort: reverbPort,
            forceTLS: reverbScheme === 'https',
            enabledTransports: ['ws', 'wss'],
            cluster: false
        });

        window.ColibriBRD.connector.pusher.connection.bind('connected', function() {
            console.log('📶 Websockets connection is established.');

            window.ColibriBRConnected = true;
        });
    }

    else {
        console.info("📶 Websockets connection is disabled. Please configure your broadcaster server and enable Reverb connection in your app settings. (ColibriPlus)");
    }
}

catch (error) {
    console.log(error);
}
