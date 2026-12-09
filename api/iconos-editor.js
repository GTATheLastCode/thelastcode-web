/* iconos-editor.js · página https://thelastcode.mesatec.es/iconos-mapa/indice.html (08-12-2026).
   En la web solo enseña los iconos. Desde el panel de clips (botón «🗺️ Iconos del mapa», window.ICONOS_CFG.panel)
   deja cambiar cada uno con «Examinar»: el panel lo manda a /api/iconos.php con la clave guardada en el ordenador.
   Lo copia web.py a web/api/iconos-editor.js y lo sirve panel.py en /iconos-mapa/. */
(function () {
  'use strict';
  var CFG = window.ICONOS_CFG || {}, PANEL = !!CFG.panel;
  var API = CFG.api || '/api/iconos.php', BASE = CFG.base || '/iconos-mapa/';
  var css = 'body{font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#1B1446;color:#fff;margin:0;padding:20px}' +
    'h1{font-size:24px;margin:0 0 6px}h2{font-size:17px;color:#FFD45C;margin:28px 0 10px}p{color:#cfc8ff;margin:6px 0;max-width:820px;line-height:1.45}' +
    '.barra{position:sticky;top:0;z-index:5;background:rgba(27,20,70,.94);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);margin:0 -20px 10px;padding:12px 20px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;border-bottom:1px solid rgba(255,255,255,.08)}' +
    '.barra input{font:inherit;font-size:15px;padding:9px 14px;border-radius:12px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);color:#fff;outline:none}' +
    '.barra input:focus{border-color:#FFD45C}#buscar{flex:1;min-width:180px}' +
    '.btn{font:inherit;font-size:14px;font-weight:600;padding:9px 16px;border-radius:12px;border:0;cursor:pointer;background:#FFD45C;color:#1B1446}' +
    '.btn.gris{background:rgba(255,255,255,.12);color:#fff}.btn:disabled{opacity:.5;cursor:default}' +
    '#estado{font-size:14px;color:#9be59b}#estado.mal{color:#ff8a8a}' +
    'main{display:flex;flex-wrap:wrap;gap:12px}' +
    'figure{margin:0;width:124px;text-align:center;background:rgba(255,255,255,.04);border-radius:16px;padding:10px 6px}' +
    'figure .fondo{width:56px;height:56px;margin:0 auto 6px;border-radius:14px;display:flex;align-items:center;justify-content:center;background:#FFD45C}' +
    'figure.oscuro .fondo{background:#2A2450}figure.ancha{width:212px}figure.ancha .fondo{width:180px;height:80px}figure.ancha img{width:160px;height:70px}' +
    'figure img{width:36px;height:36px;object-fit:contain}figcaption{font-size:13px;word-break:break-word}figcaption small{display:block;font-size:10px;opacity:.6;word-break:break-all;margin-top:2px}' +
    'figure .acc{display:flex;gap:4px;justify-content:center;margin-top:8px}' +
    'figure label,figure button{font:inherit;font-size:12px;font-weight:600;padding:6px 10px;border-radius:10px;cursor:pointer;border:0}' +
    'figure label{background:#FFD45C;color:#1B1446}figure button{background:rgba(255,255,255,.12);color:#fff}' +
    'figure input[type=file]{display:none}figure.ok{outline:2px solid #34C759}figure.trabajando{opacity:.5;pointer-events:none}' +
    'h3{font-size:14px;color:#fff;opacity:.85;margin:16px 0 8px}h3 small{opacity:.6;font-weight:400}section>main+h3{margin-top:18px}' +
    'figcaption em{display:block;font-size:10px;font-style:normal;color:#FFD45C;opacity:.8;margin-top:2px}' +
    'figure.grupo{background:rgba(255,212,92,.12)}figure.sin .fondo{opacity:.55;outline:1px dashed rgba(255,255,255,.4)}' +
    '.oculto{display:none!important}';
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  var app = document.getElementById('app');

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function estado(t, mal) { var e = document.getElementById('estado'); if (!e) return; e.textContent = t; e.className = mal ? 'mal' : ''; }
  function pedir(datos) {   // solo en el panel: él pone la clave
    var u = API + '/' + datos.accion + '?ruta=' + encodeURIComponent(datos.ruta) + (datos.archivo ? '&nombre=' + encodeURIComponent(datos.archivo.name) : '');
    return fetch(u, { method: 'POST', body: datos.archivo || '' }).then(function (r) {
      return r.json().catch(function () { return { error: 'Respuesta rara del servidor (' + r.status + ')' }; });
    }, function () { return { error: 'Sin conexión con el servidor' }; });
  }

  // ficha de un icono: ruta sin extensión (la que se sube), archivo que hay ahora (o null: usa el general «gen»)
  function ficha(o) {
    var acepta = o.ruta.indexOf('regiones/') === 0 ? '.png,.webp,image/png,image/webp' : '.svg,.png,.webp,image/svg+xml,image/png,image/webp';
    var src = o.archivo ? BASE + o.archivo + '?v=' + o.mt : o.padre ? BASE + o.padre[0] + '?v=' + o.padre[1] : BASE + o.gen + '.svg';
    var bajo = o.archivo ? o.archivo : o.padre ? 'sin icono propio: usa el de «' + o.padreN + '»' : 'sin icono propio: usa el general (' + o.gen + ')';
    return '<figure class="' + (o.clase || '') + (o.archivo ? '' : ' sin') + '" data-ruta="' + esc(o.ruta) + '" data-buscar="' + esc((o.nombre + ' ' + o.ruta).toLowerCase()) + '">' +
      '<div class="fondo"><img src="' + esc(src) + '" alt="" loading="lazy"></div>' +
      '<figcaption>' + esc(o.nombre) + '<small>' + esc(bajo) + '</small>' + (o.nota ? '<em>' + esc(o.nota) + '</em>' : '') + '</figcaption>' +
      (PANEL ? '<div class="acc"><label>Examinar<input type="file" accept="' + acepta + '"></label>' +
      '<button type="button" class="deshacer" title="Volver a poner el icono anterior">↶</button></div>' : '') + '</figure>';
  }
  function seccion(titulo, figs, extra) {
    return figs.length ? '<section><h2>' + esc(titulo) + ' <small style="color:#cfc8ff;font-weight:400">(' + figs.length + ')</small></h2>' + (extra || '') + '<main>' + figs.join('') + '</main></section>' : '';
  }

  function pintar(lista, menu) {
    var hay = {}, usados = {};   // ruta sin extensión → [archivo, fecha]; el mapa prueba .svg, luego .png y .webp
    lista.forEach(function (x) { var b = x[0].replace(/\.(svg|png|webp)$/, ''); if (!hay[b]) hay[b] = x; });
    function f(ruta, nombre, clase, gen, nota, padre, padreN) { usados[ruta] = 1; var h = hay[ruta]; return ficha({ ruta: ruta, archivo: h ? h[0] : null, mt: h ? h[1] : 0, nombre: nombre, clase: clase, gen: gen || 'lugares', nota: nota, padre: padre ? hay[padre] : null, padreN: padreN }); }
    var html = '', n = 0;
    var porCarpeta = function (pref, clase) { return lista.filter(function (x) { return x[0].indexOf(pref) === 0; }).map(function (x) { n++; var b = x[0].replace(/\.(svg|png|webp)$/, ''); return f(b, b.split('/').pop(), clase); }); };
    html += seccion('Botones del mapa y punto elegido', porCarpeta('controles/', 'oscuro'));
    html += seccion('Logos de las regiones', porCarpeta('regiones/', 'oscuro ancha'));
    if (menu) {
      var veces = {};   // archivos que comparten varias categorías
      menu.forEach(function (g) { g.c.forEach(function (c) { if (c.r) veces[c.r] = (veces[c.r] || []).concat([c.n]); }); });
      menu.forEach(function (g) {
        var figs = [], cab = '';
        if (g.r) { figs.push(f('categorias/' + g.r, 'Icono del grupo', 'grupo', g.g)); n++; }
        var porSec = {}, orden = [];
        g.c.forEach(function (c) {
          var otros = c.r && veces[c.r].length > 1 ? 'mismo icono que: ' + veces[c.r].filter(function (x) { return x !== c.n; }).join(', ') : '';
          var fi = c.r ? f('categorias/' + c.r, c.n, '', c.g, otros) : '';
          if (!fi) return; n++;
          var extra = (c.p || []).filter(function (p) { if (veces['§' + p.r]) return false; veces['§' + p.r] = 1; return true; }).map(function (p) { n++;   // (09-12-2026) cada sitio con su icono (p. ej. cada club), detrás de su categoría
            return f('categorias/' + p.r, p.n, '', c.g, 'de «' + c.n + '»', 'categorias/' + c.r, c.n); });
          if (c.s) { if (!porSec[c.s]) { porSec[c.s] = []; orden.push(c.s);   // icono de la sección: categorias/<carpeta>/_grupo (el que sale en su cabecera)
              if (c.i) { porSec[c.s].push(f('categorias/' + c.i + '/_grupo', 'Icono de la sección', 'grupo', c.g)); n++; } }
            porSec[c.s].push.apply(porSec[c.s], [fi].concat(extra)); } else figs.push.apply(figs, [fi].concat(extra));
        });
        if (orden.length) cab = orden.map(function (s) { return '<h3>' + esc(s) + ' <small>(' + porSec[s].length + ')</small></h3><main>' + porSec[s].join('') + '</main>'; }).join('');
        html += figs.length || orden.length ? '<section><h2>' + esc(g.n) + ' <small style="color:#cfc8ff;font-weight:400">(' + (figs.length + orden.reduce(function (a, s) { return a + porSec[s].length; }, 0)) + ')</small></h2>' +
          (figs.length ? '<main>' + figs.join('') + '</main>' : '') + cab + '</section>' : '';
      });
    }
    html += seccion('Iconos generales (los usa una categoría que no tiene el suyo)', lista.filter(function (x) { return x[0].indexOf('/') < 0; }).map(function (x) { n++; var b = x[0].replace(/\.(svg|png|webp)$/, ''); return f(b, b, ''); }));
    var resto = lista.filter(function (x) { var b = x[0].replace(/\.(svg|png|webp)$/, ''); return !usados[b] && x[0].indexOf('/') > 0; });
    html += seccion(menu ? 'Otros archivos de la carpeta (ahora el mapa no los usa)' : 'Iconos de las categorías', resto.map(function (x) { n++; var b = x[0].replace(/\.(svg|png|webp)$/, ''); return f(b, b.split('/').slice(1).join(' / '), ''); }),
      menu ? '<p>Se quedan por si vuelven a hacer falta. Cambiarlos no cambia nada en el mapa.</p>' : '');
    app.innerHTML =
      '<h1>Iconos del mapa</h1>' +
      (PANEL ? '<p>Están en el mismo orden que el menú del mapa. Pulsa <b>Examinar</b> debajo de un icono y elige tu diseño (SVG, PNG o WebP; los logos de las regiones, PNG o WebP). ' +
      'Se cambia al momento en el mapa de la web. El anterior se guarda: con <b>↶</b> vuelves a ponerlo.</p>' +
      '<p>Los que pone «sin icono propio» usan ahora el general; si les subes uno, estrenan el suyo. Los botones del mapa van en blanco, porque salen sobre fondo oscuro.</p>'
      : '<p>Estos son los iconos del mapa de Leonida, en el mismo orden que su menú.</p>') +
      (menu ? '' : '<p style="color:#ffb3b3">No he podido leer el menú del mapa: van ordenados por carpetas.</p>') +
      '<div class="barra"><input id="buscar" type="search" placeholder="Buscar icono o categoría…"><span id="estado"></span></div>' + html;
    preparar();
  }

  function preparar() {
    document.getElementById('buscar').oninput = function () {
      var q = this.value.trim().toLowerCase();
      document.querySelectorAll('figure').forEach(function (f) { f.classList.toggle('oculto', !!q && f.getAttribute('data-buscar').indexOf(q) < 0); });
      document.querySelectorAll('main').forEach(function (m) { var h = m.previousElementSibling; if (h && h.tagName === 'H3') h.classList.toggle('oculto', !m.querySelector('figure:not(.oculto)')); });
      document.querySelectorAll('section').forEach(function (s) { s.classList.toggle('oculto', !s.querySelector('figure:not(.oculto)')); });
    };
    if (!PANEL) return;

    function hecho(fig, r, texto) {
      fig.classList.remove('trabajando');
      if (!r.ok) { estado(r.error || 'No se ha podido', true); return; }
      var v = r.v + Math.random().toString(36).slice(2, 6);
      document.querySelectorAll('figure').forEach(function (x) {   // todas las categorías que comparten ese archivo
        if (x.getAttribute('data-ruta') !== fig.getAttribute('data-ruta')) return;
        x.querySelector('img').src = BASE + r.archivo + '?v=' + v;
        x.querySelector('small').textContent = r.archivo; x.classList.remove('sin');
        x.classList.add('ok'); setTimeout(function () { x.classList.remove('ok'); }, 2500);
      });
      estado(texto + ': ' + r.archivo);
    }
    app.addEventListener('click', function (e) {
      var b = e.target.closest('button.deshacer'); if (!b) return;
      var fig = b.closest('figure');
      if (!confirm('¿Volver a poner el icono anterior de «' + fig.getAttribute('data-ruta') + '»?')) return;
      fig.classList.add('trabajando'); estado('Recuperando…');
      pedir({ accion: 'deshacer', ruta: fig.getAttribute('data-ruta') }).then(function (r) { hecho(fig, r, 'Recuperado'); });
    });
    app.addEventListener('change', function (e) {
      var inp = e.target; if (!inp.matches('figure input[type=file]') || !inp.files[0]) return;
      var fig = inp.closest('figure'), f = inp.files[0]; inp.value = '';
      if (f.size > 3000000) { estado('El archivo pesa demasiado (máximo 3 MB)', true); return; }
      fig.classList.add('trabajando'); estado('Subiendo ' + f.name + '…');
      pedir({ accion: 'subir', ruta: fig.getAttribute('data-ruta'), archivo: f }).then(function (r) { hecho(fig, r, 'Cambiado'); });
    });
  }

  // el menú lo da el propio mapa: se abre escondido con ?menu-iconos y manda grupos, categorías y archivos (mapa_web.py, menuIconos)
  var menuListo = new Promise(function (ok) {
    var fr = document.createElement('iframe'), hecho = false;
    fr.src = BASE.replace(/iconos-mapa\/$/, '') + 'mapa.html?menu-iconos=1';
    fr.setAttribute('aria-hidden', 'true'); fr.tabIndex = -1;
    fr.style.cssText = 'position:fixed;left:-20000px;top:0;width:1200px;height:800px;border:0;visibility:hidden';
    function fin(m) { if (hecho) return; hecho = true; window.removeEventListener('message', oir); ok(m); setTimeout(function () { fr.remove(); }, 0); }
    function oir(e) { if (e.source === fr.contentWindow && e.data && e.data.tipo === 'menu-iconos' && Array.isArray(e.data.grupos)) fin(e.data.grupos); }
    window.addEventListener('message', oir);
    setTimeout(function () { fin(null); }, 40000);
    document.body.appendChild(fr);
  });
  app.textContent = 'Cargando los iconos y el menú del mapa…';
  Promise.all([fetch((PANEL ? API + '/lista?r=' : API + '?lista&r=') + Date.now()).then(function (r) { return r.json(); }), menuListo]).then(function (x) {
    if (!x[0].ok) throw new Error(x[0].error || 'sin lista');
    pintar(x[0].iconos, x[1]);
  }).catch(function (e) { app.textContent = 'No he podido cargar la lista de iconos: ' + e.message; });
})();
