// Adreça antiga de PEN: es desactiva sola i esborra només la seva memòria cau antiga.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(
  caches.keys().then(ks => Promise.all(ks.filter(k => /^pla-v[1-4]$/.test(k)).map(k => caches.delete(k)))).then(() => self.registration.unregister())));
