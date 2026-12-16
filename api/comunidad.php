<?php
function comunidad($accion, $campos, $sub = '') {
    $archivo = carpeta() . '/comunidad.json';
    $lock = @fopen($archivo . '.lock', 'c');
    if (!$lock || !flock($lock, $accion === 'comunidad-listar' ? LOCK_SH : LOCK_EX)) fin(500, []);
    $pines = is_file($archivo) ? json_decode((string)@file_get_contents($archivo), true) : [];
    if (!is_array($pines)) fin(500, []);
    if ($accion === 'comunidad-listar') {
        $items = [];
        foreach ($pines as $pin) {
            $pin['likes'] = count($pin['votes']);
            unset($pin['votes']);
            $items[] = $pin;
        }
        fin(200, ['pins' => $items]);
    }
    if ($sub === '' || !is_array($campos)) fin(400, []);
    if ($accion === 'comunidad-publicar') {
        $title = is_string($campos['title'] ?? null) ? trim($campos['title']) : '';
        $description = is_string($campos['description'] ?? null) ? trim($campos['description']) : '';
        $type = $campos['type'] ?? '';
        $lat = $campos['lat'] ?? null;
        $lng = $campos['lng'] ?? null;
        if ($title === '' || mb_strlen($title) > 80 || $description === '' || mb_strlen($description) > 1000
            || !in_array($type, ['consejo', 'secreto', 'pregunta', 'coleccionable', 'lugar', 'otro'], true)
            || !is_numeric($lat) || abs($lat) > 90 || !is_numeric($lng) || abs($lng) > 180) fin(400, []);
        if (count($pines) >= 5000) fin(507, []);
        $id = bin2hex(random_bytes(16));
        $pines[$id] = compact('id', 'title', 'description', 'type') +
            ['lat' => (float)$lat, 'lng' => (float)$lng, 'created' => time(), 'votes' => []];
        $resultado = ['id' => $id];
    } elseif ($accion === 'comunidad-votar') {
        $id = $campos['id'] ?? null;
        if (!is_string($id) || !isset($pines[$id])) fin(404, []);
        $voto = hash('sha256', 'comunidad|' . $sub);
        $votos = &$pines[$id]['votes'];
        $pos = array_search($voto, $votos, true);
        if ($pos === false) $votos[] = $voto;
        else array_splice($votos, $pos, 1);
        $resultado = ['likes' => count($votos)];
    } else fin(400, []);
    $json = json_encode($pines, JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($archivo . '.tmp', $json) === false
        || !@rename($archivo . '.tmp', $archivo)) fin(500, []);
    fin(200, $resultado);
}
