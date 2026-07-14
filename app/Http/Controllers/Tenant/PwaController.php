<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Serves the per-tenant Progressive Web App shell: a branded manifest, a
 * generated app icon, a service worker (offline fallback), and the offline page.
 * All routes are public — a donor should be able to install the hosted site.
 */
class PwaController extends Controller
{
    /**
     * The web app manifest, branded from the tenant's colours + name.
     */
    public function manifest(): Response
    {
        $branding = tenant()->branding();
        $name = (string) tenant()->name;

        $manifest = [
            'name' => $name,
            'short_name' => Str::limit($name, 12, ''),
            'description' => is_string($branding['tagline'] ?? null) && $branding['tagline'] !== ''
                ? $branding['tagline']
                : "Support {$name}",
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => $branding['dark_mode'] ? '#0a0a0a' : '#ffffff',
            'theme_color' => $branding['primary_color'],
            'icons' => [
                [
                    'src' => '/pwa-icon.svg',
                    'sizes' => 'any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/pwa-icon.svg',
                    'sizes' => '512x512',
                    'type' => 'image/svg+xml',
                    'purpose' => 'maskable',
                ],
            ],
        ];

        return response(
            (string) json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        )->header('Content-Type', 'application/manifest+json');
    }

    /**
     * A branded app icon: a rounded tile with the tenant's initial. Generated as
     * SVG so no per-tenant raster assets are needed.
     */
    public function icon(): Response
    {
        $branding = tenant()->branding();
        $color = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $branding['primary_color'])
            ? $branding['primary_color']
            : '#10b981';
        $letter = strtoupper(mb_substr(trim((string) tenant()->name), 0, 1)) ?: 'B';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">'
            .'<rect width="512" height="512" rx="112" fill="'.e($color).'"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" '
            .'font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif" '
            .'font-size="280" font-weight="700" fill="#ffffff">'.e($letter).'</text>'
            .'</svg>';

        return response($svg)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /**
     * The service worker: caches the offline page and serves it when a
     * navigation fails (offline). Kept intentionally small and dependency-free.
     */
    public function serviceWorker(): Response
    {
        $js = <<<'JS'
        const CACHE = 'app-shell-v1';
        const OFFLINE_URL = '/offline';

        self.addEventListener('install', (event) => {
            event.waitUntil(
                caches.open(CACHE)
                    .then((cache) => cache.add(OFFLINE_URL))
                    .then(() => self.skipWaiting())
            );
        });

        self.addEventListener('activate', (event) => {
            event.waitUntil(
                caches.keys()
                    .then((keys) => Promise.all(
                        keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))
                    ))
                    .then(() => self.clients.claim())
            );
        });

        self.addEventListener('fetch', (event) => {
            const request = event.request;
            if (request.method !== 'GET') {
                return;
            }
            if (request.mode === 'navigate') {
                event.respondWith(
                    fetch(request).catch(() => caches.match(OFFLINE_URL))
                );
            }
        });

        self.addEventListener('push', (event) => {
            let payload = {};
            try { payload = event.data ? event.data.json() : {}; } catch (e) { payload = {}; }
            const title = payload.title || 'Update';
            event.waitUntil(
                self.registration.showNotification(title, {
                    body: payload.body || '',
                    icon: '/pwa-icon.svg',
                    badge: '/pwa-icon.svg',
                    data: { url: payload.url || '/' }
                })
            );
        });

        self.addEventListener('notificationclick', (event) => {
            event.notification.close();
            const url = (event.notification.data && event.notification.data.url) || '/';
            event.waitUntil(
                self.clients.matchAll({ type: 'window' }).then((clients) => {
                    for (const client of clients) {
                        if ('focus' in client) { client.navigate(url); return client.focus(); }
                    }
                    return self.clients.openWindow(url);
                })
            );
        });
        JS;

        return response($js)
            ->header('Content-Type', 'application/javascript')
            ->header('Service-Worker-Allowed', '/');
    }

    /**
     * The offline fallback page — fully self-contained (inline styles) since it
     * renders with no network.
     */
    public function offline(): Response
    {
        return response()->view('pwa.offline', [
            'name' => (string) tenant()->name,
            'color' => tenant()->branding()['primary_color'],
        ]);
    }
}
