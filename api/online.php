<?php
// online.php · cuenta cuántas personas tienen abierto el mapa de thelastcode.mesatec.es (07-12-2026).
// Cada pestaña abierta manda cada 30 s un código aleatorio que se inventa ella misma (no es la IP ni nada personal).
// Se guarda solo «código → hora del último aviso» y se cuentan los que han avisado en los últimos 90 s.
// Lo copia web.py a web/api/online.php.

const ORIGENES = ['https://thelastcode.mesatec.es'];
const VIVO = 90, MAX = 20000;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && !in_array($origen, ORIGENES, true)) { http_response_code(403); echo '{"error":"Origen no permitido"}'; exit; }

function carpeta() {   // fuera de la web pública si se puede (como marcas.php)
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

$id = (string)($_GET['id'] ?? '');
$fuera = isset($_GET['fuera']);   // la pestaña se cierra: deja de contar ya
if (!preg_match('/^[a-z0-9]{12,40}$/', $id)) $id = '';

$f = carpeta() . '/online.json';
$h = @fopen($f, 'c+');
if (!$h) { echo json_encode(['n' => 1]); exit; }
flock($h, LOCK_EX);
$t = time();
$d = json_decode((string)stream_get_contents($h), true);
if (!is_array($d)) $d = [];
foreach ($d as $k => $v) if (!is_int($v) || $t - $v > VIVO) unset($d[$k]);
if ($id !== '') {
    if ($fuera) unset($d[$id]);
    elseif (count($d) < MAX || isset($d[$id])) $d[$id] = $t;
}
ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d));
fflush($h); flock($h, LOCK_UN); fclose($h);
echo json_encode(['n' => max(1, count($d))]);
