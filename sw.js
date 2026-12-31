// Foody — service worker : installation de l'app et lecture hors connexion des pages déjà ouvertes.
const V = 'foody-v14';
const STATIC = V + '-static', PAGES = V + '-pages', PHOTOS = V + '-photos';
const SHELL = ['/offline.html', '/assets/app.css?v=13', '/assets/app.js?v=13', '/assets/icons/icon-192.png'];

self.addEventListener('install', e => { e.waitUntil(caches.open(STATIC).then(c => c.addAll(SHELL)).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => !k.startsWith(V)).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('message', e => { if (e.data === 'logout') caches.delete(PAGES); });

const put = (name, req, res) => { if (res && res.ok && res.type === 'basic') caches.open(name).then(c => c.put(req, res)); };

self.addEventListener('fetch', e => {
  const req = e.request, url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== location.origin) return;
  if (url.pathname === '/export' || url.pathname.startsWith('/inscription') || url.pathname === '/connexion') return;

  // Photos : cache d'abord (elles ne changent jamais de nom).
  if (url.pathname.startsWith('/uploads/')) {
    e.respondWith(caches.match(req).then(hit => hit || fetch(req).then(res => { put(PHOTOS, req, res.clone()); return res; })));
    return;
  }
  // Fichiers de l'app : cache d'abord, mise à jour en arrière-plan.
  if (url.pathname.startsWith('/assets/')) {
    e.respondWith(caches.match(req).then(hit => { const net = fetch(req).then(res => { put(STATIC, req, res.clone()); return res; }).catch(() => hit); return hit || net; }));
    return;
  }
  // Pages : réseau d'abord, sinon la dernière version vue, sinon la page hors connexion.
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).then(res => { if (!res.redirected) put(PAGES, req, res.clone()); return res; })
      .catch(() => caches.match(req).then(hit => hit || caches.match('/offline.html'))));
  }
});
