/* Buscador de toda la web (22-12-2026). Lee /buscar.json, que genera seo_web.py; no guarda ni envía lo que se escribe. */
(function () {
  var D = null, P = null, d = null, q, r, est, act = -1;
  var SEC = { vehiculos: '🚗 Vehículo', armas: '🔫 Arma', fauna: '🐾 Fauna', secretos: '🥚 Easter egg', misiones: '🏁 Misión', personajes: '👤 Personaje',
    guias: '📖 Guía', categorias: '📖 Guías', codice: '📖 Códice', noticias: '📰 Noticia', atracos: '💰 Atraco', cartas: '🃏 Cartas', desafios: '🏆 Desafío',
    actividades: '🎯 Actividad', lugares: '📍 Lugar', trucos: '🎮 Trucos', guia: '📖 Wiki' };
  var VACIAS = ' gta 6 vi de del la el los las en un una y a al que como donde esta estan conseguir encontrar ';
  // tipos del catálogo de vehículos: nombre, filtro y otras palabras con las que se buscan
  var TIPOS = [['Motos', 'Motorcycles', 'motocicletas'], ['Muscle', 'Muscle cars', 'coches'], ['Barcos', 'Boats & watercraft', 'lanchas motos de agua'], ['Berlinas', 'Sedans', 'coches'], ['SUV', 'SUVs', 'coches'],
    ['Cupés', 'Coupes', 'coches'], ['Pickups', 'Pickups', 'camionetas'], ['Furgonetas', 'Vans', ''], ['Superdeportivos', 'Supercars', 'coches'], ['Deportivos', 'Sports cars', 'coches'], ['Utilitarios', 'Utility', ''],
    ['Aviones', 'Planes & airships', 'avionetas dirigibles'], ['Todoterreno', 'Off-road', 'todoterrenos'], ['Helicópteros', 'Helicopters', ''], ['Comerciales', 'Commercial', 'camiones'], ['Policía y emergencias', 'Police & emergency', 'ambulancias bomberos'],
    ['Bicicletas', 'Bicycles', 'bicis'], ['Industriales', 'Industrial', ''], ['Servicio público', 'Public service', ''], ['Militares', 'Military', 'ejercito']];
  function pl(t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/['’‘´`]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function carga() {
    return P || (P = fetch('/buscar.json').then(function (x) { if (!x.ok) throw 0; return x.json(); }).then(function (j) {
      D = j.map(function (x) {
        var tr = x[1].split('/'), t = pl(x[0]), slug = pl((tr[tr.length - 1] || '').replace('.html', ''));
        return { t: x[0], u: x[1], s: tr.length > 2 ? SEC[tr[1]] || '' : x[1].indexOf('mapa') > 0 ? '🗺️ Mapa' : '', p: t, w: (t + ' ' + slug).split(' '), i: tr.length > 2 && !tr[2] || x[1] === '/guias/misiones-gta-6.html' };
      }).concat(TIPOS.map(function (x) {
        var t = pl(x[0]);
        return { t: x[0] + ' de GTA 6', u: '/vehiculos/?clase=' + encodeURIComponent(x[1]), s: '🚗 Catálogo', p: t, w: (t + ' ' + x[2]).trim().split(' '), i: true };
      }));
    }).catch(function (e) { P = null; throw e; }));
  }
  // ¿se parecen con una sola letra cambiada, de más, de menos o bailada?
  function casi(a, b) {
    if (Math.abs(a.length - b.length) > 1) return false;
    var i = 0, j = a.length, k = b.length;
    while (i < j && i < k && a[i] === b[i]) i++;
    while (j > i && k > i && a[j - 1] === b[k - 1]) { j--; k--; }
    return (j - i <= 1 && k - i <= 1) || (j - i === 2 && k - i === 2 && a[i] === b[i + 1] && a[i + 1] === b[i]);
  }
  function puntos(x, ws, frase, laxo) {
    var n = 0;
    for (var i = 0; i < ws.length; i++) {
      var m = 0;
      for (var j = 0; j < x.w.length; j++) {
        var v = x.w[j], w = ws[i], raiz = w.length > 4 ? w.replace(/(es|s)$/, '') : w, c = v === w ? 10 : v.indexOf(raiz) === 0 ? 7 : w.length > 2 && v.indexOf(w) > 0 ? 3 : laxo && w.length > 3 && casi(v, w) ? 2 : 0;
        if (c) c += j === 0 ? 3 : j < 4 ? 1 : 0;
        if (c > m) m = c;
      }
      if (!m) return 0;
      n += m;
    }
    if (x.p.indexOf(frase) === 0) n += 6; else if ((' ' + x.p).indexOf(' ' + frase) >= 0) n += 3;
    return n + (x.i ? 5 : 0) - x.p.length / 200;
  }
  function busca(txt) {
    var todas = pl(txt).split(' ').filter(Boolean), ws = todas.filter(function (w) { return VACIAS.indexOf(' ' + w + ' ') < 0; });
    if (!ws.length) ws = todas;
    if (!ws.length) return null;
    var frase = ws.join(' ');
    function pasa(laxo) { return D.map(function (x) { return [puntos(x, ws, frase, laxo), x]; }).filter(function (x) { return x[0] > 0; }).sort(function (a, b) { return b[0] - a[0]; }); }
    var s = pasa(false);
    return (s.length ? s : pasa(true)).map(function (x) { return x[1]; });
  }
  function el(t, txt, padre, cl) { var e = document.createElement(t); if (txt) e.textContent = txt; if (cl) e.className = cl; if (padre) padre.appendChild(e); return e; }
  function pinta() {
    r.textContent = ''; act = -1; q.removeAttribute('aria-activedescendant');
    var s = D && busca(q.value);
    q.setAttribute('aria-expanded', !!(s && s.length));
    if (!s) { est.textContent = 'Escribe un coche, un arma, una misión, un secreto…'; return; }
    est.textContent = !s.length ? 'No hay resultados. Prueba con otra palabra.' : s.length > 12 ? s.length + ' resultados. Estos son los 12 mejores:' : s.length === 1 ? '1 resultado' : s.length + ' resultados';
    s.slice(0, 12).forEach(function (x, i) {
      var a = el('a', '', r); a.href = x.u; a.id = 'bus-' + i; a.setAttribute('role', 'option'); a.tabIndex = -1;
      el('b', x.t, a); if (x.s) el('small', x.s, a);
    });
    r.scrollTop = 0;
  }
  function escribe() { carga().then(pinta, function () { est.textContent = 'No se ha podido cargar el buscador. Comprueba tu conexión y vuelve a escribir.'; }); }
  function marca(n) {
    var l = r.children; if (!l.length) return;
    if (act >= 0) l[act].removeAttribute('aria-selected');
    act = (n + l.length) % l.length; l[act].setAttribute('aria-selected', 'true'); l[act].scrollIntoView({ block: 'nearest' });
    q.setAttribute('aria-activedescendant', l[act].id);
  }
  function crea() {
    d = el('dialog', '', document.body, 'bus-dlg'); d.setAttribute('aria-label', 'Buscar en la web');
    var f = el('div', '', d, 'bus-cab'); q = el('input', '', f); q.type = 'search'; q.placeholder = 'Buscar en la web…'; q.autocomplete = 'off'; q.spellcheck = false; q.enterKeyHint = 'go';
    q.setAttribute('role', 'combobox'); q.setAttribute('aria-label', 'Buscar en la web'); q.setAttribute('aria-controls', 'bus-res'); q.setAttribute('aria-expanded', 'false');
    var x = el('button', 'Cerrar', f); x.type = 'button'; x.onclick = function () { d.close(); };
    est = el('p', '', d); est.setAttribute('role', 'status');
    r = el('div', '', d, 'bus-res'); r.id = 'bus-res'; r.setAttribute('role', 'listbox'); r.setAttribute('aria-label', 'Resultados');
    q.addEventListener('input', escribe);
    q.addEventListener('keydown', function (ev) {
      if (ev.isComposing) return;
      if (ev.key === 'Escape') { ev.preventDefault(); d.close(); }
      else if (ev.key === 'ArrowDown') { ev.preventDefault(); marca(act + 1); }
      else if (ev.key === 'ArrowUp') { ev.preventDefault(); marca(act < 0 ? -1 : act - 1); }
      else if (ev.key === 'Enter') { var a = r.children[act < 0 ? 0 : act]; if (a) { ev.preventDefault(); a.click(); } }
    });
    d.addEventListener('click', function (ev) { if (ev.target === d || (ev.target.closest && ev.target.closest('.bus-res a'))) d.close(); });
    d.addEventListener('close', function () { document.documentElement.classList.remove('bus-abierto'); });
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('[data-buscar]'); if (!b) return;
    if (!d) crea();
    if (!d.open) { d.showModal(); document.documentElement.classList.add('bus-abierto'); }
    q.focus(); q.select(); escribe();
  });
})();
