import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// eslint-disable-next-line @typescript-eslint/no-explicit-any
type EchoInstance = any;

declare global {
  interface Window {
    Pusher: typeof Pusher;
    Echo: EchoInstance;
  }
}

window.Pusher = Pusher;

let echoInstance: EchoInstance | null = null;

export function getEcho(): EchoInstance {
  if (echoInstance) return echoInstance;

  const key = import.meta.env.VITE_REVERB_APP_KEY || 'local-key';
  const host = import.meta.env.VITE_REVERB_HOST || 'localhost';
  const port = Number(import.meta.env.VITE_REVERB_PORT || 8080);
  const scheme = import.meta.env.VITE_REVERB_SCHEME || 'http';

  echoInstance = new Echo({
    broadcaster: 'reverb',
    key,
    wsHost: host,
    wsPort: port,
    wssPort: port,
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${import.meta.env.VITE_API_ORIGIN || 'http://localhost:8000'}/broadcasting/auth`,
    auth: {
      headers: {
        Authorization: `Bearer ${localStorage.getItem('token') || ''}`,
        Accept: 'application/json',
      },
    },
  });

  return echoInstance;
}

export function disconnectEcho() {
  echoInstance?.disconnect();
  echoInstance = null;
}
