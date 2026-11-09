<?php
/**
 * Regreso desde la pasarela: /pago/<mercadopago|paypal|tarjeta>/?folio=...
 * Verifica el pago consultando al proveedor y redirige a la confirmación del pedido con el resultado.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/shop.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/payments.php';

$metodo = (string)($_GET['proveedor'] ?? '');
$o = q('SELECT * FROM pedidos WHERE folio = ?', [strtoupper(clean($_GET['folio'] ?? '', 20))])->fetch();
if (!$o || !in_array($metodo, PAGOS_EN_LINEA, true) || $o['metodo_pago'] !== $metodo) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
try { $r = pay_verify($o, $_GET); }
catch (Throwable $e) { error_log('[PAGO] ' . $e->getMessage()); $r = ['estado' => 'error', 'mensaje' => 'No pudimos confirmar el pago todavía. Si se te cobró, lo verás reflejado en unos minutos.']; }
// La sesión de quien compró conserva el acceso al pedido (la cookie viaja al volver de la pasarela).
// Si se perdió (otro navegador), no se revela el pedido: se envía al seguimiento por folio + correo.
if (!order_can_view($o)) { header('Location: ' . url('seguimiento/'), true, 303); exit; }
$_SESSION['pago_msg'][$o['folio']] = $r;
header('Location: ' . url('pedido/' . $o['folio'] . '/') . '?pago=' . $r['estado'], true, 303);
