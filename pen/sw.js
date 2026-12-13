const CACHE='pla-v10';
const FILES=['./','index.html','manifest.webmanifest','icon.svg','fonts/Inter-latin.woff2','fonts/Inter-latin-ext.woff2','fonts/SpaceGrotesk-latin.woff2','fonts/SpaceGrotesk-latin-ext.woff2'];
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(FILES)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(ks=>Promise.all(ks.filter(k=>/^pla-/.test(k)&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
// Xarxa primer (per rebre actualitzacions); memòria cau si no hi ha connexió. Només fitxers de l'app: les dades no passen per aquí.
self.addEventListener('fetch',e=>{ if(e.request.method!=='GET'||new URL(e.request.url).origin!==location.origin) return;
  e.respondWith(fetch(e.request).then(r=>{ const c=r.clone(); caches.open(CACHE).then(x=>x.put(e.request,c)); return r; }).catch(()=>caches.match(e.request))); });
