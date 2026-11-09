<?php
// Reintentar (o cambiar de método) el pago en línea de un pedido pendiente. Solo su dueño.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
require __DIR__ . '/../includes/orders.php';
require __DIR__ . '/../includes/payments.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$in = input();
$o = q('SELECT * FROM pedidos WHERE folio = ?', [strtoupper(clean($in['folio'] ?? '', 20))])->fetch();
if (!$o || !order_can_view($o)) json_err('Pedido no encontrado', 404);
if ($o['estado'] !== 'pendiente_pago') json_err('Este pedido ya no tiene un pago pendiente.', 409);
$metodo = (string)($in['metodo'] ?? $o['metodo_pago']);
if (!in_array($metodo, PAGOS_EN_LINEA, true) || !isset(pay_available()[$metodo])) json_err('Ese método de pago no está disponible.', 422);
if ($metodo !== $o['metodo_pago']) {
    q('UPDATE pedidos SET metodo_pago = ? WHERE id = ?', [$metodo, $o['id']]);
    q('INSERT INTO pedido_historial (pedido_id, estado, nota) VALUES (?,?,?)', [$o['id'], 'pendiente_pago', 'Cambio de método de pago a ' . METODOS_PAGO[$metodo]]);
    $o['metodo_pago'] = $metodo;
}
try { json_out(['redirect' => pay_create($o)]); }
catch (RuntimeException $e) { json_err($e->getMessage(), 502); }
