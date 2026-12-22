<?php
// admin/visitas.php · resultados del contador de visitas, solo con la sesión del editor (22-12-2026).
require __DIR__ . '/comun.php';
cabeceras_admin();
header("Content-Security-Policy: frame-ancestors 'self'");
if (!usuario()) { header('Location: /admin/'); exit; }

$zona = new DateTimeZone('Europe/Madrid');
$dir = dirname(datos_dir()) . '/visitas';
$dias = [];      // los últimos 90 días, del más antiguo al de hoy
for ($i = 89; $i >= 0; $i--) {
    $f = (new DateTime("-$i days", $zona))->format('Y-m-d');
    $j = leer_json("$dir/$f.json", []);
    $dias[] = ['f' => $f, 'v' => (int)($j['v'] ?? 0), 'e' => (int)($j['e'] ?? 0), 'm' => (int)($j['m'] ?? 0), 'o' => (array)($j['o'] ?? []), 'p' => (array)($j['p'] ?? [])];
}
$por = [];
foreach ([1, 7, 30, 90] as $n) {
    $t = ['v' => 0, 'e' => 0, 'm' => 0, 'o' => [], 'p' => []];
    foreach (array_slice($dias, -$n) as $d) {
        $t['v'] += $d['v']; $t['e'] += $d['e']; $t['m'] += $d['m'];
        foreach ($d['o'] as $k => $x) $t['o'][$k] = ($t['o'][$k] ?? 0) + (int)$x;
        foreach ($d['p'] as $k => $x) $t['p'][$k] = ($t['p'][$k] ?? 0) + (int)($x[0] ?? 0);
    }
    arsort($t['p']); arsort($t['o']);
    $top = [];
    foreach (array_slice($t['p'], 0, 30, true) as $r => $x) $top[] = ['r' => $r, 't' => ruta_ok($r) ? titulo_pagina($r) : $r, 'n' => $x];
    $t['paginas'] = count($t['p']);
    $t['p'] = $top;
    $t['o'] = (object)$t['o'];
    $por[$n] = $t;
}
titulo_pagina(null);
$primero = null;
foreach (glob($dir . '/????-??-??.json') ?: [] as $a) { $primero = basename($a, '.json'); break; }
$datos = ['dias' => array_map(function ($d) { return [$d['f'], $d['e'], $d['v']]; }, array_slice($dias, -30)), 'por' => $por, 'desde' => $primero];
$v = (int)@filemtime(__DIR__ . '/admin.css');
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Visitas · Administración</title><link rel="icon" href="/app-icono-192.png">
<link rel="stylesheet" href="/admin/admin.css?v=<?= $v ?>"><link rel="stylesheet" href="/admin/visitas.css?v=<?= (int)@filemtime(__DIR__ . '/visitas.css') ?>"></head><body>
<header class="top"><a href="/admin/" class="marca"><img src="/logo.png" alt=""> Administración</a><nav><a href="/admin/">Editar la web</a><a href="/admin/?p=paginas">Páginas</a><a href="/admin/visitas.php" class="on">Visitas</a><a href="/admin/?p=cuenta">Mi cuenta</a></nav>
<form method="post" action="/admin/?p=salir" class="salir"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><button class="btn fino" type="submit">Salir</button></form></header>
<main class="envol" id="visitas"></main>
<script>window.TLC_VISITAS=<?= json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?>;</script>
<script src="/admin/visitas.js?v=<?= (int)@filemtime(__DIR__ . '/visitas.js') ?>"></script></body></html>
