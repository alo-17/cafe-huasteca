<?php
// Verificación de salud para monitoreo de disponibilidad (Docker HEALTHCHECK, UptimeRobot, CI).
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$t = microtime(true);
$db = 'ok';
try { db()->query('SELECT 1')->fetchColumn(); } catch (Throwable $e) { $db = 'error'; error_log('[health] ' . $e->getMessage()); }
$ok = $db === 'ok';
http_response_code($ok ? 200 : 503);
echo json_encode([
    'status' => $ok ? 'ok' : 'degradado', 'db' => $db, 'db_ms' => round((microtime(true) - $t) * 1000, 1),
    'php' => PHP_VERSION, 'env' => cfg('APP_ENV'), 'time' => date('c'),
    'disk_free_mb' => (int)(@disk_free_space(ROOT) / 1048576), 'logs_writable' => is_writable(ROOT . '/logs'),
]);
