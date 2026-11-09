<?php
// Catálogo público en JSON (lectura). La edición se hace en api/admin.php.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/data.php';
if (api_boot() !== 'GET') json_err('Usa /api/admin.php para modificar productos', 405);
$out = array_map(fn($p) => [
    'id' => (int)$p['id'], 'slug' => $p['slug'], 'nombre' => $p['nombre'], 'descripcion' => $p['descripcion'], 'notas' => $p['notas'],
    'tueste' => $p['tueste'], 'imagen' => abs_url($p['imagen']), 'url' => abs_url('cafes/' . $p['slug'] . '/'),
    'disponible' => $p['stock_total'] > 0, 'calificacion' => round((float)$p['rating'], 1),
    'presentaciones' => array_map(fn($x) => ['id' => (int)$x['id'], 'etiqueta' => $x['etiqueta'], 'precio' => (float)$x['precio'], 'disponible' => $x['stock'] > 0], $p['presentaciones']),
], products());
json_out($out);
