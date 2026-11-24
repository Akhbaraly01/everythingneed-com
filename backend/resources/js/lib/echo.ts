import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

/**
 * Laravel Echo v2 initialization for realtime broadcasting via Reverb.
 *
 * The connection is created lazily — only when a component subscribes to a
 * channel. If the Reverb env keys are absent, getEcho() returns null and
 * components silently degrade to HTTP polling.
 *
 * The broadcasting auth endpoint is /api/broadcasting/auth (see
 * bootstrap/app.php: withBroadcasting with the api prefix + auth:sanctum).
 */

type ReverbEcho = Echo<'reverb'>;

let echoInstance: ReverbEcho | null = null;

export function getEcho(): ReverbEcho | null {
    if (echoInstance) {
        return echoInstance;
    }

    const appKey = import.meta.env.VITE_REVERB_APP_KEY;
    const appHost = import.meta.env.VITE_REVERB_HOST || window.location.hostname;
    const appPort = Number(import.meta.env.VITE_REVERB_PORT || 8080);
    const useTls = (import.meta.env.VITE_REVERB_SCHEME || 'http') === 'https';

    if (!appKey) {
        return null;
    }

    echoInstance = new Echo<'reverb'>({
        broadcaster: 'reverb',
        key: appKey,
        Pusher,
        wsHost: appHost,
        wsPort: appPort,
        wssPort: appPort,
        forceTLS: useTls,
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/api/broadcasting/auth',
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? null,
    });

    return echoInstance;
}

/**
 * Subscribe to a private ticket channel for realtime message push.
 * Returns a cleanup function that stops listening.
 */
export function subscribeToTicket(
    ticketId: string,
    onMessage: (data: {
        ticket_id: string;
        message_id: string;
        body: string;
        sender_label: string;
        is_internal: boolean;
        sent_at: string;
    }) => void,
): () => void {
    const echo = getEcho();
    if (!echo) return () => {};

    const channel = echo.private(`ticket.${ticketId}`);
    channel.listen('.message.sent', (data: Parameters<typeof onMessage>[0]) => {
        onMessage(data);
    });

    return () => {
        channel.stopListening('.message.sent');
    };
}

/**
 * Subscribe to a private chat channel for realtime message push.
 */
export function subscribeToChat(
    conversationId: string,
    onMessage: (data: {
        id: string;
        conversation_id: string;
        sender_id: string;
        message_type: string;
        created_at: string;
    }) => void,
): () => void {
    const echo = getEcho();
    if (!echo) return () => {};

    const channel = echo.private(`chat.${conversationId}`);
    channel.listen('.message.sent', (data: Parameters<typeof onMessage>[0]) => {
        onMessage(data);
    });

    return () => {
        channel.stopListening('.message.sent');
    };
}
