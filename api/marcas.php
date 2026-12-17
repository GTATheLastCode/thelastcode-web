<?php
// marcas.php · guarda el progreso de cada persona que inicia sesión con Google en la web (gtalastcode.com).
// Sirve a la vez al mapa (mapaleonida.html: encontrado, favoritos, notas, Comunidad) y a la wiki
// («Marcar como hecho» de misiones, códigos, easter eggs, atracos…: claves «hecho:<sección>»).
// Datos mínimos: un código anónimo de la cuenta (hash del «sub» de Google, nunca el correo ni el nombre) y sus marcas.
// Se guardan en un JSON por persona FUERA de la carpeta pública de la web. La persona puede borrarlo todo («borrar»).
// Lo copia web.py a web/api/marcas.php; el CLIENT_ID es público (va también en las páginas).
// 16-12-2026: formato v2 del mapa nuevo (leer-v2, guardar-v2, migrar-v2) + Comunidad + progreso de la wiki.

const CLIENT_ID = '675736386046-okqrhapr1vqq719k1iri7dgntblfjt7j.apps.googleusercontent.com';
const ORIGENES = ['https://gtalastcode.com', 'https://www.gtalastcode.com', 'https://thelastcode.mesatec.es'];
const MAX_BYTES = 600000;          // tamaño máximo de una petición
const MAX_ESTADO = 2000000;        // tamaño máximo de lo guardado por persona
const MAX_LISTA = 500, MAX_HECHO = 6000;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origen, ORIGENES, true)) {
    header('Access-Control-Allow-Origin: ' . $origen);
    header('Vary: Origin');
}
function fin($cod, $datos) { http_response_code($cod); echo json_encode($datos, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && isset($_GET['ping'])) fin(200, ['ok' => true, 'listo' => CLIENT_ID !== '__CLIENT_ID__', 'version' => 2]);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405, ['error' => 'Solo POST']);
if ($origen !== '' && !in_array($origen, ORIGENES, true)) fin(403, ['error' => 'Origen no permitido']);
if (CLIENT_ID === '__CLIENT_ID__') fin(503, ['error' => 'El inicio de sesión aún no está configurado']);

$crudo = file_get_contents('php://input', false, null, 0, MAX_BYTES + 1);
if ($crudo === false || strlen($crudo) > MAX_BYTES) fin(413, ['error' => 'Demasiados datos']);
$d = json_decode($crudo, true);
if (!is_array($d)) fin(400, ['error' => 'Datos mal formados']);
$accion = is_string($d['accion'] ?? null) ? $d['accion'] : 'leer';

// Carpeta de datos fuera de la web pública; si no se puede, una protegida dentro.
function carpeta() {
    $propio = dirname(__DIR__, 2) . '/datos-thelastcode/marcas';   // 17-12-2026: la del propio dominio, si existe
    if (basename(dirname(__DIR__)) === 'public_html' && is_dir($propio) && is_writable($propio)) return $propio;
    $comun = dirname(__DIR__, 3) . '/mesatec.es/datos-thelastcode/marcas';   // misma carpeta que thelastcode.mesatec.es si se puede
    if (basename(dirname(__DIR__)) === 'public_html' && is_dir($comun) && is_writable($comun)) return $comun;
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

// Comunidad del mapa: listar es público; publicar y votar piden sesión.
$com = __DIR__ . '/comunidad.php';
if (strpos($accion, 'comunidad-') === 0) {
    if (!is_file($com)) fin(404, ['error' => 'Comunidad no disponible']);
    require_once $com;
}
if ($accion === 'comunidad-listar') comunidad($accion, null);

// 1) Comprobar el token de Google (firma, caducidad y que es para esta web) con el servicio oficial de Google.
function verificar($token) {
    if (!is_string($token) || strlen($token) > 5000 || substr_count($token, '.') !== 2) return null;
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
$sub = verificar($d['token'] ?? null);
if ($sub === null) fin(401, ['error' => 'Sesión caducada: vuelve a iniciar sesión']);

if ($accion === 'comunidad-publicar' || $accion === 'comunidad-votar') comunidad($accion, $d['cambios'] ?? null, $sub);

$archivo = carpeta() . '/' . hash('sha256', 'thelastcode-mapa|' . $sub) . '.json';

// Claves válidas: las del mapa (encontrado:ID, guardado:ID, fauna-encontrada:ID → sí/no; notas y sugerencias → lista)
// y las de la wiki (hecho:<sección> → {id: 1, …}).
function valido($k, $v) {
    if (!is_string($k) || strlen($k) > 260) return false;
    if (preg_match('/^(encontrado|guardado|fauna-encontrada):[^\r\n]{1,250}$/u', $k)) return is_bool($v);
    if ($k === 'notas' || $k === 'sugerencias') {
        if (!is_array($v) || count($v) > MAX_LISTA) return false;
        foreach ($v as $n) {
            if (!is_array($n) || !is_string($n['id'] ?? null) || strlen($n['id']) < 1 || strlen($n['id']) > 100) return false;
            if (!is_string($n['text'] ?? null) || mb_strlen($n['text']) < 1 || mb_strlen($n['text']) > 1000) return false;
            if (!is_numeric($n['lat'] ?? null) || abs($n['lat']) > 90 || !is_numeric($n['lng'] ?? null) || abs($n['lng']) > 180) return false;
        }
        return true;
    }
    if (preg_match('/^(hecho|pasos):[a-z0-9_-]{1,120}$/', $k)) {
        if (!is_array($v) || count($v) > MAX_HECHO) return false;
        foreach ($v as $id => $x) if (strlen((string)$id) > 200 || ($x !== 1 && $x !== true)) return false;
        return true;
    }
    return false;
}
function leerArchivo($f) {
    if (!is_file($f)) return [];
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? $j : [];
}
function escribir($f, $estado) {
    $json = json_encode($estado, JSON_UNESCAPED_UNICODE);
    if ($json === false || strlen($json) > MAX_ESTADO) fin(413, ['error' => 'Demasiados datos guardados']);
    if (@file_put_contents($f . '.tmp', $json, LOCK_EX) === false || !@rename($f . '.tmp', $f)) fin(500, ['error' => 'No se ha podido guardar']);
}
// Archivo del formato antiguo (mias / tengo / favs, mapa anterior al 14-12-2026).
function esLegado($j) { return isset($j['tengo']) || isset($j['mias']) || isset($j['favs']); }

$lock = @fopen($archivo . '.lock', 'c');
if ($lock) flock($lock, LOCK_EX);
$j = leerArchivo($archivo);

if ($accion === 'leer-v2') {
    if (esLegado($j)) {
        $estado = is_array($j['v2'] ?? null) ? $j['v2'] : [];
        $leg = ['tengo' => $j['tengo'] ?? [], 'favs' => $j['favs'] ?? [], 'mias' => $j['mias'] ?? []];
        fin(200, ['ok' => true, 'estado' => (object)$estado] + (empty($j['migrado']) && ($leg['tengo'] || $leg['favs'] || $leg['mias']) ? ['legado' => $leg] : []));
    }
    fin(200, ['ok' => true, 'estado' => (object)$j]);
}
if ($accion === 'guardar-v2' || $accion === 'migrar-v2') {
    $cambios = $d['cambios'] ?? null;
    if (!is_array($cambios)) fin(400, ['error' => 'Datos mal formados']);
    foreach ($cambios as $k => $v) if (!valido($k, $v)) fin(400, ['error' => 'Dato no válido']);
    $estado = esLegado($j) ? (is_array($j['v2'] ?? null) ? $j['v2'] : []) : $j;
    foreach ($cambios as $k => $v) $estado[$k] = $v;
    // El formato antiguo se cambia al nuevo una vez migrado (se guarda aparte una copia por si acaso).
    if (esLegado($j)) @copy($archivo, $archivo . '.antes-v2');
    escribir($archivo, $estado);
    fin(200, ['ok' => true]);
}
if ($accion === 'borrar') {
    if (is_file($archivo)) @unlink($archivo);
    if (is_file($archivo . '.antes-v2')) @unlink($archivo . '.antes-v2');
    fin(200, ['ok' => true, 'borrado' => true]);
}
fin(400, ['error' => 'Acción desconocida']);
