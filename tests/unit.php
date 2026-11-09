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

echo "Rastreador de envío\n";
require __DIR__ . '/../includes/orders.php';
$base = ['folio' => 'CH-T', 'estado' => 'pagado', 'envio_clave' => 'estandar', 'envio_nombre' => 'Envío estándar', 'metodo_pago' => 'mercadopago',
    'pagado_en' => '2026-11-09 10:00:00', 'creado' => '2026-11-09 09:55:00', 'ciudad' => 'Pachuca', 'estado_dir' => 'Hidalgo',
    'nombre' => 'A', 'direccion' => 'B', 'cp' => '42000', 'guia' => null, 'paqueteria' => null, 'items' => [], 'historial' => [
        ['estado' => 'pendiente_pago', 'nota' => 'Pedido creado', 'creado' => '2026-11-09 09:55:00'],
        ['estado' => 'pagado', 'nota' => 'Pago aprobado (mercadopago)', 'creado' => '2026-11-09 10:00:00']]];
$tr = order_track($base, strtotime('2026-11-10 12:00'));
check('pagado: etapa 1 actual, resto pendiente', array_column($tr['steps'], 'state') === ['now', 'todo', 'todo', 'todo']);
check('fecha estimada en días hábiles (lun 9 nov + 3 a 6 → 12 al 17)', $tr['eta']['text'] === 'Llega entre el 12 y 17 de noviembre');
check('después de la fecha máxima se marca "Demorado"', order_track($base, strtotime('2026-11-18 08:00'))['eta']['tag'] === 'Demorado');
check('rango entre meses', rango_fechas(strtotime('2026-11-28'), strtotime('2026-12-03')) === 'entre el 28 de noviembre y el 3 de diciembre');
$tr = order_track(['estado' => 'enviado', 'historial' => array_merge($base['historial'], [
    ['estado' => 'preparando', 'nota' => 'Actualizado por Admin', 'creado' => '2026-11-10 09:00:00'],
    ['estado' => 'enviado', 'nota' => 'Salió con J&T', 'creado' => '2026-11-11 09:00:00']])] + $base);
check('enviado: 2 etapas hechas y "En camino" actual', array_column($tr['steps'], 'state') === ['done', 'done', 'now', 'todo']);
check('las notas automáticas no se muestran al cliente', $tr['steps'][1]['notas'] === [] && $tr['steps'][2]['notas'] === ['Salió con J&T']);
$tr = order_track(['estado' => 'pendiente_pago', 'pagado_en' => null] + $base);
check('pendiente de pago: etapa en espera, sin fecha estimada de llegada', $tr['steps'][0]['state'] === 'wait' && $tr['eta']['tag'] === 'Pendiente');
$tr = order_track(['estado' => 'pendiente_pago', 'pagado_en' => null, 'metodo_pago' => 'contra_entrega', 'envio_clave' => 'recoger'] + $base);
check('recoger + contra entrega: confirmado y etapa "Listo para recoger"', $tr['steps'][0]['state'] === 'now' && $tr['steps'][2]['label'] === 'Listo para recoger');
$html = order_tracker(['estado' => 'cancelado'] + $base);
check('cancelado: sin barra de progreso', str_contains($html, 'Pedido cancelado') && !str_contains($html, 'trk__bar'));
check('el HTML escapa la guía', str_contains(order_tracker(['estado' => 'enviado', 'guia' => '<x>'] + $base), 'data-copy="&lt;x&gt;"'));

echo "\n$ok correctas, $fail con error\n";
exit($fail ? 1 : 0);
