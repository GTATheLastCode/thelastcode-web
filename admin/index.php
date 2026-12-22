<?php
// index.php · web de administración de GTA The Last Code (15-12-2026).
// La primera vez: crear el usuario con el código de instalación. Después: entrar, lista de páginas y editor visual.
require __DIR__ . '/comun.php';
cabeceras_admin();
iniciar_sesion();
header("Content-Security-Policy: frame-ancestors 'self'");

$p = $_GET['p'] ?? '';
$msg = '';
$ok = '';

function pintar($titulo, $cuerpo, $clase = '') {
    $v = (int)@filemtime(__DIR__ . '/admin.css');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>' . e($titulo) . ' · Administración</title>'
        . '<link rel="icon" href="/app-icono-192.png"><link rel="stylesheet" href="/admin/admin.css?v=' . $v . '"></head><body class="' . e($clase) . '">'
        . $cuerpo . '</body></html>';
    exit;
}

function caja_form($titulo, $sub, $campos, $boton, $msg, $ok = '') {
    return '<main class="acceso"><form method="post" class="caja" autocomplete="on"><img src="/logo.png" alt="" class="logo">'
        . '<h1>' . e($titulo) . '</h1><p class="sub">' . $sub . '</p>'
        . ($msg ? '<p class="aviso mal">' . e($msg) . '</p>' : '') . ($ok ? '<p class="aviso bien">' . e($ok) . '</p>' : '')
        . '<input type="hidden" name="csrf" value="' . e(csrf()) . '">' . $campos
        . '<button type="submit" class="btn primario ancho">' . e($boton) . '</button></form></main>';
}

// ---------- primera vez: crear el usuario ----------
if (!hay_usuario()) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok($_POST['csrf'] ?? '')) $msg = 'La página ha caducado. Vuelve a intentarlo.';
        elseif (bloqueado()) $msg = 'Demasiados intentos. Espera 15 minutos.';
        else {
            $cod = strtoupper(trim((string)($_POST['codigo'] ?? '')));
            $u = trim((string)($_POST['usuario'] ?? ''));
            $c1 = (string)($_POST['clave'] ?? '');
            $c2 = (string)($_POST['clave2'] ?? '');
            if (!hash_equals(INSTALACION, hash('sha256', $cod))) { apuntar_fallo(); $msg = 'El código de instalación no es correcto.'; }
            elseif (!preg_match('/^[a-zA-Z0-9._\-]{3,30}$/', $u)) $msg = 'El usuario debe tener de 3 a 30 letras o números, sin espacios.';
            elseif (strlen($c1) < 10) $msg = 'La contraseña debe tener al menos 10 caracteres.';
            elseif ($c1 !== $c2) $msg = 'Las dos contraseñas no coinciden.';
            elseif (hay_usuario()) $msg = 'Ya hay un usuario creado.';
            else {
                $us = [$u => ['hash' => password_hash($c1, PASSWORD_DEFAULT), 'creado' => time()]];
                if (escribir_json(datos_dir() . '/usuarios.json', $us)) {
                    limpiar_fallos();
                    entrar($u, $c1);
                    header('Location: /admin/?p=editar&r=index.html&bienvenida=1');
                    exit;
                }
                $msg = 'No se ha podido guardar el usuario en el servidor.';
            }
        }
    }
    pintar('Crear tu usuario', caja_form('Crea tu usuario', 'Es la primera vez que entras. Escribe el <b>código de instalación</b> que tienes en tu ordenador y elige tu usuario y contraseña.',
        '<label>Código de instalación<input name="codigo" required autocomplete="off" placeholder="XXXXX-XXXXX-XXXXX-XXXXX-XXXXX"></label>'
        . '<label>Usuario<input name="usuario" required autocomplete="username" value="' . e($_POST['usuario'] ?? '') . '"></label>'
        . '<label>Contraseña (mínimo 10 caracteres)<input type="password" name="clave" required minlength="10" autocomplete="new-password"></label>'
        . '<label>Repite la contraseña<input type="password" name="clave2" required minlength="10" autocomplete="new-password"></label>',
        'Crear usuario y entrar', $msg), 'fondo');
}

// ---------- salir ----------
if ($p === 'salir') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && csrf_ok($_POST['csrf'] ?? '')) salir();
    header('Location: /admin/');
    exit;
}

// ---------- entrar ----------
if (!usuario()) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (!csrf_ok($_POST['csrf'] ?? '')) $msg = 'La página ha caducado. Vuelve a intentarlo.';
        elseif (bloqueado()) $msg = 'Demasiados intentos fallidos. Espera 15 minutos.';
        elseif (entrar($_POST['usuario'] ?? '', $_POST['clave'] ?? '')) {
            limpiar_fallos();
            $vol = ruta_ok($_GET['volver'] ?? '');
            header('Location: /admin/?p=editar&r=' . rawurlencode($vol ?: 'index.html'));
            exit;
        } else {
            apuntar_fallo();
            usleep(600000);
            $msg = 'Usuario o contraseña incorrectos.';
        }
    }
    pintar('Entrar', caja_form('Administración', 'Entra para editar los textos e imágenes de la web.',
        '<label>Usuario<input name="usuario" required autocomplete="username" autofocus value="' . e($_POST['usuario'] ?? '') . '"></label>'
        . '<label>Contraseña<input type="password" name="clave" required autocomplete="current-password"></label>', 'Entrar', $msg), 'fondo');
}

// ---------- ya dentro ----------
$yo = usuario();
if (empty($_COOKIE['tlc_ed'])) marca_editor(true);
if ($p === '') { header('Location: /admin/?p=editar&r=index.html'); exit; }
$barra_salir = '<form method="post" action="/admin/?p=salir" class="salir"><input type="hidden" name="csrf" value="' . e(csrf()) . '">'
    . '<button class="btn fino" type="submit">Salir</button></form>';

// editor de una página
if ($p === 'editar') {
    $r = ruta_ok($_GET['r'] ?? '');
    if ($r === null) { header('Location: /admin/?p=paginas'); exit; }
    $cuerpo = '<header class="ed-barra">'
        . '<a class="btn fino" href="/admin/?p=editar&amp;r=index.html" title="Ir a la portada">🏠<span class="txt"> Portada</span></a>'
        . '<a class="btn fino" href="/admin/?p=paginas" id="ed-volver" title="Lista de todas las páginas y tu cuenta">📋<span class="txt"> Páginas</span></a>'
        . '<a class="btn fino" href="/admin/visitas.php" title="Cuánta gente entra en la web">📊<span class="txt"> Visitas</span></a>'
        . '<div class="ed-ruta" title="/' . e($r) . '"><small>Editando</small><b>' . e(titulo_pagina($r)) . '</b></div>'
        . '<div class="segm" role="group" aria-label="Modo"><button id="m-editar" class="on" type="button">✏️ Editar</button><button id="m-navegar" type="button">🧭 Navegar</button></div>'
        . '<span id="ed-estado" class="ed-estado">Sin cambios</span>'
        . '<button class="btn fino" id="ed-ayuda" type="button" title="Cómo se edita">❓</button>'
        . '<button class="btn fino" id="ed-versiones" type="button" title="Versiones guardadas de esta página">🕓<span class="txt"> Versiones</span></button>'
        . '<a class="btn fino" href="/' . e($r) . '" target="_blank" rel="noopener" title="Abrir la página publicada">👁️<span class="txt"> Ver en la web</span></a>'
        . '<button class="btn" id="ed-descartar" type="button" disabled>Descartar</button>'
        . '<button class="btn primario" id="ed-guardar" type="button" disabled>💾 Guardar y publicar</button>'
        . '</header>'
        . '<iframe id="ed-marco" title="Página en edición" src="/admin/servir.php?editar=1&amp;r=' . e(rawurlencode($r)) . '"></iframe>'
        . '<div id="ed-modal" class="modal" hidden><div class="modal-caja"><div id="ed-modal-cuerpo"></div><p class="der"><button class="btn" type="button" id="ed-modal-cerrar">Cerrar</button></p></div></div>'
        . '<script>window.TLC_ADMIN=' . json_encode(['ruta' => $r, 'csrf' => csrf()], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ';</script>'
        . '<script src="/admin/admin.js?v=' . (int)@filemtime(__DIR__ . '/admin.js') . '"></script>';
    pintar('Editar /' . $r, $cuerpo, 'editor');
}

// cuenta: cambiar la contraseña
if ($p === 'cuenta') {
    $cuerpo = '<header class="top"><a href="/admin/" class="marca"><img src="/logo.png" alt=""> Administración</a><nav><a href="/admin/">Editar la web</a><a href="/admin/?p=paginas">Páginas</a>'
        . '<a href="/admin/visitas.php">Visitas</a><a href="/admin/?p=cuenta" class="on">Mi cuenta</a></nav>' . $barra_salir . '</header>'
        . '<main class="envol estrecho"><h1>Mi cuenta</h1><p>Has entrado como <b>' . e($yo) . '</b>.</p>'
        . '<form id="f-clave" class="caja plana"><h2>Cambiar la contraseña</h2>'
        . '<label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>'
        . '<label>Contraseña nueva (mínimo 10 caracteres)<input type="password" name="nueva" required minlength="10" autocomplete="new-password"></label>'
        . '<label>Repite la nueva<input type="password" name="nueva2" required minlength="10" autocomplete="new-password"></label>'
        . '<p class="aviso" id="f-clave-msg" hidden></p><button class="btn primario" type="submit">Cambiar contraseña</button></form></main>'
        . '<script>window.TLC_ADMIN=' . json_encode(['csrf' => csrf()], JSON_HEX_TAG) . ';</script>'
        . '<script src="/admin/admin.js?v=' . (int)@filemtime(__DIR__ . '/admin.js') . '"></script>';
    pintar('Mi cuenta', $cuerpo);
}

// ---------- escritorio: lista de páginas ----------
$titulos = [];
$paginas = [];
$sm = @file_get_contents(WEB . '/sitemap.xml');
if ($sm && preg_match_all('#<loc>https?://[^/]+/([^<]*)</loc>#', $sm, $mm)) {
    foreach ($mm[1] as $u) {
        $r = ruta_ok(html_entity_decode($u));
        if ($r) $paginas[$r] = true;
    }
}
foreach (['index.html', 'videos.html', 'shorts.html', 'radio.html', 'privacidad.html', 'condiciones.html', 'app.html'] as $x) if (is_file(WEB . '/' . $x)) $paginas[$x] = true;
$paginas = array_keys($paginas);

// páginas con cambios
$con = [];
foreach (glob(datos_dir() . '/paginas/*.json') ?: [] as $f) {
    $j = leer_json($f, []);
    if (empty($j['ruta'])) continue;
    $n = count((array)($j['cambios'] ?? [])) + array_sum(array_map('count', (array)($j['nuevos'] ?? [])));
    $con[$j['ruta']] = ['n' => $n, 'act' => (int)($j['act'] ?? 0), 'por' => (string)($j['por'] ?? '')];
}
uasort($con, function ($a, $b) { return $b['act'] - $a['act']; });
// 16-12-2026: en una carpeta de la web nueva (otro dominio) faltan las marcas «.r» que hacen que se vean los cambios: se ponen aquí.
foreach ($con as $r => $c) if ($c['n'] > 0 && ruta_ok($r) && !is_file(WEB . '/' . $r . '.r')) @file_put_contents(WEB . '/' . $r . '.r', '');

function seccion_de($r) {
    $d = strpos($r, '/') !== false ? explode('/', $r)[0] : '';
    $nombres = ['' => 'Páginas sueltas', 'guia' => 'Guía 100 %', 'guias' => 'Guías', 'personajes' => 'Personajes', 'lugares' => 'Lugares', 'atracos' => 'Atracos',
        'desafios' => 'Desafíos', 'actividades' => 'Actividades', 'cartas' => 'Cartas', 'trucos' => 'Trucos', 'misiones' => 'Misiones', 'noticias' => 'Noticias',
        'vehiculos' => 'Vehículos', 'armas' => 'Armas', 'fauna' => 'Fauna', 'secretos' => 'Easter eggs', 'categorias' => 'Categorías', 'codice' => 'Códice', 'golpes' => 'Golpes'];
    return $nombres[$d] ?? ucfirst($d);
}

$grupos = [];
foreach ($paginas as $r) $grupos[seccion_de($r)][] = $r;
ksort($grupos);
if (isset($grupos['Páginas sueltas'])) { $s = $grupos['Páginas sueltas']; unset($grupos['Páginas sueltas']); $grupos = ['Páginas sueltas' => $s] + $grupos; }

$lista_con = '';
foreach ($con as $r => $c) {
    if (!ruta_ok($r)) continue;
    $lista_con .= '<li><a href="/admin/?p=editar&amp;r=' . e(rawurlencode($r)) . '"><b>' . e(titulo_pagina($r)) . '</b><small>' . (int)$c['n'] . ' cambio' . ($c['n'] == 1 ? '' : 's')
        . ' · ' . e(date('d/m/Y H:i', $c['act'])) . ($c['por'] ? ' · ' . e($c['por']) : '') . '</small></a></li>';
}
$secs = '';
foreach ($grupos as $g => $rs) {
    sort($rs);
    $secs .= '<details class="grupo"' . (count($grupos) < 4 ? ' open' : '') . '><summary>' . e($g) . ' <small>' . count($rs) . '</small></summary><ul class="pags">';
    foreach ($rs as $r) {
        $tt = titulo_pagina($r);
        $secs .= '<li data-r="' . e(mb_strtolower($tt . ' ' . $r, 'UTF-8')) . '"><a href="/admin/?p=editar&amp;r=' . e(rawurlencode($r)) . '" title="/' . e($r) . '">' . e($tt) . '</a>'
            . (isset($con[$r]) ? '<span class="chip">' . (int)$con[$r]['n'] . ' cambios</span>' : '') . '</li>';
    }
    $secs .= '</ul></details>';
}

titulo_pagina(null);
$cuerpo = '<header class="top"><a href="/admin/" class="marca"><img src="/logo.png" alt=""> Administración</a><nav><a href="/admin/">Editar la web</a><a href="/admin/?p=paginas" class="on">Páginas</a>'
    . '<a href="/admin/visitas.php">Visitas</a><a href="/admin/?p=cuenta">Mi cuenta</a><a href="/" target="_blank" rel="noopener">Ver la web ↗</a></nav>' . $barra_salir . '</header>'
    . '<main class="envol"><section class="hola"><h1>Hola, ' . e($yo) . ' 👋</h1>'
    . '<p>Elige una página, pulsa sobre cualquier <b>texto</b> o <b>imagen</b> para cambiarlo, o añade párrafos, títulos e imágenes nuevos. '
    . 'Al pulsar <b>«Guardar y publicar»</b> el cambio sale en la web al momento.</p>'
    . '<p class="nota">Tus cambios se guardan aparte y se vuelven a aplicar cada vez que la web se actualiza sola. Si el texto original de un apartado cambia con una actualización, '
    . 'tu retoque de ese apartado deja de aplicarse y lo verás marcado en el editor.</p></section>'
    . ($lista_con ? '<section><h2>Páginas que has cambiado</h2><ul class="cambiadas">' . $lista_con . '</ul></section>' : '')
    . '<section><h2>Todas las páginas <small>(' . count($paginas) . ')</small></h2>'
    . '<input type="search" id="buscar" class="buscar" placeholder="Busca una página por su título: Lucia, trucos, radio…" autocomplete="off">'
    . '<div id="grupos">' . $secs . '</div><p id="nada" hidden>No hay ninguna página con esa búsqueda.</p></section></main>'
    . '<script>window.TLC_ADMIN=' . json_encode(['csrf' => csrf()], JSON_HEX_TAG) . ';</script>'
    . '<script src="/admin/admin.js?v=' . (int)@filemtime(__DIR__ . '/admin.js') . '"></script>';
pintar('Páginas', $cuerpo);
