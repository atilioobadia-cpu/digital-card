/* AATL service worker: offline support for visited cards and static assets. */

const VERSION = 'aatl-v4';
const STATIC_CACHE = `${VERSION}-static`;
const PAGE_CACHE = `${VERSION}-pages`;
const MAX_PAGES = 40;

const scopeUrl = new URL(self.registration.scope);
const BASE = scopeUrl.pathname.endsWith('/') ? scopeUrl.pathname : `${scopeUrl.pathname}/`;

const CORE_ASSETS = [
    `${BASE}assets/css/app.css`,
    `${BASE}assets/js/ui.js`,
    `${BASE}assets/js/card.js`,
    `${BASE}assets/js/home.js`,
    `${BASE}assets/js/card-page.js`,
    `${BASE}assets/js/pwa.js`,
    `${BASE}assets/vendor/qrcode-generator.js`,
    `${BASE}assets/fonts/inter-latin.woff2`,
    `${BASE}assets/logo.png`,
    `${BASE}assets/logo-badge.png`,
    `${BASE}assets/icons/favicon.svg`,
    `${BASE}assets/icons/icon-192.png`,
    `${BASE}assets/icons/icon-512.png`,
    `${BASE}manifest.webmanifest`,
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            const cache = await caches.open(STATIC_CACHE);
            await Promise.allSettled(CORE_ASSETS.map((url) => cache.add(url)));

            const pages = await caches.open(PAGE_CACHE);
            await Promise.allSettled([BASE].map((url) => pages.add(url)));

            await self.skipWaiting();
        })()
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const keys = await caches.keys();
            await Promise.all(
                keys
                    .filter((key) => key.startsWith('aatl-') && key !== STATIC_CACHE && key !== PAGE_CACHE)
                    .map((key) => caches.delete(key))
            );
            await self.clients.claim();
        })()
    );
});

async function trimPages(cache) {
    const keys = await cache.keys();
    if (keys.length <= MAX_PAGES) {
        return;
    }
    await Promise.all(keys.slice(0, keys.length - MAX_PAGES).map((key) => cache.delete(key)));
}

async function networkFirstPage(request) {
    try {
        const response = await fetch(request);
        if (response && response.ok) {
            const cache = await caches.open(PAGE_CACHE);
            await cache.put(request, response.clone());
            void trimPages(cache);
        }
        return response;
    } catch {
        const cache = await caches.open(PAGE_CACHE);
        const cached = await cache.match(request);
        if (cached) {
            return cached;
        }
        return offlineResponse();
    }
}

async function networkFirstStatic(request) {
    const cache = await caches.open(STATIC_CACHE);
    try {
        const response = await fetch(request);
        if (response && response.ok) {
            await cache.put(request, response.clone());
        }
        return response;
    } catch {
        const cached = await cache.match(request);
        if (cached) {
            return cached;
        }
        return Response.error();
    }
}

function offlineResponse() {
    const html = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Offline | AATL</title>
<style>
  :root { color-scheme: light; }
  body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #F4F7F5; color: #1B2A24; font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; }
  main { width: 100%; max-width: 400px; padding: 24px; background: #FFFFFF; border-radius: 16px; box-shadow: 0 8px 30px rgba(15, 61, 46, 0.10); }
  .mark { width: 44px; height: 44px; border-radius: 12px; background: #0F3D2E; display: grid; place-items: center; color: #FFFFFF; font-weight: 600; }
  h1 { margin: 16px 0 4px; color: #0F3D2E; font-size: 22px; }
  p { margin: 0 0 20px; color: #6B7C74; font-size: 15px; line-height: 1.5; }
  a { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 18px; border-radius: 12px; background: #0F3D2E; color: #FFFFFF; font-size: 16px; font-weight: 500; text-decoration: none; }
</style>
</head>
<body>
<main>
  <div class="mark" aria-hidden="true">A</div>
  <h1>You are offline</h1>
  <p>This card has not been saved on this device yet. Reconnect to the internet to view it.</p>
  <a href="${BASE}">Try again</a>
</main>
</body>
</html>`;

    return new Response(html, {
        status: 503,
        statusText: 'Offline',
        headers: {
            'Content-Type': 'text/html; charset=utf-8',
            'Cache-Control': 'no-store',
            'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; form-action 'none'",
        },
    });
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    const path = url.pathname;
    if (!path.startsWith(BASE)) {
        return;
    }

    // Never cache admin responses, APIs, or the worker itself.
    if (
        path.startsWith(`${BASE}api/`) ||
        path === `${BASE}sw.js` ||
        path === `${BASE}secure` ||
        path.startsWith(`${BASE}secure/`)
    ) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(networkFirstPage(request));
        return;
    }

    event.respondWith(networkFirstStatic(request));
});
