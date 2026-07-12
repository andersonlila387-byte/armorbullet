/**
 * Minimal service worker for the support app — presence + a manifest are what
 * make it installable. Deliberately does NOT precache anything cross-origin
 * (the app may be served from its own subdomain, separate from the main
 * site's asset origin) and never caches chat/data responses — those must
 * always be fresh. This is a network-passthrough worker for now.
 */
const AB_SW_CACHE = 'ab-support-shell-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((k) => k !== AB_SW_CACHE).map((k) => caches.delete(k))
        )).then(() => self.clients.claim())
    );
});
