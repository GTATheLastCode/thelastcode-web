/* GTA The Last Code · funcionamiento sin conexión (13-12-2026). Sin rastreo: solo guarda copias de las páginas en este móvil. */
var V = '20261225234203', BASE = 'tlc-base-' + V, PAG = 'tlc-paginas', REC = 'tlc-recursos-' + V, TES = 'tlc-teselas';
var PRE = ['/app.html', '/offline.html', '/guias/index.html', '/guias/misiones-gta-6.html', '/guia/index.html', '/trucos/index.html',
  '/noticias/index.html', '/index.html', '/logo.png', '/app-icono-192.png', '/burbank.woff'];
self.addEventListener('install', function (ev) {
  ev.waitUntil(caches.open(BASE).then(function (c) { return Promise.all(PRE.map(function (u) { return c.add(new Request(u, { cache: 'reload' })).catch(function () {}); })); })
    .then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (ev) {
  ev.waitUntil(caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return (k.indexOf('tlc-base-') === 0 && k !== BASE) || (k.indexOf('tlc-recursos') === 0 && k !== REC); })
    .map(function (k) { return caches.delete(k); })); }).then(function () { return self.clients.claim(); }));
});
function recorta(nombre, max) { caches.open(nombre).then(function (c) { c.keys().then(function (ks) { if (ks.length > max) ks.slice(0, ks.length - max).forEach(function (k) { c.delete(k); }); }); }); }
self.addEventListener('fetch', function (ev) {
  var r = ev.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin || u.pathname.indexOf('/api/') === 0 || u.pathname.indexOf('/admin/') === 0 || u.pathname.indexOf('/subidas/') === 0) return;
  if (r.mode === 'navigate') {   // páginas: primero la red (lo último), si no hay conexión la copia guardada
    ev.respondWith(fetch(r).then(function (res) { var cp = res.clone(); if (res.ok) caches.open(PAG).then(function (c) { c.put(r, cp); recorta(PAG, 150); }); return res; })
      .catch(function () { return caches.match(r, { ignoreSearch: true }).then(function (m) { return m || caches.match('/offline.html'); }); }));
    return;
  }
  var tesela = u.pathname.indexOf('/mapa/p') === 0;
  if (tesela || /\.(png|jpe?g|webp|svg|woff2?|otf)$/.test(u.pathname)) {   // imágenes, letra y teselas del mapa: la copia guardada y, si no, la red
    var caja = tesela ? TES : REC;
    ev.respondWith(caches.match(r).then(function (m) { return m || fetch(r).then(function (res) { var cp = res.clone();
      if (res.ok) caches.open(caja).then(function (c) { c.put(r, cp); recorta(caja, tesela ? 2500 : 600); }); return res; }); }));
    return;
  }
  ev.respondWith(fetch(r).then(function (res) { var cp = res.clone(); if (res.ok) caches.open(REC).then(function (c) { c.put(r, cp); }); return res; })   // datos (json…): la red y, si falla, la copia
    .catch(function () { return caches.match(r, { ignoreSearch: true }); }));
});
