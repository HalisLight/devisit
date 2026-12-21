/* DeVisIT Studio service worker: offline shell, and notifications (the push carries no content;
   the current notice is fetched from the server). */
const CACHE = 'mx-studio-v1';
const SHELL = ['/studio', '/assets/studio/studio.css', '/assets/studio/studio.js', '/assets/studio/icon-192.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== location.origin || url.pathname.startsWith('/studio/api/')) return;
  if (url.pathname === '/studio' || url.pathname.startsWith('/assets/studio/')) {
    // Network first, so updates arrive at once; the cache only helps when offline.
    e.respondWith(fetch(e.request).then((r) => {
      if (r.ok) { const copy = r.clone(); caches.open(CACHE).then((c) => c.put(url.pathname === '/studio' ? '/studio' : e.request, copy)); }
      return r;
    }).catch(() => caches.match(url.pathname === '/studio' ? '/studio' : e.request, { ignoreSearch: true })));
  }
});
self.addEventListener('push', (e) => {
  e.waitUntil(fetch('/studio/api/notice', { credentials: 'include' })
    .then((r) => (r.ok ? r.json() : null)).catch(() => null)
    .then((n) => self.registration.showNotification((n && n.title) || 'DeVisIT Studio', {
      body: (n && n.body) || 'Something new is waiting for you.',
      icon: '/assets/studio/icon-192.png', badge: '/assets/studio/icon-192.png',
      data: { url: (n && n.url) || '/studio' }, tag: 'mx-studio',
    })));
});
self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const url = new URL(e.notification.data && e.notification.data.url || '/studio', location.origin).href;
  e.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
    for (const c of list) { if (c.url.includes('/studio')) { c.navigate(url).catch(() => {}); return c.focus(); } }
    return clients.openWindow(url);
  }));
});
