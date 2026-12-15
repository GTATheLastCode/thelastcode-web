/* admin.js · escritorio y barra del editor de la web de administración (15-12-2026). */
(function () {
  'use strict';
  var A = window.TLC_ADMIN || {};
  function $(s) { return document.querySelector(s); }
  function fmt(t) { var d = new Date(t * 1000); return d.toLocaleDateString('es-ES') + ' ' + d.toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' }); }
  function api(accion, extra, cuerpo) {
    return fetch('/admin/api.php?accion=' + accion + (extra || ''), { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-Token': A.csrf }, body: cuerpo ? JSON.stringify(cuerpo) : '{}' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || 'Error'); return j; }); });
  }

  // ---------- buscador de páginas ----------
  var bus = $('#buscar');
  if (bus) {
    bus.addEventListener('input', function () {
      var q = bus.value.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''), hay = 0;
      document.querySelectorAll('.grupo').forEach(function (g) {
        var n = 0;
        g.querySelectorAll('li[data-r]').forEach(function (li) { var ok = !q || li.getAttribute('data-r').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').indexOf(q) >= 0; li.hidden = !ok; if (ok) n++; });
        g.hidden = n === 0; if (q) g.open = n > 0 && n < 60; hay += n;
      });
      $('#nada').hidden = hay > 0;
    });
  }

  // ---------- cambiar la contraseña ----------
  var fc = $('#f-clave');
  if (fc) {
    fc.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var m = $('#f-clave-msg'), f = fc.elements;
      m.hidden = false; m.className = 'aviso';
      if (f.nueva.value !== f.nueva2.value) { m.className = 'aviso mal'; m.textContent = 'Las dos contraseñas nuevas no coinciden.'; return; }
      api('clave', '', { actual: f.actual.value, nueva: f.nueva.value })
        .then(function () { m.className = 'aviso bien'; m.textContent = 'Contraseña cambiada ✓'; fc.reset(); })
        .catch(function (e) { m.className = 'aviso mal'; m.textContent = e.message; });
    });
  }

  // ---------- editor ----------
  var marco = $('#ed-marco');
  if (!marco) return;
  var estado = $('#ed-estado'), bG = $('#ed-guardar'), bD = $('#ed-descartar'), n = 0;
  var tostada = document.createElement('div'); tostada.id = 'tostada'; document.body.appendChild(tostada);
  var tt = 0;
  function TLC() { try { return marco.contentWindow.TLC; } catch (e) { return null; } }
  window.TLC_BARRA = {
    estado: function (k) {
      n = k; bG.disabled = !k; bD.disabled = !k;
      estado.textContent = k ? 'Cambios sin guardar' : 'Todo guardado'; estado.className = 'ed-estado' + (k ? ' pend' : '');
    },
    aviso: function (t, mal) {
      tostada.textContent = t; tostada.className = 'ver' + (mal ? ' mal' : '');
      clearTimeout(tt); tt = setTimeout(function () { tostada.className = ''; }, mal ? 6000 : 3500);
    },
    listo: function () {
      var t = TLC(); if (!t) return;
      var h = t.huerfanos();
      if (h.length) {
        var b = $('#ed-huerfanos');
        if (!b) { b = document.createElement('button'); b.id = 'ed-huerfanos'; b.type = 'button'; b.className = 'btn aviso-btn'; estado.after(b); b.addEventListener('click', verHuerfanos); }
        b.textContent = '⚠️ ' + h.length + ' sin encajar';
      }
    }
  };
  function verHuerfanos() {
    var t = TLC(); if (!t) return;
    var h = t.huerfanos(), c = $('#ed-modal-cuerpo');
    c.innerHTML = '<h2>Retoques que ya no encajan</h2><p>El texto original de estos apartados ha cambiado con una actualización de la web, así que tu retoque ya no se aplica. '
      + 'Puedes olvidarlo y volver a hacerlo sobre el texto nuevo.</p><ul class="lista-mod"></ul>';
    h.forEach(function (x) {
      var li = document.createElement('li');
      li.innerHTML = '<span><b></b><small></small></span><button class="btn fino" type="button">Olvidar</button>';
      li.querySelector('b').textContent = x.o || '(sin texto)';
      li.querySelector('small').textContent = x.n ? 'Bloques nuevos' : ({ texto: 'Texto cambiado', img: 'Imagen cambiada', quitar: 'Apartado quitado' }[x.t] || '');
      li.querySelector('button').addEventListener('click', function () { t.olvidar(x.id, x.n); li.remove(); window.TLC_BARRA.aviso('Olvidado. Guarda para que se borre del todo.'); });
      c.querySelector('ul').appendChild(li);
    });
    $('#ed-modal').hidden = false;
  }
  $('#ed-modal-cerrar').addEventListener('click', function () { $('#ed-modal').hidden = true; });
  $('#ed-modal').addEventListener('click', function (ev) { if (ev.target.id === 'ed-modal') $('#ed-modal').hidden = true; });

  bG.addEventListener('click', function () {
    var t = TLC(); if (!t) return;
    bG.disabled = true; estado.textContent = 'Guardando…';
    t.guardar().then(function () { window.TLC_BARRA.aviso('Guardado y publicado ✓ Ya se ve en la web.'); marco.contentWindow.location.reload(); })
      .catch(function (e) { bG.disabled = false; window.TLC_BARRA.estado(n); window.TLC_BARRA.aviso(e.message, true); });
  });
  bD.addEventListener('click', function () { var t = TLC(); if (t && confirm('¿Descartar los cambios que no has guardado?')) t.descartar(); });

  function modo(m) {
    $('#m-editar').classList.toggle('on', m === 'editar'); $('#m-navegar').classList.toggle('on', m === 'navegar');
    var t = TLC(); if (t) t.modo(m);
    if (m === 'navegar') window.TLC_BARRA.aviso('Modo navegar: pulsa los enlaces para ir a otra página y editarla.');
  }
  $('#m-editar').addEventListener('click', function () { modo('editar'); });
  $('#m-navegar').addEventListener('click', function () { modo('navegar'); });
  marco.addEventListener('load', function () { $('#m-editar').classList.add('on'); $('#m-navegar').classList.remove('on'); });

  $('#ed-versiones').addEventListener('click', function () {
    var c = $('#ed-modal-cuerpo');
    c.innerHTML = '<h2>Versiones de esta página</h2><p>Cada vez que guardas, la versión anterior se queda aquí (las 30 últimas).</p><p>Cargando…</p>';
    $('#ed-modal').hidden = false;
    api('versiones', '&r=' + encodeURIComponent(A.ruta)).then(function (j) {
      c.innerHTML = '<h2>Versiones de esta página</h2><p>Cada vez que guardas, la versión anterior se queda aquí (las 30 últimas).</p><ul class="lista-mod"></ul>'
        + '<p><button class="btn mal" type="button" id="v-original">Volver a la página original (quitar todos mis cambios)</button></p>';
      var ul = c.querySelector('ul');
      if (!j.versiones.length) ul.innerHTML = '<li><span>Todavía no hay versiones anteriores.</span></li>';
      j.versiones.forEach(function (v) {
        var li = document.createElement('li');
        li.innerHTML = '<span><b></b><small></small></span><button class="btn fino" type="button">Recuperar</button>';
        li.querySelector('b').textContent = v.act ? fmt(v.act) : v.v;
        li.querySelector('small').textContent = v.n + ' cambio' + (v.n === 1 ? '' : 's') + (v.por ? ' · ' + v.por : '');
        li.querySelector('button').addEventListener('click', function () {
          if (!confirm('¿Recuperar esta versión? La actual se guarda también como versión.')) return;
          api('recuperar', '&r=' + encodeURIComponent(A.ruta) + '&v=' + encodeURIComponent(v.v)).then(function () { location.reload(); })
            .catch(function (e) { window.TLC_BARRA.aviso(e.message, true); });
        });
        ul.appendChild(li);
      });
      $('#v-original').addEventListener('click', function () {
        if (!confirm('¿Quitar todos tus cambios de esta página? Se guardan como versión por si quieres recuperarlos.')) return;
        api('original', '&r=' + encodeURIComponent(A.ruta)).then(function () { location.reload(); }).catch(function (e) { window.TLC_BARRA.aviso(e.message, true); });
      });
    }).catch(function (e) { c.innerHTML = '<p class="aviso mal"></p>'; c.querySelector('p').textContent = e.message; });
  });

  function ayuda() {
    $('#ed-modal-cuerpo').innerHTML = '<h2>Cómo se edita tu web</h2><ul class="ayuda">'
      + '<li><b>✏️ Editar</b>: pulsa cualquier texto o imagen de la página y te salen sus botones: <b>Editar texto</b>, <b>Cambiar imagen</b>, <b>Añadir debajo</b> o <b>Quitar</b>.</li>'
      + '<li><b>🧭 Navegar</b>: los enlaces y el menú funcionan como en la web, para ir a la página que quieras cambiar. En modo Editar también puedes usar el botón <b>«Ir al enlace»</b>.</li>'
      + '<li><b>💾 Guardar y publicar</b>: tus cambios salen en la web al momento. Hasta que no lo pulses, nadie los ve.</li>'
      + '<li><b>🕓 Versiones</b>: recupera cómo estaba antes o vuelve a la página original.</li>'
      + '<li>Mientras tengas la sesión abierta, en la web verás un botón rosa <b>«✏️ Editar esta página»</b> abajo a la derecha: te trae aquí con esa página abierta.</li></ul>';
    $('#ed-modal').hidden = false;
    try { localStorage.setItem('tlc-ayuda-vista', '1'); } catch (e) {}
  }
  if ($('#ed-ayuda')) $('#ed-ayuda').addEventListener('click', ayuda);
  try { if (!localStorage.getItem('tlc-ayuda-vista')) setTimeout(ayuda, 600); } catch (e) {}

  addEventListener('beforeunload', function (ev) { var t = TLC(); if (t && t.sucio()) { ev.preventDefault(); ev.returnValue = ''; } });
})();
