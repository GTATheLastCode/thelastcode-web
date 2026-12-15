<?php
// api.php · acciones del editor (15-12-2026): guardar cambios, subir imágenes, versiones anteriores y volver al original.
// Solo con sesión iniciada y con el código anti-falsificación (cabecera X-Token) en cada petición.
require __DIR__ . '/comun.php';
cabeceras_admin();
header('Content-Type: application/json; charset=utf-8');

function fin($cod, $d) { http_response_code($cod); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405, ['error' => 'Solo POST']);
if (!usuario()) fin(401, ['error' => 'Tu sesión ha caducado. Vuelve a entrar.']);
if (!csrf_ok($_SERVER['HTTP_X_TOKEN'] ?? '')) fin(403, ['error' => 'Petición no válida. Recarga la página.']);

$accion = $_GET['accion'] ?? '';
const MAX_VERSIONES = 30;

function marcar($r, $hay) {
    $m = WEB . '/' . $r . '.r';
    if ($hay) { if (!is_file($m)) @file_put_contents($m, ''); }
    elseif (is_file($m)) @unlink($m);
}

function guardar_version($r) {
    $f = archivo_cambios($r);
    if (!is_file($f)) return;
    $dir = datos_dir() . '/versiones/' . md5($r);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    @copy($f, $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.json');
    $l = glob($dir . '/*.json') ?: [];
    sort($l);
    while (count($l) > MAX_VERSIONES) @unlink(array_shift($l));
}

function limpiar_datos($cambios, $nuevos) {
    $c2 = [];
    foreach ((array)$cambios as $id => $c) {
        if (!preg_match('/^[a-f0-9]{10}(_\d+)?$/', (string)$id) || !is_array($c)) continue;
        $t = $c['t'] ?? '';
        if ($t === 'texto') $c2[$id] = ['t' => 'texto', 'h' => limpiar_html($c['h'] ?? ''), 'o' => limpiar_texto($c['o'] ?? '', 160)];
        elseif ($t === 'quitar') $c2[$id] = ['t' => 'quitar', 'o' => limpiar_texto($c['o'] ?? '', 160)];
        elseif ($t === 'img' && src_ok($c['src'] ?? '') !== '') {
            $c2[$id] = ['t' => 'img', 'src' => src_ok($c['src']), 'alt' => limpiar_texto($c['alt'] ?? '', 200), 'w' => (int)($c['w'] ?? 0),
                'h' => (int)($c['h'] ?? 0), 'o' => limpiar_texto($c['o'] ?? '', 160)];
        }
    }
    $n2 = [];
    foreach ((array)$nuevos as $id => $lista) {
        if (!preg_match('/^[a-f0-9]{10}(_\d+)?$/', (string)$id) || !is_array($lista)) continue;
        $l2 = [];
        foreach (array_slice($lista, 0, 50) as $b) {
            if (!is_array($b)) continue;
            $nid = preg_replace('/[^a-z0-9]/', '', (string)($b['id'] ?? ''));
            if ($nid === '') $nid = 'n' . bin2hex(random_bytes(4));
            $tipo = in_array($b['tipo'] ?? '', ['p', 'h2', 'h3', 'img'], true) ? $b['tipo'] : 'p';
            if ($tipo === 'img') {
                $src = src_ok($b['src'] ?? '');
                if ($src === '') continue;
                $l2[] = ['id' => $nid, 'tipo' => 'img', 'src' => $src, 'alt' => limpiar_texto($b['alt'] ?? '', 200), 'w' => (int)($b['w'] ?? 0), 'h' => (int)($b['h'] ?? 0)];
            } else {
                $h = limpiar_html($b['h'] ?? '');
                if ($h === '') continue;
                $l2[] = ['id' => $nid, 'tipo' => $tipo, 'h' => $h];
            }
        }
        if ($l2) $n2[$id] = $l2;
    }
    return [$c2, $n2];
}

if ($accion === 'guardar') {
    $d = json_decode((string)file_get_contents('php://input', false, null, 0, 3000000), true);
    if (!is_array($d)) fin(400, ['error' => 'Datos mal formados']);
    $r = ruta_ok($d['ruta'] ?? '');
    if ($r === null) fin(404, ['error' => 'Esa página no existe']);
    list($c, $n) = limpiar_datos($d['cambios'] ?? [], $d['nuevos'] ?? []);
    guardar_version($r);
    $f = archivo_cambios($r);
    if (!$c && !$n) {
        if (is_file($f)) @unlink($f);
        marcar($r, false);
        fin(200, ['ok' => true, 'cambios' => 0]);
    }
    if (!escribir_json($f, ['ruta' => $r, 'cambios' => $c, 'nuevos' => $n, 'act' => time(), 'por' => usuario()])) fin(500, ['error' => 'No se ha podido guardar en el servidor']);
    marcar($r, true);
    fin(200, ['ok' => true, 'cambios' => count($c) + array_sum(array_map('count', $n))]);
}

if ($accion === 'subir') {
    $f = $_FILES['imagen'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) fin(400, ['error' => 'No ha llegado la imagen (máximo ' . ini_get('upload_max_filesize') . ')']);
    if ($f['size'] > 20 * 1024 * 1024) fin(413, ['error' => 'La imagen pesa más de 20 MB']);
    $info = @getimagesize($f['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (defined('IMAGETYPE_WEBP')) $tipos[IMAGETYPE_WEBP] = 'webp';
    if (!$info || !isset($tipos[$info[2]])) fin(415, ['error' => 'Solo se admiten imágenes JPG, PNG, WebP o GIF']);
    $nombre = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', pathinfo((string)$f['name'], PATHINFO_FILENAME)));
    $nombre = trim(substr($nombre, 0, 40), '-') ?: 'imagen';
    $sub = 'subidas/' . date('Y/m');
    $dir = WEB . '/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) fin(500, ['error' => 'No se puede crear la carpeta de imágenes']);
    $aqui = WEB . '/subidas/.htaccess';
    if (!is_file($aqui)) @file_put_contents($aqui, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\nRequire all denied\n</FilesMatch>\n");
    $base = $nombre . '-' . bin2hex(random_bytes(3));
    $w = (int)$info[0];
    $h = (int)$info[1];
    $gif = $info[2] === IMAGETYPE_GIF;
    if (!$gif && function_exists('imagecreatefromstring') && $w * $h <= 60000000) {
        $im = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if (!$im) fin(415, ['error' => 'No se ha podido leer la imagen']);
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {   // fotos del móvil: ponerlas derechas
            $ex = @exif_read_data($f['tmp_name']);
            $o = (int)($ex['Orientation'] ?? 1);
            $giro = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($giro) { $g = imagerotate($im, $giro, 0); if ($g) { imagedestroy($im); $im = $g; } }
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $max = 1600;
        if ($w > $max || $h > $max) {
            $k = $max / max($w, $h);
            $nw = max(1, (int)round($w * $k));
            $nh = max(1, (int)round($h * $k));
            $dst = imagecreatetruecolor($nw, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($im);
            $im = $dst;
            $w = $nw;
            $h = $nh;
        } else {
            imagealphablending($im, false);
            imagesavealpha($im, true);
        }
        if (function_exists('imagewebp')) {
            if (function_exists('imagepalettetotruecolor')) @imagepalettetotruecolor($im);
            $ruta = $sub . '/' . $base . '.webp';
            $ok = @imagewebp($im, WEB . '/' . $ruta, 82);
        } else {
            $ruta = $sub . '/' . $base . '.' . ($info[2] === IMAGETYPE_PNG ? 'png' : 'jpg');
            $ok = $info[2] === IMAGETYPE_PNG ? @imagepng($im, WEB . '/' . $ruta, 7) : @imagejpeg($im, WEB . '/' . $ruta, 85);
        }
        imagedestroy($im);
        if (!$ok) fin(500, ['error' => 'No se ha podido guardar la imagen']);
    } else {
        $ruta = $sub . '/' . $base . '.' . $tipos[$info[2]];
        if (!@move_uploaded_file($f['tmp_name'], WEB . '/' . $ruta)) fin(500, ['error' => 'No se ha podido guardar la imagen']);
    }
    @chmod(WEB . '/' . $ruta, 0644);
    fin(200, ['ok' => true, 'src' => '/' . $ruta, 'w' => $w, 'h' => $h]);
}

if ($accion === 'versiones') {
    $r = ruta_ok($_GET['r'] ?? '');
    if ($r === null) fin(404, ['error' => 'Esa página no existe']);
    $l = glob(datos_dir() . '/versiones/' . md5($r) . '/*.json') ?: [];
    rsort($l);
    $out = [];
    foreach ($l as $f) {
        $j = leer_json($f, []);
        $out[] = ['v' => basename($f, '.json'), 'act' => (int)($j['act'] ?? 0), 'por' => (string)($j['por'] ?? ''),
            'n' => count((array)($j['cambios'] ?? [])) + array_sum(array_map('count', (array)($j['nuevos'] ?? [])))];
    }
    fin(200, ['ok' => true, 'versiones' => $out]);
}

if ($accion === 'recuperar') {
    $r = ruta_ok($_GET['r'] ?? '');
    $v = preg_replace('/[^0-9a-f\-]/', '', (string)($_GET['v'] ?? ''));
    if ($r === null || $v === '') fin(404, ['error' => 'No encontrada']);
    $f = datos_dir() . '/versiones/' . md5($r) . '/' . $v . '.json';
    if (!is_file($f)) fin(404, ['error' => 'Esa versión ya no existe']);
    $j = leer_json($f, []);
    guardar_version($r);
    list($c, $n) = limpiar_datos($j['cambios'] ?? [], $j['nuevos'] ?? []);
    escribir_json(archivo_cambios($r), ['ruta' => $r, 'cambios' => $c, 'nuevos' => $n, 'act' => time(), 'por' => usuario()]);
    marcar($r, $c || $n);
    fin(200, ['ok' => true]);
}

if ($accion === 'original') {
    $r = ruta_ok($_GET['r'] ?? '');
    if ($r === null) fin(404, ['error' => 'Esa página no existe']);
    guardar_version($r);
    $f = archivo_cambios($r);
    if (is_file($f)) @unlink($f);
    marcar($r, false);
    fin(200, ['ok' => true]);
}

if ($accion === 'clave') {
    $d = json_decode((string)file_get_contents('php://input'), true);
    $u = usuario();
    $us = usuarios();
    if (!is_array($d) || !isset($us[$u]) || !password_verify((string)($d['actual'] ?? ''), $us[$u]['hash'])) fin(403, ['error' => 'La contraseña actual no es correcta']);
    $n = (string)($d['nueva'] ?? '');
    if (strlen($n) < 10) fin(400, ['error' => 'La contraseña nueva debe tener al menos 10 caracteres']);
    $us[$u]['hash'] = password_hash($n, PASSWORD_DEFAULT);
    $us[$u]['cambio'] = time();
    if (!escribir_json(datos_dir() . '/usuarios.json', $us)) fin(500, ['error' => 'No se ha podido guardar']);
    fin(200, ['ok' => true]);
}

fin(400, ['error' => 'Acción desconocida']);
