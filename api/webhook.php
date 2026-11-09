<?php
/**
 * Notificaciones de las pasarelas (servidor a servidor). Confirman pagos aunque el cliente cierre el navegador.
 *   Mercado Pago: notification_url = /api/webhook.php?proveedor=mercadopago (se configura sola si SITE_URL es https)
 *   Stripe:       en el panel de Stripe → Webhooks → evento checkout.session.completed → /api/webhook.php?proveedor=stripe
 * Nunca se confía en el contenido recibido: se vuelve a consultar el pago a la API del proveedor (o se valida la firma).
 * PayPal se confirma al regresar el cliente (captura de la orden).
 */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
require __DIR__ . '/../includes/payments.php';
header('Content-Type: application/json');
$raw = (string)file_get_contents('php://input');
$prov = $_GET['proveedor'] ?? '';
$ok = fn() => exit('{"ok":true}');

if ($prov === 'mercadopago' && cfg('MP_ACCESS_TOKEN')) {
    $d = json_decode($raw, true) ?: [];
    $pid = preg_replace('/\D/', '', (string)($d['data']['id'] ?? $_GET['data_id'] ?? $_GET['id'] ?? ''));
    $type = $d['type'] ?? $_GET['type'] ?? $_GET['topic'] ?? '';
    if ($pid && $type === 'payment') {
        [$code, $r] = pay_http('GET', "https://api.mercadopago.com/v1/payments/$pid", ['Authorization: Bearer ' . cfg('MP_ACCESS_TOKEN')]);
        $o = $code === 200 ? q('SELECT * FROM pedidos WHERE folio = ?', [(string)($r['external_reference'] ?? '')])->fetch() : null;
        if ($o && $o['metodo_pago'] === 'mercadopago' && ($r['status'] ?? '') === 'approved' && ($r['currency_id'] ?? '') === 'MXN') pay_mark_paid($o, 'mercadopago', $pid, (float)$r['transaction_amount']);
    }
    $ok();
}

if ($prov === 'stripe' && cfg('STRIPE_WEBHOOK_SECRET')) {
    // Firma: Stripe-Signature: t=timestamp,v1=hmac_sha256(t.payload)
    $sig = []; foreach (explode(',', (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '')) as $kv) { [$k, $v] = array_pad(explode('=', $kv, 2), 2, ''); $sig[$k][] = $v; }
    $t = (int)($sig['t'][0] ?? 0);
    $expected = hash_hmac('sha256', $t . '.' . $raw, (string)cfg('STRIPE_WEBHOOK_SECRET'));
    $valid = $t && abs(time() - $t) < 300 && array_filter($sig['v1'] ?? [], fn($v) => hash_equals($expected, $v));
    if (!$valid) { http_response_code(400); exit('{"error":"firma no válida"}'); }
    $e = json_decode($raw, true) ?: [];
    if (($e['type'] ?? '') === 'checkout.session.completed') {
        $s = $e['data']['object'] ?? [];
        $o = q('SELECT * FROM pedidos WHERE folio = ?', [(string)($s['client_reference_id'] ?? '')])->fetch();
        if ($o && $o['metodo_pago'] === 'tarjeta' && ($s['payment_status'] ?? '') === 'paid' && strtolower($s['currency'] ?? '') === 'mxn')
            pay_mark_paid($o, 'stripe', (string)($s['payment_intent'] ?? $s['id']), $s['amount_total'] / 100);
    }
    $ok();
}

http_response_code(404);
echo '{"error":"proveedor no configurado"}';
