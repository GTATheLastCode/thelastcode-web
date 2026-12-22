<?php
// visitas.php · contador de visitas propio de gtalastcode.com (22-12-2026).
// Solo suma: por día y página, cuántas veces se abre, de qué tipo de sitio se llega y si es móvil u ordenador.
// No guarda ni la IP, ni el navegador, ni ningún código de la persona. Los totales van en un JSON por día fuera de la web pública.
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function fin($c) { http_response_code($c); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405);
if (!in_array($_SERVER['HTTP_ORIGIN'] ?? '', ['https://gtalastcode.com', 'https://www.gtalastcode.com'], true)) fin(403);
if (preg_match('/bot|crawl|spider|slurp|headless|lighthouse|preview|externalhit|python|curl/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot')) fin(204);
$d = json_decode((string)file_get_contents('php://input', false, null, 0, 1000), true);
if (!is_array($d) || !is_string($d['r'] ?? null) || !is_string($d['o'] ?? null)) fin(400);

// solo páginas que existen
$r = ltrim(rawurldecode($d['r']), '/');
if ($r === 'radio') $r = 'radio.html';
if ($r === '' || substr($r, -1) === '/') $r .= 'index.html';
if (strlen($r) > 200 || strpos($r, '..') !== false || !preg_match('#^[a-zA-Z0-9][a-zA-Z0-9/_.\-]*\.html$#', $r)) fin(204);
if (preg_match('#^(admin|api)/#', $r) || $r === '404.html' || !is_file(dirname(__DIR__) . '/' . $r)) fin(204);
$o = $d['o'];
if (!in_array($o, ['directo', 'dentro', 'google', 'buscadores', 'youtube', 'tiktok', 'instagram', 'facebook', 'x', 'ia', 'otras'], true)) $o = 'otras';

$base = dirname(__DIR__, 2) . '/datos-thelastcode';   // la carpeta privada del dominio, la misma del editor y del progreso
if (!is_dir($base) || !is_writable($base)) fin(503);
$dir = $base . '/visitas';
if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) fin(503);
$hoy = (new DateTime('now', new DateTimeZone('Europe/Madrid')))->format('Y-m-d');
$f = @fopen($dir . '/' . $hoy . '.json', 'c+');
if (!$f || !flock($f, LOCK_EX)) fin(503);
$crudo = (string)stream_get_contents($f);
$j = json_decode($crudo, true);
if (!is_array($j)) {
    if ($crudo !== '') @file_put_contents($dir . '/' . $hoy . '.estropeado', $crudo);   // no se pierde nada si el archivo del día estuviera mal
    $j = ['v' => 0, 'e' => 0, 'p' => [], 'o' => [], 'm' => 0];
}
$entra = $o !== 'dentro' ? 1 : 0;
$j['v']++;
$j['e'] += $entra;
$p = $j['p'][$r] ?? [0, 0];
$j['p'][$r] = [$p[0] + 1, $p[1] + $entra];
if ($entra) {
    $j['o'][$o] = ($j['o'][$o] ?? 0) + 1;
    if (!empty($d['m'])) $j['m']++;
}
$txt = json_encode($j, JSON_UNESCAPED_SLASHES);
if ($txt !== false) { rewind($f); ftruncate($f, 0); fwrite($f, $txt); fflush($f); }
flock($f, LOCK_UN);
fclose($f);
fin(204);
