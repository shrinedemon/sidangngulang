// sw.js - Global Service Worker App Shell (Pure SQL Architecture, No Offline Transaction Queue)
const CACHE_NAME = 'smandamart-appshell-v1';
const APP_SHELL_ASSETS = [
    './assets/css/style.css',
    './assets/js/main.js',
    './assets/sound/scan.mp3',
    './assets/icons/icon-192x192.png',
    './assets/icons/icon-512x512.png',
    './modules/penjualan/kasir.css',
    './modules/penjualan/kasir.js'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) =>
            Promise.allSettled(APP_SHELL_ASSETS.map((asset) => cache.add(asset)))
        )
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                    return Promise.resolve();
                })
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (!req.url.startsWith('http://') && !req.url.startsWith('https://')) return;

    // 1. Non-GET requests (POST checkout, login, CRUD) wajib langsung ke peladen SQL
    if (req.method !== 'GET') return;

    const url = new URL(req.url);

    // Lewatkan domain eksternal (seperti Cloudflare Turnstile & CDN) langsung ke jaringan tanpa di-cache SW
    if (url.origin !== self.location.origin) return;

    // 2. Endpoint PHP dan navigasi halaman dinamis selalu Network-Only demi integritas stok & pembukuan Pure SQL
    if (
        url.pathname.endsWith('.php') ||
        url.pathname.endsWith('/') ||
        req.mode === 'navigate' ||
        req.headers.get('accept')?.includes('text/html')
    ) {
        event.respondWith(
            fetch(req).catch(() =>
                new Response(
                    '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
                    '<title>Koneksi Terputus - SMANDAMART</title>' +
                    '<style>body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8f9fa;color:#212529;padding:16px;}' +
                    '.box{max-width:440px;background:#fff;border:1px solid #dee2e6;border-radius:10px;padding:24px;text-align:center;box-shadow:0 4px 14px rgba(0,0,0,.06);}' +
                    'button{background:#0d6efd;color:#fff;border:0;border-radius:6px;padding:10px 18px;font-size:14px;cursor:pointer;margin-top:12px;}</style></head>' +
                    '<body><div class="box"><h3>Koneksi Peladen Terputus</h3>' +
                    '<p>Aplikasi SMANDAMART berjalan pada arsitektur <strong>Pure SQL</strong> demi menjamin keutuhan stok dan transaksi keuangan. Silakan sambungkan kembali jaringan Anda lalu muat ulang.</p>' +
                    '<button onclick="location.reload()">Coba Muat Ulang</button></div></body></html>',
                    { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                )
            )
        );
        return;
    }

    // 3. Aset statis App Shell (CSS, JS, Ikon, Audio, Font): Stale-While-Revalidate
    event.respondWith(
        caches.match(req).then((cached) => {
            const networkFetch = fetch(req).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200 && (networkResponse.type === 'basic' || networkResponse.type === 'cors')) {
                    const clone = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, clone)).catch(() => {});
                }
                return networkResponse;
            }).catch(() => cached);

            return cached || networkFetch;
        })
    );
});
