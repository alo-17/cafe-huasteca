<?php
/** Pruebas unitarias sin dependencias (no requieren servidor ni base de datos). Uso: php tests/unit.php */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/data.php';

$ok = 0; $fail = 0;
function check(string $name, bool $cond) { global $ok, $fail; if ($cond) { $ok++; echo "  ✓ $name\n"; } else { $fail++; echo "  ✗ $name\n"; } }

echo "Utilidades\n";
check('slugify quita acentos y espacios', slugify('Café de Olla Huasteco') === 'cafe-de-olla-huasteco');
check('slugify con ñ', slugify('Tueste oscuro de montaña') === 'tueste-oscuro-de-montana');
check('e() escapa HTML', e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
check('money() formatea MXN', money(1234.4) === '$1,234');
check('money2() con centavos', money2(99.5) === '$99.50');
check('clean() recorta y elimina control', clean("  hola\x07 ", 10) === 'hola');
check('clean() respeta el máximo', mb_strlen(clean(str_repeat('á', 50), 20)) === 20);
check('valid_email acepta correo válido', valid_email('cliente@ejemplo.mx'));
check('valid_email rechaza inválido', !valid_email('cliente@'));

echo "Seguridad del contenido del blog\n";
$h = safe_html('<p onclick="x()">Hola</p><script>alert(1)</script><a href="javascript:alert(1)">x</a><img src=x onerror=y>');
check('safe_html elimina <script>', !str_contains($h, '<script'));
check('safe_html elimina manejadores on*', !str_contains($h, 'onclick'));
check('safe_html neutraliza javascript:', !str_contains($h, 'javascript:'));
check('safe_html elimina <img>', !str_contains($h, '<img'));
check('safe_html conserva párrafos', str_contains($h, '<p>Hola</p>'));

echo "Rutas\n";
check('url() agrega ruta base', str_ends_with(url('cafes/x/'), 'cafes/x/'));
check('abs_url() es absoluta', str_starts_with(abs_url('tienda/'), 'http'));

echo "Catálogos ITIL\n";
check('7 categorías de tickets', count(TICKET_CATEGORIAS) === 7);
check('5 estados de tickets', array_keys(TICKET_ESTADOS) === ['abierto', 'en_proceso', 'pendiente', 'resuelto', 'cerrado']);

echo "\n$ok correctas, $fail con error\n";
exit($fail ? 1 : 0);
