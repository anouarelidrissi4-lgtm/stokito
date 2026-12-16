/* Stokito service worker.
   2026-11-26: shows an offline page when a page cannot load.
   2026-12-16: keeps the « caisse hors ligne » page and its script, so the till works without internet
   (/caisse/hors-ligne, network first; v2 script: clients, credit, length/m²; v3: stock + day summary, last good copy when offline). Nothing else is cached:
   Livewire requests, assets and data always go to the network. */
const CACHE = 'stokito-offline-v2';
const OFFLINE = '/offline.html';
const POS = '/caisse/hors-ligne';
const POS_JS = '/js/caisse-hors-ligne.js';

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(CACHE).then((c) => c.addAll([OFFLINE, '/images/brand/icon-192.png', POS_JS + '?v=3'])));
    self.skipWaiting();
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))));
    self.clients.claim();
});

/** Network first; a good answer replaces the kept copy, no network (or no answer within 6 s) gives the kept copy. */
function networkFirst(req, key) {
    const net = fetch(req);
    const slow = new Promise((resolve, reject) => setTimeout(() => caches.match(key).then((hit) => (hit ? resolve(hit) : net.then(resolve, reject))), 6000));
    return Promise.race([net.then((res) => {
        if (res.ok && !res.redirected && res.type === 'basic') {
            const copy = res.clone();
            caches.open(CACHE).then((c) => c.put(key, copy));
        }
        return res;
    }), slow]).catch(() => caches.match(key).then((hit) => hit || (req.mode === 'navigate' ? caches.match(OFFLINE) : Response.error())));
}

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    if (url.pathname === POS) {
        e.respondWith(networkFirst(req, POS));
        return;
    }
    if (url.pathname === POS_JS) {
        e.respondWith(networkFirst(req, POS_JS + url.search));
        return;
    }
    if (req.mode !== 'navigate') return;
    // the normal till without internet opens the offline till (if this device already has it)
    if (url.pathname === '/caisse' || url.pathname.startsWith('/caisse/')) {
        e.respondWith(fetch(req).catch(() => caches.match(POS).then((hit) => hit || caches.match(OFFLINE))));
        return;
    }
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
});
