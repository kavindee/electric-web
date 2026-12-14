// Electro POS service worker.
//
// Deliberately minimal: it makes the app installable and shows a friendly page when
// the device is offline. It does NOT cache pages, API calls or Livewire requests, so
// stock, prices and balances are never shown from an old copy and one user's data is
// never kept on a shared device.
//
// Change CACHE_VERSION whenever offline.html or the icons change.

const CACHE_VERSION = 'electro-pos-v2';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/icons/icon-192.png?v=2'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION).then((cache) => cache.addAll(PRECACHE))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_VERSION).map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Only page loads (navigations) are handled, and only to show the offline page
    // when the network fails. Everything else goes straight to the network.
    if (request.method !== 'GET' || request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(request).catch(() => caches.match(OFFLINE_URL))
    );
});
