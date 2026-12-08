/* iconos-editor.js · página https://thelastcode.mesatec.es/iconos-mapa/indice.html (08-12-2026).
   Enseña todos los iconos del mapa y deja cambiar cada uno con «Examinar» (va contra /api/iconos.php, con contraseña).
   Lo copia web.py a web/api/iconos-editor.js. */
(function () {
  'use strict';
  var API = '/api/iconos.php', BASE = '/iconos-mapa/';
  var css = 'body{font-family:system-ui,-apple-system,Segoe UI,Arial,sans-serif;background:#1B1446;color:#fff;margin:0;padding:20px}' +
    'h1{font-size:24px;margin:0 0 6px}h2{font-size:17px;color:#FFD45C;margin:28px 0 10px}p{color:#cfc8ff;margin:6px 0;max-width:820px;line-height:1.45}' +
    '.barra{position:sticky;top:0;z-index:5;background:rgba(27,20,70,.94);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);margin:0 -20px 10px;padding:12px 20px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;border-bottom:1px solid rgba(255,255,255,.08)}' +
    '.barra input{font:inherit;font-size:15px;padding:9px 14px;border-radius:12px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.08);color:#fff;outline:none}' +
    '.barra input:focus{border-color:#FFD45C}#buscar{flex:1;min-width:180px}#clave{width:200px}' +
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
    '.oculto{display:none!important}';
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  var app = document.getElementById('app');
  var clave = sessionStorage.getItem('iconos-clave') || '';

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function estado(t, mal) { var e = document.getElementById('estado'); if (!e) return; e.textContent = t; e.className = mal ? 'mal' : ''; }
  function pedir(datos) {
    var fd = new FormData(); fd.append('clave', clave);
    Object.keys(datos).forEach(function (k) { fd.append(k, datos[k]); });
    return fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
      return r.json().catch(function () { return { error: 'Respuesta rara del servidor (' + r.status + ')' }; });
    }, function () { return { error: 'Sin conexión con el servidor' }; });
  }

  function seccionDe(rel) {
    var p = rel.split('/');
    if (p[0] === 'controles') return ['0', 'Botones del mapa y punto elegido (controles/)', 'oscuro'];
    if (p[0] === 'regiones') return ['1', 'Logos de las regiones (regiones/)', 'oscuro ancha'];
    if (p[0] === 'categorias' && p.length > 2) return ['2' + p[1], 'Categorías: ' + p[1], ''];
    if (p.length === 1) return ['9', 'Iconos generales (de reserva, si falta el de una categoría)', ''];
    return ['8' + p.slice(0, -1).join('/'), p.slice(0, -1).join('/') + '/', ''];
  }

  function ficha(rel, mt, clase) {
    var sin = rel.replace(/\.(svg|png|webp)$/, ''), nombre = sin.split('/').pop();
    var acepta = rel.indexOf('regiones/') === 0 ? '.png,.webp,image/png,image/webp' : '.svg,.png,.webp,image/svg+xml,image/png,image/webp';
    return '<figure class="' + clase + '" data-ruta="' + esc(sin) + '" data-buscar="' + esc(rel.toLowerCase()) + '">' +
      '<div class="fondo"><img src="' + BASE + esc(rel) + '?v=' + mt + '" alt="" loading="lazy"></div>' +
      '<figcaption>' + esc(nombre) + '<small>' + esc(rel) + '</small></figcaption>' +
      '<div class="acc"><label>Examinar<input type="file" accept="' + acepta + '"></label>' +
      '<button type="button" class="deshacer" title="Volver a poner el icono anterior">↶</button></div></figure>';
  }

  function pintar(lista) {
    var secs = {};
    lista.forEach(function (x) {
      var s = seccionDe(x[0]);
      (secs[s[0]] = secs[s[0]] || { t: s[1], c: s[2], f: [] }).f.push(ficha(x[0], x[1], s[2]));
    });
    var claves = Object.keys(secs).sort();
    app.innerHTML =
      '<h1>Iconos del mapa (' + lista.length + ')</h1>' +
      '<p>Pulsa <b>Examinar</b> debajo de un icono y elige tu diseño (SVG, PNG o WebP; los logos de las regiones, PNG o WebP). ' +
      'Se cambia al momento en el mapa. El anterior se guarda: con <b>↶</b> vuelves a ponerlo.</p>' +
      '<p>Los botones del mapa y el punto elegido van en blanco, porque salen sobre fondo oscuro.</p>' +
      '<div class="barra"><input id="buscar" type="search" placeholder="Buscar icono…">' +
      '<input id="clave" type="password" placeholder="Contraseña" autocomplete="current-password">' +
      '<button class="btn" id="entrar" type="button">Entrar</button><button class="btn gris oculto" id="salir" type="button">Salir</button>' +
      '<span id="estado"></span></div>' +
      claves.map(function (k) { return '<section><h2>' + esc(secs[k].t) + ' <small style="color:#cfc8ff;font-weight:400">(' + secs[k].f.length + ')</small></h2><main>' + secs[k].f.join('') + '</main></section>'; }).join('');
    preparar();
  }

  function sesion(abierta) {
    document.getElementById('clave').classList.toggle('oculto', abierta);
    document.getElementById('entrar').classList.toggle('oculto', abierta);
    document.getElementById('salir').classList.toggle('oculto', !abierta);
    estado(abierta ? 'Sesión abierta: ya puedes cambiar iconos' : 'Escribe la contraseña para poder cambiar iconos');
  }

  function preparar() {
    var inClave = document.getElementById('clave');
    function entrar() {
      clave = inClave.value.trim(); if (!clave) { inClave.focus(); return; }
      estado('Comprobando…');
      pedir({ accion: 'entrar' }).then(function (r) {
        if (r.ok) { sessionStorage.setItem('iconos-clave', clave); inClave.value = ''; sesion(true); }
        else { clave = ''; estado(r.error || 'No se ha podido entrar', true); }
      });
    }
    document.getElementById('entrar').onclick = entrar;
    inClave.onkeydown = function (e) { if (e.key === 'Enter') entrar(); };
    document.getElementById('salir').onclick = function () { clave = ''; sessionStorage.removeItem('iconos-clave'); sesion(false); };
    sesion(!!clave);

    document.getElementById('buscar').oninput = function () {
      var q = this.value.trim().toLowerCase();
      document.querySelectorAll('figure').forEach(function (f) { f.classList.toggle('oculto', !!q && f.getAttribute('data-buscar').indexOf(q) < 0); });
      document.querySelectorAll('section').forEach(function (s) { s.classList.toggle('oculto', !s.querySelector('figure:not(.oculto)')); });
    };

    function hecho(fig, r, texto) {
      fig.classList.remove('trabajando');
      if (!r.ok) {
        if (r.error === 'Contraseña incorrecta') { clave = ''; sessionStorage.removeItem('iconos-clave'); sesion(false); }
        estado(r.error || 'No se ha podido', true); return;
      }
      fig.querySelector('img').src = BASE + r.archivo + '?v=' + r.v + Math.random().toString(36).slice(2, 6);
      fig.querySelector('small').textContent = r.archivo;
      fig.setAttribute('data-buscar', r.archivo.toLowerCase());
      fig.classList.add('ok'); setTimeout(function () { fig.classList.remove('ok'); }, 2500);
      estado(texto + ': ' + r.archivo);
    }
    function sinSesion() {
      if (clave) return false;
      estado('Primero escribe la contraseña y pulsa Entrar', true); inClave.focus(); return true;
    }

    app.addEventListener('click', function (e) {
      var lab = e.target.closest('figure label');
      if (lab && sinSesion()) { e.preventDefault(); return; }
      var b = e.target.closest('button.deshacer'); if (!b) return;
      if (sinSesion()) return;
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

  fetch(API + '?lista&r=' + Date.now()).then(function (r) { return r.json(); }).then(function (d) {
    if (!d.ok) throw new Error(d.error || 'sin lista');
    pintar(d.iconos);
  }).catch(function (e) { app.textContent = 'No he podido cargar la lista de iconos: ' + e.message; });
})();
