// Adreça antiga de Torna (arrel): es desactiva sola i esborra només les seves memòries cau antigues.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(
  caches.keys().then(ks => Promise.all(ks.filter(k => k === 'tornar-v1' || k === 'torna-v2').map(k => caches.delete(k)))).then(() => self.registration.unregister())));
