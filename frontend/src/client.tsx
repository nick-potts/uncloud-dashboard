// src/client.tsx
import { StartClient } from '@tanstack/react-start/client'
import { StrictMode } from 'react'
import { hydrateRoot } from 'react-dom/client'
import PusherClass from "pusher-js";
import type { default as PusherType } from "pusher-js";
import EchoClass from 'laravel-echo';
import { env } from './env';

declare global {
    var Pusher: typeof PusherType | undefined;
    var Echo: InstanceType<typeof EchoClass> | undefined;
}

globalThis.Pusher = PusherClass;
globalThis.Echo = new EchoClass({
    broadcaster: 'reverb',
    key: env.VITE_REVERB_APP_KEY,
    wsHost: env.VITE_REVERB_HOST,
    wsPort: env.VITE_REVERB_PORT,
    wssPort: env.VITE_REVERB_PORT,
    forceTLS: env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${env.VITE_SERVER_URL}/broadcasting/auth`,
    auth: {
    headers: {
        Authorization: "Bearer " + 'asdf',
    },
    }
});

hydrateRoot(
    document,
    <StrictMode>
            <StartClient />
    </StrictMode>,
)