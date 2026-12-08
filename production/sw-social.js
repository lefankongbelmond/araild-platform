/* MX Connect — service worker du réseau social.
   Ne met en cache QUE des fichiers publics et statiques (logo, styles, scripts, polices)
   et une page hors ligne. Aucune page personnelle, aucune réponse d'API n'est stockée.
   Lot N1 (2027.01.03) : reçoit les notifications « push » (message chiffré de bout en bout par le
   serveur), les affiche, ouvre la bonne page au clic et met à jour la pastille de l'icône. */
const VERSION = 'mx-social-2027.01.10';   // à changer à chaque livraison : purge les anciens caches
const STATIC = ['/hors-ligne.html', '/css/mx-social.css', '/js/mx-social.js', '/js/mx-social-plus.js', '/brand/mx-logo-full.webp', '/brand/mx-mark-128.webp',
                '/brand/favicon.png', '/brand/icon-192.png', '/fonts/inter-latin.woff2'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Pages : toujours le réseau ; page hors ligne seulement en cas d'échec de connexion.
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/hors-ligne.html')));
    return;
  }
  // Fichiers statiques publics : cache d'abord. La clé garde le ?v= : une nouvelle version
  // du CSS/JS (asset_version) est donc téléchargée au lieu de resservir l'ancienne.
  if (/^\/(css|js|brand|fonts)\//.test(url.pathname)) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
      if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
      return res;
    })));
  }
});

// --- Notifications « push » (lot N1) -------------------------------------------------------------
function mxBadge(count) {
  try {
    if (self.navigator && 'setAppBadge' in self.navigator) {
      return (count > 0 ? self.navigator.setAppBadge(count) : self.navigator.clearAppBadge()).catch(() => {});
    }
  } catch (x) {}
  return Promise.resolve();
}

self.addEventListener('push', (e) => {
  let d = {};
  try { d = e.data ? e.data.json() : {}; } catch (x) { d = {}; }
  const count = Math.max(0, parseInt(d.count, 10) || 0);
  const title = (d.title && String(d.title)) || 'MX-CONNECT';
  let url = '/notifications';
  try { const u = new URL(d.url || '/notifications', self.location.origin); if (u.origin === self.location.origin) url = u.pathname + u.search + u.hash; } catch (x) {}
  const options = {
    body: d.body ? String(d.body) : '',
    icon: '/brand/icon-192.png',
    badge: '/brand/notification-badge.png',
    tag: d.tag || 'mx-notif',
    renotify: true,
    lang: d.lang || undefined,
    dir: d.dir === 'rtl' ? 'rtl' : 'auto',
    data: { url: url },
  };
  e.waitUntil(Promise.all([self.registration.showNotification(title, options), mxBadge(count)]));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const url = new URL((e.notification.data && e.notification.data.url) || '/notifications', self.location.origin).href;
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
    for (const c of list) {
      if (new URL(c.url).origin === self.location.origin && 'focus' in c) {
        return c.focus().then((w) => (w && 'navigate' in w ? w.navigate(url) : null)).catch(() => self.clients.openWindow(url));
      }
    }
    return self.clients.openWindow(url);
  }));
});
