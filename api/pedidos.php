<?php
/**
 * Crea un pedido. Transacción con bloqueo de existencias (SELECT … FOR UPDATE) para evitar sobreventa.
 * Los pagos en línea (Mercado Pago, PayPal, tarjeta) se crean en includes/payments.php y se pagan en la página del proveedor.
 */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
require __DIR__ . '/../includes/payments.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$in = input();
$u = current_user();

// ---- Validación de datos del cliente
$d = [
    'nombre' => clean($in['nombre'] ?? '', 120), 'correo' => mb_strtolower(clean($in['correo'] ?? '', 190)),
    'telefono' => preg_replace('/[^\d+]/', '', (string)($in['telefono'] ?? '')), 'direccion' => clean($in['direccion'] ?? ''),
    'cp' => clean($in['cp'] ?? '', 5), 'ciudad' => clean($in['ciudad'] ?? '', 80), 'estado' => clean($in['estado'] ?? '', 60),
    'notas' => clean($in['notas'] ?? '', 500),
];
$errs = [];
if (mb_strlen($d['nombre']) < 3) $errs[] = 'nombre completo';
if (!valid_email($d['correo'])) $errs[] = 'correo';
if (strlen(preg_replace('/\D/', '', $d['telefono'])) < 10) $errs[] = 'teléfono de 10 dígitos';
if (mb_strlen($d['direccion']) < 5) $errs[] = 'dirección';
if (!preg_match('/^\d{5}$/', $d['cp'])) $errs[] = 'código postal de 5 dígitos';
if (mb_strlen($d['ciudad']) < 2) $errs[] = 'ciudad';
if (mb_strlen($d['estado']) < 2) $errs[] = 'estado';
if ($errs) json_err('Revisa: ' . implode(', ', $errs) . '.', 422);

$pago = (string)($in['pago'] ?? '');
if (!isset(METODOS_PAGO[$pago])) json_err('Selecciona un método de pago', 422);
if (in_array($pago, PAGOS_EN_LINEA, true) && !isset(pay_available()[$pago])) json_err(METODOS_PAGO[$pago] . ' aún no está disponible. Elige otro método.', 422);
$envio = (string)($in['envio'] ?? '');
if ($pago === 'contra_entrega' && $envio !== 'recoger') json_err('El pago contra entrega solo aplica al recoger en Huejutla.', 422);

$items = is_array($in['items'] ?? null) ? $in['items'] : [];
$pdo = db();
$pdo->beginTransaction();
try {
    // Bloquea las filas de existencias de las presentaciones del carrito
    $pids = array_values(array_filter(array_map(fn($i) => (int)($i['pid'] ?? 0), $items)));
    if (!$pids) { $pdo->rollBack(); json_err('Tu carrito está vacío', 422); }
    q('SELECT id FROM presentaciones WHERE id IN (' . implode(',', array_fill(0, count($pids), '?')) . ') FOR UPDATE', $pids);

    $c = price_cart($items, (string)($in['cupon'] ?? ''), $envio);
    if (!$c['lineas']) { $pdo->rollBack(); json_err('Tu carrito está vacío o los productos se agotaron', 422); }
    if ($c['avisos']) { $pdo->rollBack(); json_out(['error' => 'Tu carrito cambió: ' . implode(' ', $c['avisos']), 'avisos' => $c['avisos']], 409); }
    if (!empty($in['cupon']) && !($c['cupon']['ok'] ?? false)) { $pdo->rollBack(); json_err($c['cupon']['msg'] ?? 'Cupón no válido', 422); }
    $env = null;
    foreach ($c['envios'] as $e) if ($e['clave'] === $c['envio']) $env = $e;
    if (!$env) { $pdo->rollBack(); json_err('Selecciona un método de envío', 422); }

    q('INSERT INTO pedidos (usuario_id, nombre, correo, telefono, direccion, cp, ciudad, estado_dir, envio_clave, envio_nombre, envio_costo,
        metodo_pago, subtotal, descuento, cupon_codigo, total, notas) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $u['id'] ?? null, $d['nombre'], $d['correo'], $d['telefono'], $d['direccion'], $d['cp'], $d['ciudad'], $d['estado'],
        $env['clave'], $env['nombre'], $c['envio_costo'], $pago, $c['subtotal'], $c['descuento'],
        ($c['cupon']['ok'] ?? false) ? $c['cupon']['codigo'] : null, $c['total'], $d['notas']]);
    $id = (int)$pdo->lastInsertId();
    $folio = new_folio('CH', $id);
    q('UPDATE pedidos SET folio = ? WHERE id = ?', [$folio, $id]);

    foreach ($c['lineas'] as $l) {
        q('INSERT INTO pedido_detalle (pedido_id, producto_id, presentacion_id, nombre, presentacion, cantidad, precio_unit) VALUES (?,?,?,?,?,?,?)',
            [$id, $l['productId'], $l['pid'], $l['name'], $l['label'], $l['q'], $l['price']]);
        q('UPDATE presentaciones SET stock = stock - ? WHERE id = ? AND stock >= ?', [$l['q'], $l['pid'], $l['q']]);
        q('UPDATE productos SET ventas = ventas + ? WHERE id = ?', [$l['q'], $l['productId']]);
    }
    if ($c['cupon']['ok'] ?? false) q('UPDATE cupones SET usos = usos + 1 WHERE codigo = ?', [$c['cupon']['codigo']]);
    q('INSERT INTO pedido_historial (pedido_id, estado, nota) VALUES (?, ?, ?)', [$id, 'pendiente_pago', 'Pedido recibido']);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

$_SESSION['pedidos'][] = $folio;
$lineas = implode("\n", array_map(fn($l) => "- {$l['q']} × {$l['name']} ({$l['label']}): " . money2($l['total']), $c['lineas']));
send_mail($d['correo'], "Recibimos tu pedido $folio · Café Huasteca",
    "Hola {$d['nombre']}:\n\nGracias por tu compra. Tu folio es $folio.\n\n$lineas\nEnvío: " . money2($c['envio_costo']) . "\nTotal: " . money2($c['total'])
    . "\n\nMétodo de pago: " . METODOS_PAGO[$pago] . "\nConsulta tu pedido en " . abs_url('seguimiento/') . "\n");

// Pago en línea: se crea el cobro en la pasarela y el navegador se redirige a su página segura.
// Si la pasarela falla, el pedido queda apartado y el cliente puede reintentar desde la confirmación.
$resp = ['folio' => $folio, 'total' => $c['total']];
if (in_array($pago, PAGOS_EN_LINEA, true)) {
    try { $resp['redirect'] = pay_create(order_row($folio)); }
    catch (RuntimeException $e) { $resp['aviso_pago'] = $e->getMessage(); }
}
json_out($resp, 201);

function order_row(string $folio): array { return q('SELECT * FROM pedidos WHERE folio = ?', [$folio])->fetch(); }
