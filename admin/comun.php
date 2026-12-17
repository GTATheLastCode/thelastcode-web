<?php
// comun.php · núcleo de la web de administración de GTA The Last Code (15-12-2026).
// Sesión con usuario y contraseña, carpeta de datos fuera de la web pública y el lector que localiza en cada página
// los textos e imágenes que se pueden editar. Lo copia web.py a web/admin/. No se abre directamente.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'comun.php') { http_response_code(404); exit; }

// Código de instalación (solo su huella; el código lo tiene el dueño en su ordenador). Sirve una única vez para crear el usuario.
const INSTALACION = 'bf46bcf6508a75cdbaf56e1c604ece663cb994bd4d9d9e5e190828f621cef75a';
const MAX_INTENTOS = 5, VENTANA_INTENTOS = 900, SESION_INACTIVA = 14400;

define('WEB', dirname(__DIR__));
@ini_set('pcre.backtrack_limit', '10000000');   // carpeta pública de la web (donde está index.html)

// Etiquetas que se pueden editar. Las «hoja» solo cuentan si dentro no tienen otras etiquetas.
const ETIQ_BLOQUE = ['h1', 'h2', 'h3', 'h4', 'h5', 'p', 'li', 'td', 'th', 'figcaption', 'summary', 'dt', 'dd', 'blockquote'];
const ETIQ_HOJA = ['span', 'a', 'b', 'strong', 'small', 'em', 'label', 'button'];
const ETIQ_ANADIR = ['h1', 'h2', 'h3', 'h4', 'h5', 'p', 'li', 'figcaption', 'blockquote', 'dd', 'img'];

function datos_dir() {
    static $d = null;
    if ($d !== null) return $d;
    // 16-12-2026 · dominio gtalastcode.com: si la web está en la raíz de su dominio (…/domains/gtalastcode.com/public_html) y en la
    // misma cuenta sigue la carpeta de datos de thelastcode.mesatec.es, se usa esa: mismo usuario, mismos cambios y versiones.
    // 17-12-2026 · primero la carpeta de datos del propio dominio (…/domains/gtalastcode.com/datos-thelastcode), para no depender de mesatec.es
    $propio = dirname(__DIR__, 2) . '/datos-thelastcode/admin';
    if (basename(dirname(__DIR__)) === 'public_html' && is_dir($propio) && is_writable($propio)) return $d = $propio;
    $comun = dirname(__DIR__, 3) . '/mesatec.es/datos-thelastcode/admin';
    if (basename(dirname(__DIR__)) === 'public_html' && is_dir($comun) && is_writable($comun)) return $d = $comun;
    $fuera = dirname(__DIR__, 3) . '/datos-thelastcode/admin';
    if ((is_dir($fuera) || @mkdir($fuera, 0700, true)) && is_writable($fuera)) return $d = $fuera;
    $dentro = __DIR__ . '/.datos';
    if (!is_dir($dentro)) @mkdir($dentro, 0700, true);
    if (!is_file($dentro . '/.htaccess')) @file_put_contents($dentro . '/.htaccess', "Require all denied\n");
    return $d = $dentro;
}

function leer_json($f, $def = []) {
    if (!is_file($f)) return $def;
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? $j : $def;
}

function escribir_json($f, $v) {
    $dir = dirname($f);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $tmp = $f . '.tmp' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX) === false) return false;
    return @rename($tmp, $f);
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }

// ---------- sesión ----------
function es_https() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

function iniciar_sesion() {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('tlc_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/admin/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Strict']);
    $dir = datos_dir() . '/sesiones';
    if ((is_dir($dir) || @mkdir($dir, 0700, true)) && is_writable($dir)) session_save_path($dir);
    session_start();
    if (!empty($_SESSION['usuario']) && (time() - (int)($_SESSION['t'] ?? 0)) > SESION_INACTIVA) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (!empty($_SESSION['usuario'])) $_SESSION['t'] = time();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
}

function usuario() { iniciar_sesion(); return $_SESSION['usuario'] ?? null; }

// marca para que la web pública enseñe el botón «Editar esta página» (no da acceso a nada: editar sigue pidiendo la sesión)
function marca_editor($si) {
    if (headers_sent()) return;
    setcookie('tlc_ed', $si ? '1' : '', ['expires' => $si ? 0 : time() - 3600, 'path' => '/', 'secure' => es_https(), 'httponly' => false, 'samesite' => 'Lax']);
}

// título de una página de la web (con caché por fecha del archivo)
function titulo_pagina($r) {
    static $cache = null, $cambio = false;
    if ($cache === null) $cache = leer_json(datos_dir() . '/titulos.json', []);
    if ($r === null) { if ($cambio) escribir_json(datos_dir() . '/titulos.json', $cache); return ''; }
    $f = WEB . '/' . $r;
    $mt = (int)@filemtime($f);
    if (isset($cache[$r]) && $cache[$r][0] === $mt) return $cache[$r][1];
    $t = '';
    $h = @file_get_contents($f, false, null, 0, 12000);
    if ($h && preg_match('#<title[^>]*>(.*?)</title>#is', $h, $m)) {
        $t = trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $t = trim(preg_replace('#\s*[|·–—-]\s*(GTA )?The Last Code\s*$#iu', '', $t));
    }
    if ($t === '') $t = '/' . $r;
    $cache[$r] = [$mt, $t];
    $cambio = true;
    return $t;
}
function csrf() { iniciar_sesion(); return $_SESSION['csrf']; }
function csrf_ok($t) { iniciar_sesion(); return is_string($t) && hash_equals($_SESSION['csrf'], $t); }

function usuarios() { return leer_json(datos_dir() . '/usuarios.json', []); }
function hay_usuario() { return count(usuarios()) > 0; }

// intentos fallidos por IP (huella, no la IP en claro), para frenar a quien pruebe contraseñas
function ip_huella() { return substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|tlc'), 0, 20); }
function bloqueado() {
    $f = datos_dir() . '/intentos.json';
    $j = leer_json($f, []);
    $l = array_filter($j[ip_huella()] ?? [], function ($t) { return $t > time() - VENTANA_INTENTOS; });
    return count($l) >= MAX_INTENTOS;
}
function apuntar_fallo() {
    $f = datos_dir() . '/intentos.json';
    $j = leer_json($f, []);
    foreach ($j as $k => $l) {
        $j[$k] = array_values(array_filter($l, function ($t) { return $t > time() - VENTANA_INTENTOS; }));
        if (!$j[$k]) unset($j[$k]);
    }
    $j[ip_huella()][] = time();
    escribir_json($f, $j);
}
function limpiar_fallos() {
    $f = datos_dir() . '/intentos.json';
    $j = leer_json($f, []);
    unset($j[ip_huella()]);
    escribir_json($f, $j);
}

function entrar($u, $p) {
    $us = usuarios();
    $u = trim((string)$u);
    if ($u === '' || !isset($us[$u]) || !password_verify((string)$p, $us[$u]['hash'])) return false;
    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['usuario'] = $u;
    $_SESSION['t'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
    marca_editor(true);
    return true;
}

function salir() {
    iniciar_sesion();
    $_SESSION = [];
    session_regenerate_id(true);
    session_destroy();
    marca_editor(false);
}

// ---------- rutas de páginas ----------
function ruta_ok($r) {
    $r = ltrim(str_replace('\\', '/', (string)$r), '/');
    $r = preg_replace('#\?.*$#', '', $r);
    if ($r === '' || substr($r, -1) === '/') $r .= 'index.html';
    if (strpos($r, '..') !== false || strpos($r, '//') !== false) return null;
    if (!preg_match('#^[a-zA-Z0-9][a-zA-Z0-9/_.\-]*\.html$#', $r)) return null;
    if (strpos($r, 'admin/') === 0) return null;
    if (!is_file(WEB . '/' . $r)) return null;
    return $r;
}

function archivo_cambios($r) { return datos_dir() . '/paginas/' . md5($r) . '.json'; }
function cargar_cambios($r) {
    $j = leer_json(archivo_cambios($r), []);
    return ['ruta' => $r, 'cambios' => (array)($j['cambios'] ?? []), 'nuevos' => (array)($j['nuevos'] ?? []), 'act' => (int)($j['act'] ?? 0),
        'por' => (string)($j['por'] ?? '')];
}

// ---------- lector de la página ----------
// Devuelve los elementos editables con su posición en el HTML. El identificador sale de la etiqueta y de su texto (o de la
// imagen), así que se mantiene aunque la web se vuelva a generar, mientras ese texto no cambie.
function tapar($html) {
    // tapa (con espacios, mismo largo) lo que no se edita: cabecera, scripts, estilos, svg, comentarios
    $t = $html;
    $b = stripos($t, '<body');
    if ($b === false) $b = 0;
    $t = str_repeat(' ', $b) . substr($t, $b);
    // paso a paso (sin expresiones con «.*?», que fallan en PHP con scripts muy largos) y uniendo los trozos una sola vez
    $partes = [];
    $ult = 0;
    $pos = $b;
    $n = strlen($t);
    while ($pos < $n && preg_match('#<(script|style|svg|noscript|template|textarea)(?=[\s>/])|<!--#i', $t, $m, PREG_OFFSET_CAPTURE, $pos)) {
        $ini = $m[0][1];
        if ($m[0][0] === '<!--') {
            $f = strpos($t, '-->', $ini + 4);
            $fin = $f === false ? $n : $f + 3;
        } elseif (preg_match('#</' . strtolower($m[1][0]) . '\s*>#i', $t, $mc, PREG_OFFSET_CAPTURE, $ini + 1)) {
            $fin = $mc[0][1] + strlen($mc[0][0]);
        } else {
            $fin = $n;
        }
        $partes[] = substr($t, $ult, $ini - $ult);
        $partes[] = str_repeat(' ', $fin - $ini);
        $ult = $pos = $fin;
    }
    $partes[] = (string)substr($t, $ult);
    $t = implode('', $partes);
    return $t;
}

function texto_de($h) {
    $t = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string)preg_replace('/\s+/u', ' ', $t));
}

function atributo($tag, $nombre) {
    if (preg_match('#\s' . $nombre . '\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', $tag, $m)) {
        $v = $m[2] !== '' ? $m[2] : (($m[3] ?? '') !== '' ? $m[3] : ($m[4] ?? ''));
        return html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function editables($html) {
    $t = tapar($html);
    $todas = array_merge(ETIQ_BLOQUE, ETIQ_HOJA, ['img']);
    $re = '#<(' . implode('|', $todas) . ')(?=[\s>/])[^>]*>#i';
    if (!preg_match_all($re, $t, $m, PREG_OFFSET_CAPTURE)) return [];
    $out = [];
    $vistos = [];
    $previa = '';
    foreach ($m[0] as $i => $mt) {
        $abre = $mt[0];
        $ini = $mt[1];
        $tag = strtolower($m[1][$i][0]);
        $fin_abre = $ini + strlen($abre);
        if (strpos($abre, 'data-noeditar') !== false) continue;
        if ($tag === 'img') {
            $src = atributo($abre, 'src');
            if ($src === '') continue;
            $clave = $src;
            $el = ['tag' => 'img', 'ini' => $ini, 'fin_abre' => $fin_abre, 'ini_in' => $fin_abre, 'fin_in' => $fin_abre, 'fin' => $fin_abre,
                'texto' => atributo($abre, 'alt'), 'src' => $src];
        } else {
            // busca su cierre contando las que se abren dentro con la misma etiqueta
            $prof = 1;
            $pos = $fin_abre;
            $cierre = -1;
            $re2 = '#<(/?)' . $tag . '(?=[\s>/])[^>]*>#i';
            while (preg_match($re2, $t, $mm, PREG_OFFSET_CAPTURE, $pos)) {
                $pos = $mm[0][1] + strlen($mm[0][0]);
                if ($mm[1][0] === '/') {
                    $prof--;
                    if ($prof === 0) { $cierre = $mm[0][1]; break; }
                } else {
                    $prof++;
                }
            }
            if ($cierre < 0) continue;
            $inner = substr($html, $fin_abre, $cierre - $fin_abre);
            if (in_array($tag, ETIQ_HOJA, true) && strpos($inner, '<') !== false) continue;
            $txt = texto_de($inner);
            if ($txt === '') continue;
            $clave = $txt;
            $el = ['tag' => $tag, 'ini' => $ini, 'fin_abre' => $fin_abre, 'ini_in' => $fin_abre, 'fin_in' => $cierre,
                'fin' => $pos, 'texto' => $txt];
        }
        // textos repetidos (botones, etiquetas…): se distinguen por el texto que llevan justo antes, no solo por su orden
        $id = substr(md5($tag . '|' . $clave), 0, 10);
        if (isset($vistos[$id])) $id = substr(md5($tag . '|' . $clave . '|' . $previa), 0, 10);
        $vistos[$id] = ($vistos[$id] ?? 0) + 1;
        if ($vistos[$id] > 1) $id .= '_' . $vistos[$id];
        $previa = $clave;
        $el['id'] = $id;
        $out[$id] = $el;
    }
    return $out;
}

// ---------- limpieza de lo que escribe el editor ----------
function limpiar_html($h) {
    $h = (string)$h;
    $h = preg_replace('#<(script|style|iframe|object|embed)\b.*?</\1\s*>#is', '', $h);
    $h = strip_tags($h, '<b><strong><i><em><u><br><a>');
    $h = preg_replace_callback('#<(/?)(b|strong|i|em|u|br|a)\b([^>]*)>#i', function ($m) {
        $tag = strtolower($m[2]);
        if ($m[1] === '/') return $tag === 'br' ? '' : "</$tag>";
        if ($tag === 'a') {
            $u = trim(atributo(' ' . $m[3], 'href'));
            if ($u === '' || preg_match('#^\s*(javascript|data|vbscript):#i', $u)) return '<a>';
            if (!preg_match('#^(https?://|/|\#|mailto:|[a-zA-Z0-9_.\-/]+(\.html)?(\#.*)?$)#', $u)) return '<a>';
            $ext = preg_match('#^https?://#i', $u) ? ' target="_blank" rel="noopener"' : '';
            return '<a href="' . e($u) . '"' . $ext . '>';
        }
        return "<$tag>";
    }, $h);
    if (function_exists('mb_substr')) $h = mb_substr($h, 0, 20000, 'UTF-8');
    return trim($h);
}

function limpiar_texto($s, $max = 300) {
    $s = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$s)));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

function src_ok($s) {
    $s = trim((string)$s);
    if (preg_match('#^/subidas/[a-zA-Z0-9/_.\-]+\.(webp|jpe?g|png|gif)$#', $s)) return $s;
    if (preg_match('#^(\.\./|/)?[a-zA-Z0-9][a-zA-Z0-9/_.\-]*\.(webp|jpe?g|png|gif|svg)$#', $s) && strpos($s, '..', 3) === false) return $s;
    return '';
}

// ---------- aplicar los cambios a una página ----------
function img_tag($orig, $c, $marca) {
    $alt = isset($c['alt']) ? $c['alt'] : atributo($orig, 'alt');
    $cls = atributo($orig, 'class');
    $id = atributo($orig, 'id');
    $lazy = atributo($orig, 'loading');
    $t = '<img src="' . e($c['src']) . '" alt="' . e($alt) . '"';
    if ($cls !== '') $t .= ' class="' . e($cls) . '"';
    if ($id !== '') $t .= ' id="' . e($id) . '"';
    if ($lazy !== '') $t .= ' loading="' . e($lazy) . '"';
    if (!empty($c['w']) && !empty($c['h'])) $t .= ' width="' . (int)$c['w'] . '" height="' . (int)$c['h'] . '"';
    return $t . $marca . '>';
}

function bloque_nuevo($b, $ancla_tag, $editar) {
    $id = preg_replace('/[^a-z0-9]/', '', (string)($b['id'] ?? ''));
    $m = $editar ? ' data-a="' . e($id) . '"' : '';
    $tipo = $b['tipo'] ?? 'p';
    if ($tipo === 'img') {
        $src = src_ok($b['src'] ?? '');
        if ($src === '') return '';
        $wh = (!empty($b['w']) && !empty($b['h'])) ? ' width="' . (int)$b['w'] . '" height="' . (int)$b['h'] . '"' : '';
        $img = '<img src="' . e($src) . '" alt="' . e($b['alt'] ?? '') . '" loading="lazy"' . $wh . ' style="max-width:100%;height:auto;border-radius:14px">';
        if ($ancla_tag === 'li') return '<li' . $m . '>' . $img . '</li>';
        return '<figure class="tlc-figura"' . $m . ' style="margin:18px 0">' . $img . '</figure>';
    }
    $h = limpiar_html($b['h'] ?? '');
    if ($h === '') return '';
    if ($ancla_tag === 'li') return '<li' . $m . '>' . $h . '</li>';
    if (!in_array($tipo, ['p', 'h2', 'h3'], true)) $tipo = 'p';
    return '<' . $tipo . $m . '>' . $h . '</' . $tipo . '>';
}

// $editar: además marca cada elemento con data-e para que el editor sepa cuál es cuál
function aplicar($html, $datos, $editar = false) {
    $cambios = $datos['cambios'] ?? [];
    $nuevos = $datos['nuevos'] ?? [];
    if (!$editar && !$cambios && !$nuevos) return $html;
    $els = editables($html);
    $ops = [];   // [inicio, fin, texto]
    foreach ($els as $id => $el) {
        $c = $cambios[$id] ?? null;
        $marca = $editar ? ' data-e="' . $id . '"' . ($c ? ' data-cambiado="1"' : '') : '';
        if ($c && ($c['t'] ?? '') === 'quitar') {
            if ($editar) {
                $p = $el['fin_abre'] - 1;
                if (substr($html, $p - 1, 1) === '/') $p--;
                $ops[] = [$p, null, $marca . ' data-quitado="1"'];
            } else {
                $ops[] = [$el['ini'], $el['fin'], ''];
                continue;
            }
        } elseif ($c && ($c['t'] ?? '') === 'img' && $el['tag'] === 'img' && src_ok($c['src'] ?? '') !== '') {
            $ops[] = [$el['ini'], $el['fin_abre'], img_tag(substr($html, $el['ini'], $el['fin_abre'] - $el['ini']), $c, $marca)];
        } else {
            if ($editar) {
                $p = $el['fin_abre'] - 1;
                if (substr($html, $p - 1, 1) === '/') $p--;
                $ops[] = [$p, null, $marca];
            }
            if ($c && ($c['t'] ?? '') === 'texto' && $el['tag'] !== 'img') {
                $ops[] = [$el['ini_in'], $el['fin_in'], limpiar_html($c['h'] ?? '')];
            }
        }
        if (!empty($nuevos[$id]) && is_array($nuevos[$id])) {
            $ins = '';
            foreach ($nuevos[$id] as $b) $ins .= bloque_nuevo($b, $el['tag'], $editar);
            if ($ins !== '') $ops[] = [$el['fin'], null, $ins];
        }
    }
    // quitar las operaciones que caen dentro de otra que ya sustituye ese trozo
    usort($ops, function ($a, $b) {
        if ($a[0] !== $b[0]) return $a[0] - $b[0];
        $la = $a[1] === null ? -1 : $a[1];
        $lb = $b[1] === null ? -1 : $b[1];
        return $lb - $la;
    });
    $buenas = [];
    $rangos = [];
    foreach ($ops as $o) {
        $dentro = false;
        foreach ($rangos as $r) {
            if ($o[1] === null ? ($o[0] > $r[0] && $o[0] < $r[1]) : ($o[0] >= $r[0] && $o[1] <= $r[1])) { $dentro = true; break; }
        }
        if ($dentro) continue;
        $buenas[] = $o;
        if ($o[1] !== null && $o[1] > $o[0]) $rangos[] = [$o[0], $o[1]];
    }
    // montar la página por trozos de una sola vez; en la misma posición, primero lo que se inserta y luego la sustitución
    usort($buenas, function ($a, $b) {
        if ($a[0] !== $b[0]) return $a[0] - $b[0];
        return ($a[1] === null ? 0 : 1) - ($b[1] === null ? 0 : 1);
    });
    $trozos = [];
    $cur = 0;
    foreach ($buenas as $o) {
        if ($o[0] < $cur) continue;
        $trozos[] = substr($html, $cur, $o[0] - $cur);
        $trozos[] = $o[2];
        $cur = $o[1] === null ? $o[0] : $o[1];
    }
    $trozos[] = (string)substr($html, $cur);
    $html = implode('', $trozos);
    return $html;
}

function cabeceras_admin() {
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
}
