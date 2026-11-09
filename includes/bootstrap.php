<?php
/**
 * Arranque común: configuración, sesión segura, conexión PDO, cabeceras de seguridad,
 * protección CSRF, bitácora de peticiones (monitoreo) y utilidades.
 */
declare(strict_types=1);

if (defined('ROOT')) return;   // ya se cargó (evita "Cannot redeclare" si un archivo lo incluye dos veces)
define('ROOT', dirname(__DIR__));
$GLOBALS['CFG'] = require ROOT . '/config/config.php';
define('APP_START', microtime(true));

function cfg(string $k) { return $GLOBALS['CFG'][$k] ?? null; }
function is_dev(): bool { return cfg('APP_ENV') !== 'production'; }

// ---------- Errores y bitácoras ----------
@mkdir(ROOT . '/logs', 0775, true);
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/logs/php-error.log');
ini_set('display_errors', is_dev() ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('America/Mexico_City');
mb_internal_encoding('UTF-8');

// Bitácora JSON por petición (la lee metrics.php)
register_shutdown_function(function () {
    $err = error_get_last();
    $status = http_response_code() ?: 200;
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) $status = 500;
    $line = json_encode([
        'ts' => date('c'), 'm' => $_SERVER['REQUEST_METHOD'] ?? 'CLI',
        'p' => strtok($_SERVER['REQUEST_URI'] ?? '', '?'), 's' => $status,
        'ms' => round((microtime(true) - APP_START) * 1000, 1), 'mem' => memory_get_peak_usage(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if (PHP_SAPI !== 'cli') @file_put_contents(ROOT . '/logs/requests.log', $line . "\n", FILE_APPEND | LOCK_EX);
});

// ---------- Ruta base ----------
function base_path(): string {
    static $b = null;
    if ($b !== null) return $b;
    if (cfg('BASE_PATH')) return $b = '/' . trim(cfg('BASE_PATH'), '/') . (trim(cfg('BASE_PATH'), '/') ? '/' : '');
    $doc = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root = str_replace('\\', '/', (string)realpath(ROOT));
    $rel = ($doc && stripos($root, $doc) === 0) ? trim(substr($root, strlen($doc)), '/') : '';
    return $b = '/' . ($rel !== '' ? $rel . '/' : '');
}
/** URL relativa al sitio: url('cafes/x/') => /cafe-huasteca/cafes/x/ */
function url(string $p = ''): string { return base_path() . ltrim($p, '/'); }
/** URL de un archivo estático con su versión (fecha de modificación): si cambia, el navegador lo vuelve a descargar */
function asset(string $p): string {
    $f = ROOT . '/' . ltrim($p, '/');
    return url($p) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
/** URL absoluta para canonical/OG/sitemap */
function abs_url(string $p = ''): string { return rtrim((string)cfg('SITE_URL'), '/') . '/' . ltrim($p, '/'); }

// ---------- Sesión y cabeceras ----------
if (PHP_SAPI !== 'cli') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('CHSESSID');
    session_set_cookie_params(['lifetime' => 0, 'path' => base_path(), 'httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

    header('Cache-Control: no-cache, must-revalidate');   // el HTML siempre se pide de nuevo (los assets sí se cachean)
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    $ga = 'https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://www.googletagmanager.com; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
        . "img-src 'self' data: $ga; connect-src 'self' $ga; media-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    if ($https) header('Strict-Transport-Security: max-age=31536000');
}

// ---------- Base de datos ----------
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', cfg('DB_HOST'), cfg('DB_PORT'), cfg('DB_NAME'));
        $pdo = new PDO($dsn, cfg('DB_USER'), cfg('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '-06:00'");
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }

// ---------- Utilidades ----------
function e($s): string { return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money($n): string { return '$' . number_format((float)$n, 0, '.', ',') ; }
function money2($n): string { return '$' . number_format((float)$n, 2, '.', ','); }
function clean(?string $s, int $max = 255): string {
    $s = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$s));
    return mb_substr($s, 0, $max);
}
function valid_email(string $e): bool { return (bool)filter_var($e, FILTER_VALIDATE_EMAIL) && mb_strlen($e) <= 190; }
function slugify(string $s): string {
    $s = strtolower(strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n','Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ñ'=>'n']));
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}
function csrf_token(): string { return $_SESSION['csrf'] ?? ''; }
/** Límite de intentos fallidos por IP (no se puede evitar borrando cookies). $key distingue el formulario. */
function too_many_fails(string $key, int $max = 10, int $minutes = 15): bool {
    return (int)q('SELECT COUNT(*) FROM intentos_login WHERE ip = ? AND correo = ? AND creado > NOW() - INTERVAL ' . $minutes . ' MINUTE',
        [client_ip(), $key])->fetchColumn() >= $max;
}
function record_fail(string $key): void { q('INSERT INTO intentos_login (ip, correo) VALUES (?, ?)', [client_ip(), $key]); }
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45); }

// ---------- Usuarios ----------
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return (current_user()['rol'] ?? '') === 'admin'; }
function login_user(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'nombre' => $u['nombre'], 'correo' => $u['correo'], 'rol' => $u['rol']];
    q('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?', [$u['id']]);
}

// ---------- API JSON ----------
function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function json_err(string $msg, int $code = 400): void { json_out(['error' => $msg], $code); }
function input(): array {
    static $d = null;
    if ($d === null) {
        $d = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($d)) $d = $_POST;
    }
    return $d;
}
/** Todas las peticiones que modifican datos deben traer el token CSRF de la sesión. */
function api_boot(): string {
    set_exception_handler(function (Throwable $e) {
        error_log('[API] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        json_out(['error' => 'Ocurrió un error en el servidor. Intenta de nuevo.'] + (is_dev() ? ['detalle' => $e->getMessage()] : []), 500);
    });
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($m !== 'GET') {
        $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? (input()['_csrf'] ?? '');
        if (!is_string($t) || !hash_equals(csrf_token(), $t)) json_err('La sesión expiró. Recarga la página e intenta de nuevo.', 403);
    }
    return $m;
}
function require_login_api(): array { $u = current_user(); if (!$u) json_err('Inicia sesión para continuar', 401); return $u; }
function require_admin_api(): void { if (!is_admin()) json_err('Solo administradores', 403); }

// ---------- Catálogos de etiquetas ----------
const ESTADOS_PEDIDO = ['pendiente_pago' => 'Pendiente de pago', 'pagado' => 'Pagado', 'preparando' => 'En preparación',
    'enviado' => 'Enviado', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];
const METODOS_PAGO = ['mercadopago' => 'Mercado Pago', 'paypal' => 'PayPal', 'tarjeta' => 'Tarjeta de crédito o débito',
    'transferencia' => 'Transferencia bancaria', 'contra_entrega' => 'Pago contra entrega (Huejutla)'];
const PAGOS_EN_LINEA = ['mercadopago', 'paypal', 'tarjeta'];
const PAQUETERIAS = ['estafeta' => 'Estafeta', 'dhl' => 'DHL Express', 'fedex' => 'FedEx', 'jt' => 'J&T Express',
    'paquetexpress' => 'Paquetexpress', '99minutos' => '99 Minutos', 'correos' => 'Correos de México', 'propia' => 'Reparto de Café Huasteca'];
/** Días hábiles de entrega por método de envío (mín., máx.); deben coincidir con la descripción de metodos_envio. */
const ENVIO_DIAS = ['estandar' => [3, 6], 'express' => [1, 3]];
const TICKET_CATEGORIAS = ['pedidos' => 'Problemas con pedidos', 'pagos' => 'Problemas con pagos', 'productos' => 'Problemas con productos',
    'acceso' => 'Problemas de acceso', 'devoluciones' => 'Devoluciones', 'general' => 'Consultas generales', 'tecnico' => 'Problemas técnicos'];
const TICKET_ESTADOS = ['abierto' => 'Abierto', 'en_proceso' => 'En proceso', 'pendiente' => 'Pendiente', 'resuelto' => 'Resuelto', 'cerrado' => 'Cerrado'];
const TICKET_PRIORIDADES = ['baja' => 'Baja', 'media' => 'Media', 'alta' => 'Alta', 'critica' => 'Crítica'];
const TUESTES = ['Claro' => 'claro', 'Medio' => 'medio', 'Oscuro' => 'oscuro'];
