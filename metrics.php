<?php
/**
 * Métricas en formato Prometheus. Fuente: logs/requests.log (cada petición PHP), logs/php-error.log,
 * tabla metricas_rum (tiempos de carga reales de navegadores) y datos de negocio de MySQL.
 * Acceso: localhost o ?token=METRICS_TOKEN.
 */
require __DIR__ . '/includes/bootstrap.php';
$local = in_array(client_ip(), ['127.0.0.1', '::1'], true);
$tok = (string)cfg('METRICS_TOKEN');
$given = (string)($_GET['token'] ?? preg_replace('/^Bearer\s+/i', '', (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '')));
if (!$local && ($tok === '' || !hash_equals($tok, $given))) { http_response_code(403); exit('forbidden'); }
header('Content-Type: text/plain; version=0.0.4; charset=utf-8');

/** Lee las últimas N líneas sin cargar todo el archivo */
function tail_lines(string $f, int $n = 5000): array {
    if (!is_file($f)) return [];
    $size = (int)filesize($f);
    if ($size === 0) return [];   // archivo vacío: fread() no acepta longitud 0
    $fp = fopen($f, 'r'); $chunk = min($size, $n * 220);
    fseek($fp, -$chunk, SEEK_END); $data = fread($fp, $chunk) ?: ''; fclose($fp);
    return array_slice(array_filter(explode("\n", $data)), -$n);
}
$req = array_filter(array_map(fn($l) => json_decode($l, true), tail_lines(ROOT . '/logs/requests.log')));
$req = array_values(array_filter($req, fn($r) => is_array($r) && strtotime($r['ts'] ?? '') > time() - 3600));   // ventana: 1 hora
$by = ['2xx' => 0, '3xx' => 0, '4xx' => 0, '5xx' => 0];
$ms = [];
foreach ($req as $r) { $by[intdiv((int)$r['s'], 100) . 'xx'] = ($by[intdiv((int)$r['s'], 100) . 'xx'] ?? 0) + 1; $ms[] = (float)$r['ms']; }
sort($ms);
$p = fn($q) => $ms ? $ms[(int)floor((count($ms) - 1) * $q)] : 0;
$phpErr = count(array_filter(tail_lines(ROOT . '/logs/php-error.log', 2000), fn($l) => preg_match('/^\[(\d{2}-\w{3}-\d{4} [\d:]+)/', $l, $m) && strtotime($m[1]) > time() - 3600));

$t = microtime(true); $dbUp = 1;
try { db()->query('SELECT 1'); } catch (Throwable $e) { $dbUp = 0; }
$dbMs = (microtime(true) - $t) * 1000;

$out = [];
$g = function (string $name, string $help, $val, string $labels = '') use (&$out) {
    if (!isset($out[$name])) $out[$name] = "# HELP $name $help\n# TYPE $name gauge\n";
    $out[$name] .= $name . ($labels ? "{{$labels}}" : '') . ' ' . (is_float($val) ? round($val, 3) : $val) . "\n";
};
$g('cafe_up', 'La aplicación responde (1 = sí)', 1);
$g('cafe_db_up', 'MySQL responde (1 = sí)', $dbUp);
$g('cafe_db_latency_ms', 'Latencia de SELECT 1 en milisegundos', $dbMs);
foreach ($by as $k => $v) $g('cafe_http_requests_last_hour', 'Peticiones PHP en la última hora por clase de estado', $v, "status=\"$k\"");
$g('cafe_http_response_ms', 'Tiempo de respuesta del servidor (última hora)', $p(0.5), 'quantile="0.5"');
$g('cafe_http_response_ms', 'Tiempo de respuesta del servidor (última hora)', $p(0.95), 'quantile="0.95"');
$g('cafe_php_errors_last_hour', 'Líneas nuevas en php-error.log en la última hora', $phpErr);
$g('cafe_memory_peak_bytes', 'Memoria pico de esta petición', memory_get_peak_usage());
$g('cafe_disk_free_bytes', 'Espacio libre en disco', (float)@disk_free_space(ROOT));
if (function_exists('sys_getloadavg') && ($l = @sys_getloadavg())) $g('cafe_load_avg_1m', 'Carga promedio del servidor (1 min)', $l[0]);
if ($dbUp) {
    $rum = q("SELECT dispositivo, COUNT(*) n, AVG(carga_ms) carga, AVG(ttfb_ms) ttfb FROM metricas_rum WHERE creado > NOW() - INTERVAL 1 DAY GROUP BY dispositivo")->fetchAll();
    foreach ($rum as $r) {
        $g('cafe_rum_page_load_ms', 'Tiempo de carga real promedio en navegadores (24 h)', (float)$r['carga'], "device=\"{$r['dispositivo']}\"");
        $g('cafe_rum_ttfb_ms', 'TTFB real promedio en navegadores (24 h)', (float)$r['ttfb'], "device=\"{$r['dispositivo']}\"");
        $g('cafe_rum_samples', 'Muestras RUM (24 h)', (int)$r['n'], "device=\"{$r['dispositivo']}\"");
    }
    foreach (q('SELECT estado, COUNT(*) n FROM tickets GROUP BY estado')->fetchAll() as $r) $g('cafe_tickets', 'Tickets por estado', (int)$r['n'], "estado=\"{$r['estado']}\"");
    foreach (q('SELECT estado, COUNT(*) n FROM pedidos GROUP BY estado')->fetchAll() as $r) $g('cafe_orders', 'Pedidos por estado', (int)$r['n'], "estado=\"{$r['estado']}\"");
    $g('cafe_orders_today', 'Pedidos registrados hoy', (int)q('SELECT COUNT(*) FROM pedidos WHERE DATE(creado) = CURDATE()')->fetchColumn());
    $g('cafe_low_stock_variants', 'Presentaciones con 3 piezas o menos', (int)q('SELECT COUNT(*) FROM presentaciones WHERE stock <= 3')->fetchColumn());
}
echo implode('', $out);
