/* editor.js · editor visual dentro de la página (15-12-2026). Lo carga admin/servir.php?editar=1 dentro del marco del editor.
   Pulsas un texto o imagen → barra con acciones. Los cambios se guardan en el servidor con «Guardar y publicar». */
(function () {
  'use strict';
  var C = window.TLC_CONF || {};
  var P = (window.parent && window.parent !== window) ? window.parent : null;
  var est = { cambios: JSON.parse(JSON.stringify(C.cambios || {})), nuevos: JSON.parse(JSON.stringify(C.nuevos || {})) };
  var sucio = 0, modo = 'editar', sel = null, hov = null, editando = null, antes = '';
  var ANADIR = C.anadir || [];

  function $(s, r) { return (r || document).querySelector(s); }
  function nuevoId() { return 'n' + Math.random().toString(36).slice(2, 10); }
  function avisar() { try { if (P && P.TLC_BARRA) P.TLC_BARRA.estado(sucio); } catch (e) {} }
  function tostada(t, mal) { try { if (P && P.TLC_BARRA) return P.TLC_BARRA.aviso(t, mal); } catch (e) {} alert(t); }
  function ensuciar() { sucio++; avisar(); }

  // ---------- interfaz flotante ----------
  var herr = document.createElement('div');
  herr.id = 'tlc-herr'; herr.hidden = true; herr.setAttribute('data-tlc', '1');
  document.body.appendChild(herr);
  var archivo = document.createElement('input');
  archivo.type = 'file'; archivo.accept = 'image/jpeg,image/png,image/webp,image/gif'; archivo.hidden = true; archivo.setAttribute('data-tlc', '1');
  document.body.appendChild(archivo);
  document.documentElement.classList.add('tlc-ed');

  function boton(txt, fn, cls) {
    var b = document.createElement('button');
    b.type = 'button'; b.textContent = txt; if (cls) b.className = cls;
    b.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); fn(ev); });
    herr.appendChild(b); return b;
  }
  function colocar(el) {
    if (!el || herr.hidden) return;
    var r = el.getBoundingClientRect(), h = herr.offsetHeight || 44, w = herr.offsetWidth || 300;
    var top = r.top - h - 8; if (top < 6) top = Math.min(r.bottom + 8, innerHeight - h - 6);
    var left = Math.max(6, Math.min(r.left, innerWidth - w - 6));
    herr.style.top = top + 'px'; herr.style.left = left + 'px';
  }
  addEventListener('scroll', function () { colocar(editando || sel); }, true);
  addEventListener('resize', function () { colocar(editando || sel); });

  // ---------- datos de cada elemento ----------
  function idDe(el) { return el.getAttribute('data-e'); }
  function bloqueDe(el) {   // para los bloques nuevos: [ancla, posición, bloque]
    var nid = el.getAttribute('data-a');
    for (var a in est.nuevos) {
      var l = est.nuevos[a] || [];
      for (var i = 0; i < l.length; i++) if (l[i].id === nid) return [a, i, l[i]];
    }
    return null;
  }
  function esImg(el) { return el.tagName === 'IMG' || (el.hasAttribute('data-a') && !!el.querySelector('img') && !el.textContent.trim()); }
  function original(el) {
    if (el._tlcO === undefined) el._tlcO = el.tagName === 'IMG' ? (el.getAttribute('src') || '') : (el.textContent || '').trim().slice(0, 160);
    return el._tlcO;
  }

  // ---------- selección ----------
  function quitarSel() {
    if (sel) sel.classList.remove('tlc-sel');
    sel = null; herr.hidden = true; herr.innerHTML = '';
  }
  function elegir(el) {
    if (editando) terminar(true);
    quitarSel();
    sel = el; el.classList.add('tlc-sel');
    herr.innerHTML = ''; herr.hidden = false;
    var nuevo = el.hasAttribute('data-a'), img = esImg(el), id = idDe(el), c = id ? est.cambios[id] : null;
    var etq = document.createElement('span'); etq.className = 'tlc-etq';
    etq.textContent = nuevo ? 'Bloque nuevo' : (img ? 'Imagen' : ({ H1: 'Título', H2: 'Título', H3: 'Subtítulo', H4: 'Subtítulo', LI: 'Elemento de lista', TD: 'Celda', TH: 'Celda', A: 'Enlace', BUTTON: 'Botón' }[el.tagName] || 'Texto'));
    herr.appendChild(etq);
    if (c && c.t === 'quitar') {
      boton('↩️ Restaurar', function () { delete est.cambios[id]; el.removeAttribute('data-quitado'); ensuciar(); elegir(el); }, 'tlc-pri');
    } else if (img) {
      boton('🖼️ Cambiar imagen', function () { pedirImagen(function (r) { ponerImagen(el, r); }); }, 'tlc-pri');
      boton('📝 Texto alternativo', function () { textoAlt(el); });
    } else {
      boton('✏️ Editar texto', function () { empezar(el); }, 'tlc-pri');
    }
    var tagAncla = nuevo ? 'P' : el.tagName;
    if (nuevo || ANADIR.indexOf(tagAncla.toLowerCase()) >= 0) boton('➕ Añadir debajo', function (ev) { menuAnadir(el, ev.currentTarget); });
    var a = el.closest('a[href]');
    if (a && !nuevo) boton('🔗 Ir al enlace', function () { irA(a.href); });
    if (nuevo) boton('🗑️ Borrar bloque', function () { borrarBloque(el); }, 'tlc-mal');
    else if (!(c && c.t === 'quitar')) boton('🗑️ Quitar', function () { quitar(el); }, 'tlc-mal');
    if (c && c.t !== 'quitar') boton('↺ Original', function () { volverOriginal(el); });
    boton('✕', quitarSel, 'tlc-x');
    colocar(el);
  }

  // ---------- editar un texto ----------
  function empezar(el) {
    if (editando) terminar(true);
    original(el);
    editando = el; antes = el.innerHTML;
    el.setAttribute('contenteditable', 'true'); el.classList.add('tlc-editando');
    herr.innerHTML = ''; herr.hidden = false;
    var etq = document.createElement('span'); etq.className = 'tlc-etq'; etq.textContent = 'Escribiendo'; herr.appendChild(etq);
    boton('B', function () { document.execCommand('bold'); el.focus(); }, 'tlc-b');
    boton('I', function () { document.execCommand('italic'); el.focus(); }, 'tlc-i');
    boton('🔗 Enlace', function () {
      var u = prompt('Dirección del enlace (por ejemplo /trucos/index.html o https://…). Déjalo vacío para quitarlo:', '');
      if (u === null) return;
      if (u.trim() === '') document.execCommand('unlink'); else document.execCommand('createLink', false, u.trim());
      el.focus();
    });
    boton('✔ Listo', function () { terminar(true); }, 'tlc-pri');
    boton('✖ Cancelar', function () { terminar(false); });
    colocar(el);
    el.focus();
    try { var rg = document.createRange(); rg.selectNodeContents(el); rg.collapse(false); var s = getSelection(); s.removeAllRanges(); s.addRange(rg); } catch (e) {}
  }
  function limpio(h) {   // lo mismo que deja pasar el servidor: negrita, cursiva, subrayado, saltos y enlaces
    var d = document.createElement('div'); d.innerHTML = h;
    (function rec(n) {
      Array.prototype.slice.call(n.childNodes).forEach(function (k) {
        if (k.nodeType === 1) {
          rec(k);
          var t = k.tagName.toLowerCase();
          if (t === 'div' || t === 'p') { k.insertAdjacentHTML('beforebegin', (k.previousSibling ? '<br>' : '')); }
          if (['b', 'strong', 'i', 'em', 'u', 'br', 'a'].indexOf(t) < 0) { while (k.firstChild) k.parentNode.insertBefore(k.firstChild, k); k.remove(); return; }
          Array.prototype.slice.call(k.attributes).forEach(function (at) { if (!(t === 'a' && at.name === 'href')) k.removeAttribute(at.name); });
        } else if (k.nodeType !== 3) k.remove();
      });
    })(d);
    return d.innerHTML.replace(/(<br>\s*)+$/, '').trim();
  }
  function terminar(guardar) {
    var el = editando; if (!el) return;
    editando = null;
    el.removeAttribute('contenteditable'); el.classList.remove('tlc-editando');
    if (!guardar) { el.innerHTML = antes; elegir(el); return; }
    var h = limpio(el.innerHTML);
    if (!h) { el.innerHTML = antes; tostada('El texto no puede quedar vacío. Si quieres quitarlo, usa «Quitar».', true); elegir(el); return; }
    if (h !== limpio(antes)) {
      el.innerHTML = h;
      if (el.hasAttribute('data-a')) { var b = bloqueDe(el); if (b) b[2].h = h; }
      else { var id = idDe(el), c = est.cambios[id]; est.cambios[id] = { t: 'texto', h: h, o: (c && c.o) || original(el) }; el.setAttribute('data-cambiado', '1'); }
      ensuciar();
    }
    elegir(el);
  }

  // ---------- imágenes ----------
  var alElegir = null;
  function pedirImagen(fn) { alElegir = fn; archivo.value = ''; archivo.click(); }
  archivo.addEventListener('change', function () {
    var f = archivo.files && archivo.files[0]; if (!f || !alElegir) return;
    var fn = alElegir; alElegir = null;
    tostada('Subiendo la imagen…');
    var fd = new FormData(); fd.append('imagen', f);
    fetch('/admin/api.php?accion=subir', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Token': C.csrf } })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || 'Error al subir'); return j; }); })
      .then(function (j) { tostada('Imagen subida ✓'); fn(j); })
      .catch(function (e) { tostada(e.message || 'No se ha podido subir la imagen', true); });
  });
  function imgDe(el) { return el.tagName === 'IMG' ? el : el.querySelector('img'); }
  function ponerImagen(el, r) {
    var im = imgDe(el); if (!im) return;
    var o = original(im);
    im.removeAttribute('srcset'); im.removeAttribute('sizes'); im.src = r.src;
    if (r.w && r.h) { im.setAttribute('width', r.w); im.setAttribute('height', r.h); }
    if (el.hasAttribute('data-a')) { var b = bloqueDe(el); if (b) { b[2].src = r.src; b[2].w = r.w; b[2].h = r.h; } }
    else { var id = idDe(el), c = est.cambios[id]; est.cambios[id] = { t: 'img', src: r.src, w: r.w, h: r.h, alt: im.getAttribute('alt') || '', o: (c && c.o) || o }; el.setAttribute('data-cambiado', '1'); }
    ensuciar(); elegir(el);
  }
  function textoAlt(el) {
    var im = imgDe(el); if (!im) return;
    var t = prompt('Texto alternativo (describe la imagen; ayuda a Google y a quien no ve bien):', im.getAttribute('alt') || '');
    if (t === null) return;
    t = t.trim(); im.setAttribute('alt', t);
    if (el.hasAttribute('data-a')) { var b = bloqueDe(el); if (b) b[2].alt = t; }
    else {
      var id = idDe(el), c = est.cambios[id];
      if (c && c.t === 'img') c.alt = t;
      else est.cambios[id] = { t: 'img', src: im.getAttribute('src'), alt: t, w: +im.getAttribute('width') || 0, h: +im.getAttribute('height') || 0, o: original(im) };
      el.setAttribute('data-cambiado', '1');
    }
    ensuciar();
  }

  // ---------- quitar y volver al original ----------
  function quitar(el) {
    var id = idDe(el);
    est.cambios[id] = { t: 'quitar', o: (est.cambios[id] && est.cambios[id].o) || original(el) };
    el.setAttribute('data-quitado', '1'); ensuciar(); elegir(el);
    tostada('Marcado para quitar. Al guardar desaparecerá de la web (puedes restaurarlo cuando quieras).');
  }
  function volverOriginal(el) {
    delete est.cambios[idDe(el)];
    el.removeAttribute('data-cambiado'); ensuciar(); quitarSel();
    tostada('Volverá a su versión original al guardar.');
  }

  // ---------- añadir bloques ----------
  function menuAnadir(el, btn) {
    var m = $('#tlc-menu'); if (m) m.remove();
    m = document.createElement('div'); m.id = 'tlc-menu'; m.setAttribute('data-tlc', '1');
    [['p', '¶ Párrafo'], ['h2', 'T Título'], ['h3', 't Subtítulo'], ['img', '🖼️ Imagen']].forEach(function (x) {
      var b = document.createElement('button'); b.type = 'button'; b.textContent = x[1];
      b.addEventListener('click', function (ev) { ev.preventDefault(); ev.stopPropagation(); m.remove(); anadir(el, x[0]); });
      m.appendChild(b);
    });
    document.body.appendChild(m);
    var r = btn.getBoundingClientRect();
    m.style.top = Math.min(r.bottom + 4, innerHeight - 180) + 'px'; m.style.left = Math.min(r.left, innerWidth - 190) + 'px';
  }
  document.addEventListener('click', function (ev) { var m = $('#tlc-menu'); if (m && !m.contains(ev.target)) m.remove(); }, true);

  function anadir(el, tipo) {
    var ancla, pos, tagAncla;
    if (el.hasAttribute('data-a')) {
      var b = bloqueDe(el); if (!b) return;
      ancla = b[0]; pos = b[1] + 1;
      var a = document.querySelector('[data-e="' + ancla + '"]'); tagAncla = a ? a.tagName : 'P';
    } else { ancla = idDe(el); pos = 0; tagAncla = el.tagName; }
    function crear(bloque) {
      (est.nuevos[ancla] = est.nuevos[ancla] || []).splice(pos, 0, bloque);
      var n;
      if (tipo === 'img') {
        n = document.createElement(tagAncla === 'LI' ? 'li' : 'figure');
        if (n.tagName === 'FIGURE') { n.className = 'tlc-figura'; n.style.margin = '18px 0'; }
        var im = document.createElement('img'); im.src = bloque.src; im.alt = bloque.alt || ''; im.style.maxWidth = '100%'; im.style.height = 'auto'; im.style.borderRadius = '14px';
        n.appendChild(im);
      } else {
        n = document.createElement(tagAncla === 'LI' ? 'li' : tipo);
        n.innerHTML = bloque.h;
      }
      n.setAttribute('data-a', bloque.id);
      var tras = el;
      if (!el.hasAttribute('data-a') && el.tagName === 'IMG' && el.parentNode && el.parentNode.tagName === 'PICTURE') tras = el.parentNode;
      tras.parentNode.insertBefore(n, tras.nextSibling);
      ensuciar();
      if (tipo === 'img') elegir(n);
      else { elegir(n); empezar(n); try { var rg = document.createRange(); rg.selectNodeContents(n); var s = getSelection(); s.removeAllRanges(); s.addRange(rg); } catch (e) {} }
    }
    if (tipo === 'img') pedirImagen(function (r) { crear({ id: nuevoId(), tipo: 'img', src: r.src, w: r.w, h: r.h, alt: '' }); });
    else crear({ id: nuevoId(), tipo: tipo, h: tipo === 'p' ? 'Escribe aquí tu texto.' : 'Escribe aquí el título' });
  }
  function borrarBloque(el) {
    var b = bloqueDe(el); if (!b) return;
    est.nuevos[b[0]].splice(b[1], 1);
    if (!est.nuevos[b[0]].length) delete est.nuevos[b[0]];
    el.remove(); quitarSel(); ensuciar();
  }

  // ---------- ir a otra página dentro del editor ----------
  function irA(href) {
    var u; try { u = new URL(href, location.href); } catch (e) { return; }
    if (u.origin !== location.origin) { window.open(u.href, '_blank', 'noopener'); return; }
    var p = u.pathname;
    if (p.indexOf('/admin/') === 0) return;
    if (p === '/radio') p = '/radio.html';
    if (p.slice(-1) === '/') p += 'index.html';
    if (!/\.html$/.test(p)) { window.open(u.href, '_blank', 'noopener'); return; }
    if (sucio && !confirm('Tienes cambios sin guardar en esta página. ¿Salir sin guardarlos?')) return;
    sucio = 0;
    (P || window).location.href = '/admin/?p=editar&r=' + encodeURIComponent(p.slice(1)) + (u.hash || '');
  }

  // ---------- ratón ----------
  document.addEventListener('mouseover', function (ev) {
    if (modo !== 'editar' || editando) return;
    var t = ev.target.closest && ev.target.closest('[data-e],[data-a]');
    if (t && t.closest('[data-tlc]')) t = null;
    if (hov && hov !== t) hov.classList.remove('tlc-hov');
    hov = t; if (t) t.classList.add('tlc-hov');
  }, true);
  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (t.closest && t.closest('[data-tlc]')) return;
    if (modo === 'navegar') {
      var a = t.closest && t.closest('a[href]');
      if (a && !/^(#|javascript:)/i.test(a.getAttribute('href') || '')) { ev.preventDefault(); ev.stopPropagation(); irA(a.href); }
      return;
    }
    if (editando && editando.contains(t)) return;
    ev.preventDefault(); ev.stopPropagation();
    var el = t.closest && t.closest('[data-e],[data-a]');
    if (editando) terminar(true);
    if (el) elegir(el); else quitarSel();
  }, true);
  document.addEventListener('submit', function (ev) { if (modo === 'editar') ev.preventDefault(); }, true);
  document.addEventListener('keydown', function (ev) {
    if (!editando) { if (ev.key === 'Escape') quitarSel(); return; }
    if (ev.key === 'Escape') { ev.preventDefault(); terminar(false); }
    else if (ev.key === 'Enter' && !ev.shiftKey) { ev.preventDefault(); terminar(true); }
    else if (ev.key === 'Enter' && ev.shiftKey) { ev.preventDefault(); document.execCommand('insertLineBreak'); }
  }, true);
  document.addEventListener('paste', function (ev) {
    if (!editando) return;
    ev.preventDefault();
    var t = (ev.clipboardData || window.clipboardData).getData('text/plain') || '';
    document.execCommand('insertText', false, t);
  }, true);

  // ---------- retoques que ya no encajan (el texto original cambió) ----------
  var huerfanos = Object.keys(est.cambios).filter(function (id) { return !document.querySelector('[data-e="' + id + '"]'); });
  var huerfanosN = Object.keys(est.nuevos).filter(function (id) { return !document.querySelector('[data-e="' + id + '"]'); });

  // ---------- lo que usa la barra de arriba ----------
  window.TLC = {
    sucio: function () { return sucio; },
    modo: function (m) { modo = m; quitarSel(); if (hov) hov.classList.remove('tlc-hov'); document.documentElement.classList.toggle('tlc-ed', m === 'editar'); },
    huerfanos: function () { return huerfanos.map(function (id) { return { id: id, o: (est.cambios[id] || {}).o || '', t: (est.cambios[id] || {}).t || '' }; }).concat(huerfanosN.map(function (id) { return { id: id, o: 'Bloques añadidos debajo de un apartado que ya no existe', t: 'nuevos', n: true }; })); },
    olvidar: function (id, n) { if (n) delete est.nuevos[id]; else delete est.cambios[id]; huerfanos = huerfanos.filter(function (x) { return x !== id; }); huerfanosN = huerfanosN.filter(function (x) { return x !== id; }); ensuciar(); },
    guardar: function () {
      if (editando) terminar(true);
      return fetch('/admin/api.php?accion=guardar', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-Token': C.csrf },
        body: JSON.stringify({ ruta: C.ruta, cambios: est.cambios, nuevos: est.nuevos }) })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || 'No se ha podido guardar'); return j; }); })
        .then(function (j) { sucio = 0; avisar(); return j; });
    },
    descartar: function () { sucio = 0; location.reload(); }
  };
  avisar();
  try { if (P && P.TLC_BARRA) P.TLC_BARRA.listo(); } catch (e) {}
})();
