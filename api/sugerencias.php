<?php
// sugerencias.php · «📍 Sugerir un punto» del mapa de thelastcode.mesatec.es (08-12-2026).
// · POST accion=enviar          → cualquiera propone un sitio (nombre, categoría, descripción, enlace y apodo opcionales).
//                                 Queda PENDIENTE: no sale en el mapa hasta que se aprueba desde el panel de clips.
// · GET  ?aprobados             → lista pública de los aprobados (la carga el mapa).
// · POST accion=lista|aprobar|descartar|quitar (con la clave del panel, la misma de iconos.php) → revisar.
// Se guarda fuera de la carpeta pública. No se pide correo; de la conexión solo se guarda una huella con sal y durante una hora
// (para frenar a quien mande cientos). Lo copia web.py a web/api/sugerencias.php.

const SAL = '9c0e1233ccabcc198cabeacee77c0ac1';
const HUELLA = '0302e3a71c0a587fd39083bb63f359d5ec1f0bc4e4b770171750570d88df61f7';
const ORIGENES = ['https://thelastcode.mesatec.es'];
const MAX_PENDIENTES = 3000, POR_HORA = 6, MAX_W = 5000, MAX_H = 5000;

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
function fin($cod, $datos, $cache = false) {
    header('Cache-Control: ' . ($cache ? 'public, max-age=60' : 'no-store'));
    http_response_code($cod); echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
function datos() {
    $fuera = dirname(__DIR__, 3) . '/datos-thelastcode/sugerencias';
    if (is_dir($fuera) || @mkdir($fuera, 0700, true)) return $fuera;
    $dentro = dirname(__DIR__) . '/.datos-marcas/sugerencias';
    if (!is_dir($dentro)) {
        @mkdir($dentro, 0700, true);
        @file_put_contents(dirname($dentro) . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    return $dentro;
}
function leerJ($f) { $j = json_decode((string)@file_get_contents($f), true); return is_array($j) ? $j : []; }
function escribirJ($f, $d) { return @file_put_contents($f, json_encode(array_values($d), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false; }
function texto($v, $max) { $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$v))); return mb_substr($t, 0, $max); }
function enlace($v) { $u = trim((string)$v); if ($u === '') return '';
    if (strlen($u) > 300 || !preg_match('#^https?://[^\s<>"\']+$#i', $u)) return null; return $u; }

$D = datos();
$fP = "$D/pendientes.json"; $fA = "$D/aprobados.json";
$publico = function ($s) { return ['id' => $s['id'], 'x' => $s['x'], 'y' => $s['y'], 'n' => $s['n'], 'k' => $s['k'], 'c' => $s['c'], 'd' => $s['d'], 'a' => $s['a'], 'f' => $s['f']]; };

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['aprobados'])) fin(200, ['ok' => true, 'puntos' => array_map($publico, leerJ($fA))], true);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405, ['error' => 'Solo POST']);
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
$accion = (string)($_POST['accion'] ?? '');
$quien = hash('sha256', SAL . ($_SERVER['REMOTE_ADDR'] ?? ''));

// ── enviar (público) ──
if ($accion === 'enviar') {
    if (!in_array($origen, ORIGENES, true)) fin(403, ['error' => 'Solo desde el mapa']);
    if (trim((string)($_POST['web'] ?? '')) !== '') fin(200, ['ok' => true]);   // trampa para robots: se hace como que va bien
    $fR = "$D/ritmo.json"; $ritmo = leerJ($fR); $t = time();
    foreach ($ritmo as $k => $v) { $ritmo[$k] = array_values(array_filter((array)$v, function ($x) use ($t) { return is_int($x) && $t - $x < 3600; })); if (!$ritmo[$k]) unset($ritmo[$k]); }
    if (count($ritmo[$quien] ?? []) >= POR_HORA) fin(429, ['error' => 'Has mandado muchas sugerencias seguidas. Prueba dentro de un rato.']);
    $x = filter_var($_POST['x'] ?? null, FILTER_VALIDATE_INT); $y = filter_var($_POST['y'] ?? null, FILTER_VALIDATE_INT);
    if ($x === false || $y === false || $x < 0 || $y < 0 || $x > MAX_W || $y > MAX_H) fin(400, ['error' => 'El punto está fuera del mapa']);
    $n = texto($_POST['n'] ?? '', 60); $d = texto($_POST['d'] ?? '', 500); $a = texto($_POST['a'] ?? '', 30);
    $k = (string)($_POST['k'] ?? ''); if (!preg_match('/^[a-z]{2,4}:[A-Za-z0-9_.:-]{1,80}$/', $k)) $k = '';
    $c = texto($_POST['c'] ?? '', 80); $f = enlace($_POST['f'] ?? '');
    if (mb_strlen($n) < 3) fin(400, ['error' => 'Escribe el nombre del sitio']);
    if ($f === null) fin(400, ['error' => 'El enlace no es válido (tiene que empezar por https://)']);
    $pend = leerJ($fP);
    if (count($pend) >= MAX_PENDIENTES) fin(503, ['error' => 'Ahora mismo hay muchas sugerencias por revisar. Prueba otro día.']);
    $pend[] = ['id' => bin2hex(random_bytes(6)), 'x' => $x, 'y' => $y, 'n' => $n, 'k' => $k, 'c' => $c, 'd' => $d, 'a' => $a, 'f' => $f, 'cuando' => gmdate('c')];
    if (!escribirJ($fP, $pend)) fin(500, ['error' => 'No se ha podido guardar. Prueba más tarde.']);
    $ritmo[$quien][] = $t; @file_put_contents($fR, json_encode($ritmo), LOCK_EX);
    fin(200, ['ok' => true]);
}

// ── revisar (con la clave del panel) ──
if ($origen !== '' && !in_array($origen, ORIGENES, true)) fin(403, ['error' => 'Origen no permitido']);
$fF = "$D/fallos.json"; $fallos = leerJ($fF); $t = time();
foreach ($fallos as $k => $v) { $fallos[$k] = array_values(array_filter((array)$v, function ($x) use ($t) { return is_int($x) && $t - $x < 900; })); if (!$fallos[$k]) unset($fallos[$k]); }
if (count($fallos[$quien] ?? []) >= 8) fin(429, ['error' => 'Demasiados intentos fallidos. Espera 15 minutos.']);
$clave = (string)($_POST['clave'] ?? '');
if ($clave === '' || !hash_equals(HUELLA, hash('sha256', SAL . $clave))) {
    $fallos[$quien][] = $t; @file_put_contents($fF, json_encode($fallos), LOCK_EX); sleep(1); fin(401, ['error' => 'Clave incorrecta']);
}
if ($accion === 'lista') fin(200, ['ok' => true, 'pendientes' => leerJ($fP), 'aprobados' => leerJ($fA)]);
$id = (string)($_POST['id'] ?? '');
if (!preg_match('/^[0-9a-f]{12}$/', $id)) fin(400, ['error' => 'Sugerencia no válida']);
function sacar(&$lista, $id) { foreach ($lista as $i => $s) if (($s['id'] ?? '') === $id) { array_splice($lista, $i, 1); return $s; } return null; }
if ($accion === 'aprobar') {
    $pend = leerJ($fP); $s = sacar($pend, $id); if (!$s) fin(404, ['error' => 'Ya no está pendiente']);
    foreach (['n' => 60, 'd' => 500, 'c' => 80, 'a' => 30] as $campo => $max) if (isset($_POST[$campo])) $s[$campo] = texto($_POST[$campo], $max);   // retoques al aprobar
    if (isset($_POST['k'])) { $k = (string)$_POST['k']; $s['k'] = preg_match('/^[a-z]{2,4}:[A-Za-z0-9_.:-]{1,80}$/', $k) ? $k : ''; }
    $s['aprobado'] = gmdate('c');
    $apr = leerJ($fA); $apr[] = $s;
    if (!escribirJ($fA, $apr) || !escribirJ($fP, $pend)) fin(500, ['error' => 'No se ha podido guardar']);
    fin(200, ['ok' => true]);
}
if ($accion === 'descartar') { $pend = leerJ($fP); if (!sacar($pend, $id)) fin(404, ['error' => 'Ya no está pendiente']); escribirJ($fP, $pend); fin(200, ['ok' => true]); }
if ($accion === 'quitar') { $apr = leerJ($fA); if (!sacar($apr, $id)) fin(404, ['error' => 'No está en el mapa']); escribirJ($fA, $apr); fin(200, ['ok' => true]); }
fin(400, ['error' => 'Acción desconocida']);
