<?php
// iconos.php · cambiar los iconos del mapa desde https://thelastcode.mesatec.es/iconos-mapa/indice.html (08-12-2026).
// · GET  ?lista            → lista pública de los iconos que hay en public_html/iconos-mapa (son públicos de todas formas).
// · GET  ?instalar         → una sola vez: saca a iconos-mapa/ lo que se extrajo en iconos-mapa/iconos-nuevos-08-12/
//                            y pone el índice nuevo (el que trae los botones «Examinar»). Después ya no hace nada.
// · POST accion=entrar     → comprueba la contraseña.
// · POST accion=subir      → cambia un icono (svg, png o webp). El anterior se guarda en iconos-mapa/.copias/.
//                            En categorias/ también crea el de una categoría que aún usaba el icono general.
// · POST accion=deshacer   → vuelve a poner el último icono guardado en .copias.
// La contraseña no está aquí: solo su huella (sha256 con sal). Lo copia web.py a web/api/iconos.php.

const SAL = '9c0e1233ccabcc198cabeacee77c0ac1';
const HUELLA = '0302e3a71c0a587fd39083bb63f359d5ec1f0bc4e4b770171750570d88df61f7';
const ORIGENES = ['https://thelastcode.mesatec.es'];
const MAX_BYTES = 3000000;
const SUBCARPETA_ZIP = 'iconos-nuevos-08-12';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function fin($cod, $datos) { http_response_code($cod); echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

$BASE = dirname(__DIR__) . '/iconos-mapa';
$COPIAS = $BASE . '/.copias';
if (!is_dir($BASE)) fin(500, ['error' => 'No encuentro la carpeta iconos-mapa']);

function datos() {   // fuera de la web pública si se puede (como marcas.php)
    $fuera = dirname(__DIR__, 3) . '/datos-thelastcode';
    if (is_dir($fuera) || @mkdir($fuera, 0700, true)) return $fuera;
    $dentro = dirname(__DIR__) . '/.datos-marcas';
    if (!is_dir($dentro)) {
        @mkdir($dentro, 0700, true);
        @file_put_contents($dentro . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($dentro . '/index.html', '');
    }
    return $dentro;
}
function carpetaCopias($c) {
    if (!is_dir($c)) {
        @mkdir($c, 0755, true);
        @file_put_contents($c . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($c . '/index.html', '');
    }
}
function sello() { return gmdate('Ymd-His') . '-' . sprintf('%03d', (int)(fmod(microtime(true), 1) * 1000)); }

// ── lista ──
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['lista'])) {
    $out = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($BASE, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($BASE) + 1));
        if (!preg_match('#^([a-z0-9_-]+/)*[a-z0-9_-]+\.(svg|png|webp)$#', $rel)) continue;   // salta .copias y nombres raros
        if (strpos($rel, SUBCARPETA_ZIP . '/') === 0) continue;
        $out[] = [$rel, $f->getMTime()];
    }
    usort($out, function ($a, $b) { return strcmp($a[0], $b[0]); });
    fin(200, ['ok' => true, 'iconos' => $out]);
}

// ── instalar (una vez) ──
const INDICE = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<meta name="robots" content="noindex"><title>Iconos del mapa</title></head><body><div id="app">Cargando los iconos…</div>'
    . '<script src="/api/iconos-editor.js"></script></body></html>' . "\n";
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['instalar'])) {
    $marca = datos() . '/iconos-instalado.txt';
    if (is_file($marca)) fin(200, ['ok' => true, 'ya' => true]);
    $movidos = 0; $quedan = 0;
    $sub = $BASE . '/' . SUBCARPETA_ZIP;
    if (is_dir($sub)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sub, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($sub) + 1));
            if ($f->isDir()) { @rmdir($f->getPathname()); continue; }   // solo se va si ya está vacía
            $dest = $BASE . '/' . $rel;
            if ($rel === 'indice.html') { $quedan++; continue; }
            if ($rel !== 'LEEME.txt' && file_exists($dest)) { $quedan++; continue; }   // no pisa iconos que ya estén
            if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
            if (@rename($f->getPathname(), $dest)) $movidos++; else $quedan++;
        }
        @rmdir($sub);
    }
    carpetaCopias($COPIAS);
    if (is_file($BASE . '/indice.html')) @copy($BASE . '/indice.html', $COPIAS . '/indice.html.' . sello());
    if (@file_put_contents($BASE . '/indice.html', INDICE) === false) fin(500, ['error' => 'No he podido escribir el índice']);
    @file_put_contents($marca, gmdate('c') . "\n");
    fin(200, ['ok' => true, 'movidos' => $movidos, 'quedan_en_subcarpeta' => $quedan]);
}

// ── a partir de aquí, con contraseña ──
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405, ['error' => 'Solo POST']);
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && !in_array($origen, ORIGENES, true)) fin(403, ['error' => 'Origen no permitido']);

// freno: 8 fallos en 15 minutos desde la misma conexión → espera
$fFallos = datos() . '/iconos-fallos.json';
$quien = hash('sha256', SAL . ($_SERVER['REMOTE_ADDR'] ?? ''));
$fallos = json_decode((string)@file_get_contents($fFallos), true);
if (!is_array($fallos)) $fallos = [];
$t = time();
foreach ($fallos as $k => $v) { $fallos[$k] = array_values(array_filter((array)$v, function ($x) use ($t) { return is_int($x) && $t - $x < 900; })); if (!$fallos[$k]) unset($fallos[$k]); }
if (count($fallos[$quien] ?? []) >= 8) fin(429, ['error' => 'Demasiados intentos fallidos. Espera 15 minutos.']);

$clave = (string)($_POST['clave'] ?? '');
if ($clave === '' || !hash_equals(HUELLA, hash('sha256', SAL . $clave))) {
    $fallos[$quien][] = $t;
    @file_put_contents($fFallos, json_encode($fallos), LOCK_EX);
    sleep(1);
    fin(401, ['error' => 'Contraseña incorrecta']);
}

$accion = (string)($_POST['accion'] ?? '');
if ($accion === 'entrar') fin(200, ['ok' => true]);

// ruta del icono SIN extensión, p. ej. «controles/mas» o «categorias/vehiculos/coche»
$ruta = (string)($_POST['ruta'] ?? '');
if (!preg_match('#^([a-z0-9_-]+/)*[a-z0-9_-]+$#', $ruta) || strpos($ruta, SUBCARPETA_ZIP . '/') === 0) fin(400, ['error' => 'Ruta no válida']);
$EXTS = ['svg', 'png', 'webp'];
$actuales = [];
foreach ($EXTS as $e) if (is_file("$BASE/$ruta.$e")) $actuales[] = $e;
carpetaCopias($COPIAS);
function guardarCopia($BASE, $COPIAS, $ruta, $e, $s) {
    $dest = "$COPIAS/$ruta.$e.$s";
    if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
    return @rename("$BASE/$ruta.$e", $dest);
}

if ($accion === 'subir') {
    // (08-12-2026) una categoría del mapa sin icono propio (usa el general) puede estrenar el suyo
    if (!$actuales && strpos($ruta, 'categorias/') !== 0) fin(404, ['error' => 'Ese icono no existe: solo se pueden cambiar los que ya están']);
    if (!$actuales && !is_dir(dirname("$BASE/$ruta")) && !@mkdir(dirname("$BASE/$ruta"), 0755, true)) fin(500, ['error' => 'No he podido crear la carpeta']);
    $f = $_FILES['archivo'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) fin(400, ['error' => 'No ha llegado el archivo']);
    if ($f['size'] > MAX_BYTES) fin(413, ['error' => 'El archivo pesa demasiado (máximo 3 MB)']);
    $cab = (string)file_get_contents($f['tmp_name'], false, null, 0, 16);
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if (strncmp($cab, "\x89PNG\r\n\x1a\n", 8) === 0) $ext = 'png';
    elseif (substr($cab, 0, 4) === 'RIFF' && substr($cab, 8, 4) === 'WEBP') $ext = 'webp';
    elseif ($ext === 'svg') {
        $svg = (string)file_get_contents($f['tmp_name']);
        if (stripos($svg, '<svg') === false) fin(400, ['error' => 'Ese archivo no es un SVG']);
        if (preg_match('#<script|<foreignobject|<iframe|<embed|<object|<!entity|javascript:|\son[a-z]+\s*=#i', $svg)) fin(400, ['error' => 'El SVG lleva código dentro y no se acepta. Expórtalo de nuevo como SVG simple.']);
    } else fin(400, ['error' => 'Solo se aceptan SVG, PNG o WebP']);
    if (strpos($ruta, 'regiones/') === 0 && $ext === 'svg') fin(400, ['error' => 'Los logos de las regiones tienen que ser PNG o WebP']);
    $s = sello();
    foreach ($actuales as $e) guardarCopia($BASE, $COPIAS, $ruta, $e, $s);   // el mapa prueba svg → png → webp: no puede quedar otro
    if (!@move_uploaded_file($f['tmp_name'], "$BASE/$ruta.$ext")) fin(500, ['error' => 'No he podido guardar el icono']);
    @chmod("$BASE/$ruta.$ext", 0644);
    fin(200, ['ok' => true, 'archivo' => "$ruta.$ext", 'v' => time()]);
}

if ($accion === 'deshacer') {
    $copias = [];
    foreach (glob("$COPIAS/$ruta.*") ?: [] as $c) {
        if (preg_match('#\.(svg|png|webp)\.(\d{8}-\d{6}-\d+)$#', $c, $m)) $copias[$m[2]][] = [$c, $m[1]];
    }
    if (!$copias) fin(404, ['error' => 'No hay ninguna versión anterior de este icono']);
    krsort($copias);
    $ultima = reset($copias);
    $s = sello();
    foreach ($actuales as $e) guardarCopia($BASE, $COPIAS, $ruta, $e, $s);
    $archivo = '';
    foreach ($ultima as [$c, $e]) { if (@rename($c, "$BASE/$ruta.$e")) $archivo = "$ruta.$e"; }
    if ($archivo === '') fin(500, ['error' => 'No he podido recuperar la versión anterior']);
    fin(200, ['ok' => true, 'archivo' => $archivo, 'v' => time()]);
}
fin(400, ['error' => 'Acción desconocida']);
