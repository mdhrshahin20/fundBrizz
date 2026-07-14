import { Bell, BellRing, Check, Loader2 } from 'lucide-react';
import { useState } from 'react';
import { subscribe as subscribeRoute } from '@/routes/public/push';

type State = 'idle' | 'working' | 'subscribed' | 'error' | 'denied';

/** Read Laravel's XSRF-TOKEN cookie for the CSRF header. */
function xsrfToken(): string {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

/** Convert a base64url VAPID key to the Uint8Array the Push API expects. */
function urlBase64ToUint8Array(base64: string): Uint8Array {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const normalized = (base64 + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = window.atob(normalized);
    const output = new Uint8Array(raw.length);

    for (let i = 0; i < raw.length; i++) {
        output[i] = raw.charCodeAt(i);
    }

    return output;
}

/**
 * A "get updates" button that subscribes the browser to this workspace's web
 * push. Renders nothing when push isn't configured or the browser can't do it.
 */
export function PushSubscribe({ publicKey }: { publicKey: string | null }) {
    const [state, setState] = useState<State>('idle');

    const supported =
        typeof window !== 'undefined' &&
        'serviceWorker' in navigator &&
        'PushManager' in window &&
        'Notification' in window;

    if (!publicKey || !supported) {
        return null;
    }

    const enable = async () => {
        setState('working');

        try {
            const permission = await Notification.requestPermission();

            if (permission !== 'granted') {
                setState('denied');

                return;
            }

            const registration = await navigator.serviceWorker.ready;
            const subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(publicKey),
            });

            const res = await fetch(subscribeRoute().url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify(subscription.toJSON()),
            });

            setState(res.ok ? 'subscribed' : 'error');
        } catch {
            setState('error');
        }
    };

    if (state === 'subscribed') {
        return (
            <span className="inline-flex items-center gap-1.5 text-sm text-muted-foreground">
                <Check className="size-4 text-emerald-500" />
                You'll get updates
            </span>
        );
    }

    return (
        <button
            type="button"
            onClick={enable}
            disabled={state === 'working'}
            className="inline-flex items-center gap-2 rounded-full border border-input px-4 py-2 text-sm font-medium hover:bg-muted disabled:opacity-60"
        >
            {state === 'working' ? (
                <Loader2 className="size-4 animate-spin" />
            ) : state === 'denied' || state === 'error' ? (
                <BellRing className="size-4" />
            ) : (
                <Bell className="size-4" />
            )}
            {state === 'denied'
                ? 'Notifications blocked'
                : state === 'error'
                  ? 'Try again'
                  : 'Get campaign updates'}
        </button>
    );
}
