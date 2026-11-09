<?php
// Métricas reales de carga enviadas por los navegadores (Real User Monitoring).
require __DIR__ . '/../includes/bootstrap.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$in = input();
$ttfb = (int)($in['ttfb'] ?? -1); $carga = (int)($in['carga'] ?? -1);
if ($ttfb < 0 || $carga <= 0 || $carga > 120000) json_err('Datos fuera de rango', 422);
q('INSERT INTO metricas_rum (ruta, ttfb_ms, carga_ms, dispositivo) VALUES (?, ?, ?, ?)',
    [clean($in['ruta'] ?? '/', 160), $ttfb, $carga, !empty($in['movil']) ? 'movil' : 'escritorio']);
http_response_code(204);
