/* admin/visitas.js · pinta los resultados del contador (22-12-2026) */
(function () {
  var D = window.TLC_VISITAS, m = document.getElementById('visitas');
  var ORI = { directo: 'Directo o sin dato', google: 'Google', buscadores: 'Otros buscadores', youtube: 'YouTube', tiktok: 'TikTok', instagram: 'Instagram', facebook: 'Facebook', x: 'X (Twitter)', ia: 'Asistentes de IA', otras: 'Otras webs' };
  var PER = [['1', 'Hoy'], ['7', '7 días'], ['30', '30 días'], ['90', '90 días']];
  function el(t, txt, p, c) { var e = document.createElement(t); if (txt != null && txt !== '') e.textContent = txt; if (c) e.className = c; if (p) p.appendChild(e); return e; }
  function num(n) { return String(n).replace(/\B(?=(\d{3})+$)/g, '.'); }
  function fecha(f) { var a = f.split('-'); return a[2] + '/' + a[1]; }
  el('h1', 'Visitas de la web', m);
  el('p', 'Una visita es cada vez que alguien llega a la web desde fuera. Páginas vistas son todas las que se abren en total.' + (D.desde ? ' Se cuenta desde el ' + D.desde.split('-').reverse().join('/') + '.' : ''), m, 'nota');
  if (!D.desde) el('p', 'Todavía no hay ninguna visita apuntada. En cuanto entre alguien, saldrá aquí.', m, 'aviso');
  var tj = el('div', '', m, 'v-tarjetas'), ay = D.dias[D.dias.length - 2];
  [['Hoy', D.por[1].e, D.por[1].v], ['Ayer', ay[1], ay[2]], ['Últimos 7 días', D.por[7].e, D.por[7].v], ['Últimos 30 días', D.por[30].e, D.por[30].v]].forEach(function (x) {
    var c = el('div', '', tj); el('span', x[0], c); el('b', num(x[1]), c); el('small', x[1] === 1 ? 'visita' : 'visitas', c); el('small', num(x[2]) + ' páginas vistas', c);
  });
  // gráfico: visitas por día
  el('h2', 'Visitas por día', m);
  var max = Math.max.apply(null, D.dias.map(function (d) { return d[1]; }).concat(4)), paso = Math.pow(10, Math.floor(Math.log10(max)));
  paso = [1, 2, 5, 10].map(function (k) { return k * paso / 2; }).filter(function (k) { return k >= 1 && k % 1 === 0 && max / k <= 4; })[0] || paso;
  var tope = Math.ceil(max / paso) * paso, g = el('div', '', m, 'v-graf'), ejes = el('div', '', g, 'v-ejes'), bs = el('div', '', g, 'v-barras'), ay2 = el('p', '', g, 'v-info');
  for (var k = 0; k <= tope; k += paso) { var ln = el('i', '', ejes); ln.style.bottom = k / tope * 100 + '%'; el('span', num(k), ln); }
  function info(d) { ay2.textContent = d ? fecha(d[0]) + ': ' + num(d[1]) + (d[1] === 1 ? ' visita' : ' visitas') + ' · ' + num(d[2]) + ' páginas vistas' : 'Pasa por encima de una barra o tócala para ver ese día.'; }
  D.dias.forEach(function (d, i) {
    var b = el('button', '', bs); b.type = 'button'; b.setAttribute('aria-label', fecha(d[0]) + ': ' + d[1] + ' visitas, ' + d[2] + ' páginas vistas');
    var r = el('i', '', b); r.style.height = d[1] / tope * 100 + '%';
    if ((D.dias.length - 1 - i) % 7 === 0) el('small', fecha(d[0]), b);
    b.onmouseenter = b.onfocus = b.onclick = function () { info(d); }; b.onmouseleave = b.onblur = function () { info(); };
  });
  info();
  // detalle por periodo
  var cab = el('div', '', m, 'v-cab'); el('h2', 'Qué se visita y de dónde llegan', cab);
  var seg = el('div', '', cab, 'segm'), det = el('div', '', m, 'v-det'); seg.setAttribute('role', 'group'); seg.setAttribute('aria-label', 'Periodo');
  function lista(p, titulo, filas, total, vacio) {
    var s = el('section', '', p); el('h3', titulo, s); if (!filas.length) { el('p', vacio, s, 'nota'); return; }
    var ol = el('ol', '', s), mx = filas[0][1];
    filas.forEach(function (f) {
      var li = el('li', '', ol), a = el(f[2] ? 'a' : 'span', f[0], li, 'v-n'); if (f[2]) { a.href = f[2]; a.target = '_blank'; a.rel = 'noopener'; a.title = f[2]; }
      el('b', num(f[1]) + (total ? ' · ' + Math.round(f[1] / total * 100) + ' %' : ''), li); var ba = el('i', '', li); ba.style.width = Math.max(1, f[1] / mx * 100) + '%';
    });
  }
  function pinta(n) {
    [].forEach.call(seg.children, function (b) { var si = b.dataset.n === n; b.classList.toggle('on', si); b.setAttribute('aria-pressed', si); });
    var t = D.por[n]; det.textContent = '';
    lista(det, 'Páginas más vistas', t.p.map(function (x) { return [x.t, x.n, '/' + (x.r === 'radio.html' ? 'radio' : x.r.replace(/(^|\/)index\.html$/, '$1'))]; }), 0, 'Sin datos en este periodo.');
    var c = el('div', '', det);
    lista(c, 'De dónde llegan', Object.keys(t.o).map(function (k) { return [ORI[k] || k, t.o[k]]; }).sort(function (a, b) { return b[1] - a[1]; }), t.e, 'Sin datos en este periodo.');
    lista(c, 'Con qué entran', t.e ? [['Móvil', t.m], ['Ordenador o tableta grande', t.e - t.m]].filter(function (x) { return x[1]; }).sort(function (a, b) { return b[1] - a[1]; }) : [], t.e, 'Sin datos en este periodo.');
  }
  PER.forEach(function (p) { var b = el('button', p[1], seg); b.type = 'button'; b.dataset.n = p[0]; b.onclick = function () { pinta(p[0]); }; });
  pinta('7');
})();
