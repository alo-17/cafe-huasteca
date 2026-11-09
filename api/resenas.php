<?php
// Opiniones de producto: solo usuarios con sesión, una por producto.
require __DIR__ . '/../includes/bootstrap.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$u = require_login_api();
$in = input();
$pid = (int)($in['producto_id'] ?? 0);
$cal = (int)($in['calificacion'] ?? 0);
$txt = clean($in['comentario'] ?? '', 1000);
if (!q('SELECT 1 FROM productos WHERE id = ? AND activo = 1', [$pid])->fetchColumn()) json_err('Producto no encontrado', 404);
if ($cal < 1 || $cal > 5) json_err('Elige una calificación de 1 a 5');
if (mb_strlen($txt) < 5) json_err('Escribe un comentario un poco más largo');
if (q('SELECT 1 FROM resenas WHERE producto_id = ? AND usuario_id = ?', [$pid, $u['id']])->fetchColumn()) json_err('Ya publicaste una opinión de este café', 409);
q('INSERT INTO resenas (producto_id, usuario_id, nombre, calificacion, comentario) VALUES (?,?,?,?,?)',
    [$pid, $u['id'], explode(' ', $u['nombre'])[0], $cal, $txt]);
json_out(['ok' => true], 201);
