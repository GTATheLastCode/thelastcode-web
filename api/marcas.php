<?php
// marcas.php · guarda las marcas del mapa de cada persona que inicia sesión con Google (web thelastcode.mesatec.es).
// Datos mínimos: un código anónimo de la cuenta (hash del «sub» de Google, nunca el correo ni el nombre) y sus marcas.
// Se guardan en un JSON por persona FUERA de la carpeta pública de la web. La persona puede borrarlo todo («borrar»).
// Lo copia web.py a web/api/marcas.php; el CLIENT_ID es público (va también en mapa.html).

const CLIENT_ID = '675736386046-okqrhapr1vqq719k1iri7dgntblfjt7j.apps.googleusercontent.com';
const ORIGENES = ['https://thelastcode.mesatec.es'];
const MAX_MIAS = 500, MAX_TENGO = 6000, MAX_BYTES = 600000;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origen, ORIGENES, true)) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Vary: Origin');
}
function fin($cod, $datos) { http_response_code($cod); echo json_encode($datos, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['ping'])) fin(200, ['ok' => true, 'listo' => CLIENT_ID !== '__CLIENT_ID__']);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405, ['error' => 'Solo POST']);
if ($origen !== '' && !in_array($origen, ORIGENES, true)) fin(403, ['error' => 'Origen no permitido']);
if (CLIENT_ID === '__CLIENT_ID__') fin(503, ['error' => 'El inicio de sesión aún no está configurado']);

$crudo = file_get_contents('php://input', false, null, 0, MAX_BYTES + 1);
if ($crudo === false || strlen($crudo) > MAX_BYTES) fin(413, ['error' => 'Demasiados datos']);
$d = json_decode($crudo, true);
if (!is_array($d) || !is_string($d['token'] ?? null)) fin(400, ['error' => 'Datos mal formados']);

// 1) Comprobar el token de Google (firma, caducidad y que es para esta web) con el servicio oficial de Google.
function verificar($token) {
    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($token);
    $r = false;
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_SSL_VERIFYPEER => true]);
        $r = curl_exec($c);
        $cod = curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        if ($cod !== 200) return null;
    } else {
        $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
    }
    $j = $r ? json_decode($r, true) : null;
    if (!is_array($j) || ($j['aud'] ?? '') !== CLIENT_ID) return null;
    if (!in_array($j['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) return null;
    if ((int)($j['exp'] ?? 0) < time() || empty($j['sub'])) return null;
    return (string)$j['sub'];
}
$sub = verificar($d['token']);
if ($sub === null) fin(401, ['error' => 'Sesión caducada: vuelve a iniciar sesión']);

// 2) Carpeta de datos fuera de la web pública (…/mesatec.es/datos-thelastcode/marcas); si no se puede, una protegida.
function carpeta() {
    $fuera = dirname(__DIR__, 3) . '/datos-thelastcode/marcas';
    if (is_dir($fuera) || @mkdir($fuera, 0700, true)) return $fuera;
    $dentro = dirname(__DIR__) . '/.datos-marcas';
    if (!is_dir($dentro)) {
        @mkdir($dentro, 0700, true);
        @file_put_contents($dentro . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($dentro . '/index.html', '');
    }
    return $dentro;
}
$sal = 'thelastcode-mapa|';
$archivo = carpeta() . '/' . hash('sha256', $sal . $sub) . '.json';
$accion = $d['accion'] ?? 'leer';

function leerArchivo($f) {
    if (!is_file($f)) return ['mias' => [], 'tengo' => [], 'favs' => []];
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? $j : ['mias' => [], 'tengo' => []];
}
function limpiar($d) {
    $mias = [];
    foreach (array_slice(is_array($d['mias'] ?? null) ? $d['mias'] : [], 0, MAX_MIAS) as $m) {
        if (!is_array($m) || !is_numeric($m['x'] ?? null) || !is_numeric($m['y'] ?? null)) continue;
        $n = trim(strip_tags((string)($m['n'] ?? '')));
        if ($n === '') continue;
        $nota = trim(strip_tags((string)($m['d'] ?? '')));
        $mias[] = ['n' => mb_substr($n, 0, 60), 'x' => max(-50000, min(50000, (int)$m['x'])), 'y' => max(-50000, min(50000, (int)$m['y']))] + ($nota !== '' ? ['d' => mb_substr($nota, 0, 500)] : []);
    }
    $tengo = [];
    foreach (array_slice(is_array($d['tengo'] ?? null) ? $d['tengo'] : [], 0, MAX_TENGO) as $t) {
        if (is_string($t) && strlen($t) <= 200) $tengo[] = $t;
    }
    $favs = [];   // favoritos del mapa (mismos identificadores que «tengo»)
    foreach (array_slice(is_array($d['favs'] ?? null) ? $d['favs'] : [], 0, MAX_TENGO) as $t) {
        if (is_string($t) && strlen($t) <= 200) $favs[] = $t;
    }
    return ['mias' => $mias, 'tengo' => array_values(array_unique($tengo)), 'favs' => array_values(array_unique($favs))];
}

if ($accion === 'leer') fin(200, ['ok' => true] + leerArchivo($archivo));
if ($accion === 'guardar') {
    $limpio = limpiar($d) + ['actualizado' => gmdate('c')];
    if (@file_put_contents($archivo, json_encode($limpio, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) fin(500, ['error' => 'No se ha podido guardar']);
    fin(200, ['ok' => true]);
}
if ($accion === 'borrar') {
    if (is_file($archivo)) @unlink($archivo);
    fin(200, ['ok' => true, 'borrado' => true]);
}
fin(400, ['error' => 'Acción desconocida']);
