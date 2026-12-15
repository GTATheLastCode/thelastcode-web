<?php
// servir.php · entrega una página de la web con los cambios hechos en el editor (15-12-2026).
// - Visitantes: el .htaccess manda aquí solo las páginas que tienen cambios (las que llevan al lado un archivo «.r»).
//   Si algo falla, se entrega la página tal cual, sin cambios.
// - Editor (/admin/servir.php?r=…&editar=1, con sesión): la página marcada para poder pulsar y editar cada texto o imagen.
require __DIR__ . '/comun.php';

$uri = $_SERVER['REQUEST_URI'] ?? '';
$desde_admin = strpos($uri, '/admin/') === 0;
$editar = $desde_admin && isset($_GET['editar']);
$r = ruta_ok($_GET['r'] ?? '');

if ($r === null) {
    http_response_code(404);
    $no = WEB . '/404.html';
    header('Content-Type: text/html; charset=utf-8');
    echo is_file($no) ? file_get_contents($no) : '<!doctype html><meta charset="utf-8"><title>No encontrada</title><p>Página no encontrada.</p>';
    exit;
}

if ($editar && !usuario()) {
    header('Location: /admin/?volver=' . rawurlencode($r));
    exit;
}

$html = (string)file_get_contents(WEB . '/' . $r);
$datos = cargar_cambios($r);
try {
    $nuevo = aplicar($html, $datos, $editar);
    if (is_string($nuevo) && $nuevo !== '') $html = $nuevo;
} catch (Throwable $ex) {
    // se queda la página original
}

header('Content-Type: text/html; charset=utf-8');
if ($editar) {
    cabeceras_admin();
    $dir = dirname('/' . $r);
    $base = '<base href="' . e(rtrim($dir, '/') . '/') . '">';
    $html = preg_replace('#<head([^>]*)>#i', '<head$1>' . $base, $html, 1);
    $conf = ['ruta' => $r, 'csrf' => csrf(), 'cambios' => (object)$datos['cambios'], 'nuevos' => (object)$datos['nuevos'],
        'anadir' => ETIQ_ANADIR, 'v' => filemtime(__DIR__ . '/editor.js')];
    $js = '<link rel="stylesheet" href="/admin/editor.css?v=' . (int)filemtime(__DIR__ . '/editor.css') . '">'
        . '<script>window.TLC_CONF=' . json_encode($conf, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>'
        . '<script src="/admin/editor.js?v=' . (int)filemtime(__DIR__ . '/editor.js') . '"></script>';
    $pos = strripos($html, '</body>');
    $html = $pos === false ? $html . $js : substr($html, 0, $pos) . $js . substr($html, $pos);
} else {
    header('Cache-Control: no-cache');
}
echo $html;
