/* MX-CONNECT PRO — service worker de l'espace prestataire installable (2026-12-15).
   Enregistré avec la portée « /espace-prestataire » SEULEMENT : il ne remplace jamais celui du
   réseau social (portée « / »), et seules les pages de l'espace prestataire passent par lui.
   Ne met en cache QUE des fichiers publics et statiques (logo, icônes) et la page hors ligne.
   AUCUNE page de l'espace (tableau de bord, factures, droits vérifiés…) n'est stockée sur l'appareil. */
const VERSION = 'mx-pro-2027.01.12';   // à changer à chaque livraison : purge les anciens caches
const OFFLINE = '/hors-ligne-pro.html';
const STATIC = [OFFLINE, '/brand/mx-mark-128.webp', '/brand/pro/icon-192.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSION).then((c) => c.addAll(STATIC)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('mx-pro-') && k !== VERSION).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Pages : toujours le réseau (données à jour, droits vérifiés à chaque requête) ;
  // page hors ligne seulement si la connexion échoue.
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
    return;
  }
  // Fichiers statiques publics : cache d'abord.
  if (url.pathname.startsWith('/brand/')) {
    e.respondWith(caches.match(req).then((hit) => hit || fetch(req).then((res) => {
      if (res.ok) { const copy = res.clone(); caches.open(VERSION).then((c) => c.put(req, copy)); }
      return res;
    })));
  }
});
