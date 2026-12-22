/* Contador de visitas propio (22-12-2026). Sin cookies ni identificadores: manda qué página se abre, de qué tipo de sitio se llega y si es móvil u ordenador. */
(function () {
  var n = navigator, l = location;
  if (!/^(www\.)?gtalastcode\.com$/.test(l.hostname) || /^\/(admin|api)\//.test(l.pathname) || /(^|;\s*)tlc_ed=1/.test(document.cookie) || n.webdriver || !n.sendBeacon) return;
  function origen() {
    var h = ''; try { h = document.referrer ? new URL(document.referrer).hostname.toLowerCase() : ''; } catch (e) {}
    if (!h) return 'directo';
    if (/(^|\.)gtalastcode\.com$/.test(h)) return 'dentro';
    var L = [['ia', /(^|\.)(chatgpt|openai|perplexity|claude|copilot\.microsoft|gemini\.google)\.(com|ai)$/], ['google', /(^|\.)google\.[a-z.]+$|googlequicksearchbox/], ['buscadores', /(^|\.)(bing|duckduckgo|yahoo|ecosia|qwant|yandex|brave)\./],
      ['youtube', /(^|\.)(youtube\.com|youtu\.be)$/], ['tiktok', /(^|\.)tiktok\.com$/], ['instagram', /(^|\.)instagram\.com$/], ['facebook', /(^|\.)(facebook|fb)\.com$/], ['x', /(^|\.)(x|twitter)\.com$|^t\.co$/]];
    for (var i = 0; i < L.length; i++) if (L[i][1].test(h)) return L[i][0];
    return 'otras';
  }
  function cuenta() {
    var t = ''; try { t = performance.getEntriesByType('navigation')[0].type; } catch (e) {}
    if (t === 'reload') return;
    n.sendBeacon('/api/visitas.php', JSON.stringify({ r: l.pathname, o: t === 'back_forward' ? 'dentro' : origen(), m: matchMedia('(max-width:820px)').matches ? 1 : 0 }));
  }
  if (document.prerendering) document.addEventListener('prerenderingchange', cuenta, { once: true }); else cuenta();
})();
