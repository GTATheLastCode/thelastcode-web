/* Aviso de cookies propio (22-12-2026). La web no pone cookies al entrar; las de Spotify (radio) solo se ponen si se aceptan aquí.
   La respuesta se guarda un año en este navegador (almacenamiento local, clave «tlc-cookies»). */
(function () {
  if (window.top !== window.self) return;
  var K = 'tlc-cookies', D = document, H = D.documentElement, caja = null, luego = null, foco = null;
  function lee() { try { var j = JSON.parse(localStorage.getItem(K)); return j && j.t > Date.now() - 365 * 864e5 ? j.r : ''; } catch (e) { return memo; } }
  var memo = '';
  function guarda(r) { memo = r; try { localStorage.setItem(K, JSON.stringify({ r: r, t: Date.now() })); } catch (e) {} }
  var css = '.tlc-ck{position:fixed;left:18px;bottom:18px;z-index:3100;box-sizing:border-box;width:min(440px,calc(100vw - 24px));padding:16px 18px;border-radius:16px;background:#1B1446;color:#fff;border:2px solid #FFD45C;box-shadow:0 12px 34px rgba(0,0,0,.45);font-size:15px;line-height:1.4}' +
    '.tlc-ck b{display:block;color:#FFD45C;font-size:17px;margin-bottom:4px}.tlc-ck p{margin:0 0 12px;color:#fff;font-size:15px}.tlc-ck p a{color:#fff;text-decoration:underline}' +
    '.tlc-ck div{display:flex;gap:10px}.tlc-ck button{flex:1;min-height:44px;padding:10px 12px;border-radius:10px;border:0;background:#FFD45C;color:#1B1446;font:inherit;font-weight:700;cursor:pointer}' +
    '.tlc-ck button:focus-visible{outline:3px solid #fff;outline-offset:2px}html.con-ck .avsub{display:none!important}' +
    '@media(max-width:820px){.tlc-ck{left:12px;right:12px;width:auto;bottom:calc(12px + env(safe-area-inset-bottom));padding:14px}html.modo-app .tlc-ck{bottom:calc(84px + env(safe-area-inset-bottom))}}';
  function cierra() { if (caja) caja.remove(); caja = null; H.classList.remove('con-ck'); if (foco && foco.focus) foco.focus({ preventScroll: true }); foco = null; }
  function contesta(r) {
    var f = luego; luego = null; guarda(r); cierra();
    if (r === 'no') { var x = D.getElementById('rd-p-x'), m = D.getElementById('rd-p-marco'); if (x && m && m.firstChild) x.click(); }
    else if (f) f();
  }
  function abre(radio, f) {
    if (caja) caja.remove();
    luego = f || null; foco = f || radio === null ? D.activeElement : null;
    if (!D.getElementById('tlc-ck-css')) { var s = D.createElement('style'); s.id = 'tlc-ck-css'; s.textContent = css; D.head.appendChild(s); }
    caja = D.createElement('section'); caja.className = 'tlc-ck'; caja.setAttribute('aria-label', 'Aviso de cookies');
    caja.innerHTML = (radio ? '<b>🍪 La radio usa Spotify</b><p>Para escucharla aquí, Spotify pone sus cookies en tu navegador. ¿Las aceptas? ' : '<b>🍪 Cookies</b><p>No usamos cookies de publicidad ni para seguirte. Solo la radio necesita las de Spotify, y no se ponen si no las aceptas. ') +
      '<a href="/privacidad.html#cookies">Más información</a></p><div><button type="button" data-r="no">Rechazar</button><button type="button" data-r="si">' + (radio ? 'Aceptar y escuchar' : 'Aceptar') + '</button></div>';
    caja.onclick = function (ev) { var b = ev.target.closest('button'); if (b) contesta(b.dataset.r); };
    D.body.appendChild(caja); H.classList.add('con-ck');
    if (foco) caja.querySelector('button').focus({ preventScroll: true });
  }
  /* Sin un «sí», los botones de la radio no llegan a cargar nada de Spotify: primero preguntan. */
  D.addEventListener('click', function (ev) {
    var b = ev.target.closest && ev.target.closest('.rd-play,.rd-lista li button');
    if (!b || b.disabled || lee() === 'si') return;
    ev.preventDefault(); ev.stopImmediatePropagation(); abre(true, function () { b.click(); });
  }, true);
  function inicio() {
    var p = D.querySelector('.pie-legal-fila');
    if (p) { var a = D.createElement('a'); a.href = '/privacidad.html#cookies'; a.textContent = 'Cookies'; a.onclick = function (ev) { ev.preventDefault(); abre(null); }; p.appendChild(a); }
    D.querySelectorAll('[data-cookies]').forEach(function (x) { x.onclick = function () { abre(null); }; });
    if (!lee()) abre(false);
  }
  if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', inicio); else inicio();
})();
