<?php
// Opiniones sobre la tienda (feedback continuo). Se revisan en /admin/ y alimentan la mejora continua.
require __DIR__ . '/../includes/bootstrap.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$in = input();
$t = clean($in['t'] ?? '', 1000);
$r = min(5, max(1, (int)($in['r'] ?? 5)));
if (mb_strlen($t) < 5) json_err('Escribe un comentario un poco más largo', 422);
// Límite simple anti-spam: 5 opiniones por sesión
$_SESSION['opiniones'] = ($_SESSION['opiniones'] ?? 0) + 1;
if ($_SESSION['opiniones'] > 5) json_err('Gracias, ya recibimos tus comentarios.', 429);
q('INSERT INTO opiniones_sitio (calificacion, texto, pagina) VALUES (?, ?, ?)', [$r, $t, clean($in['pagina'] ?? '/', 120)]);
json_out(['ok' => true], 201);
