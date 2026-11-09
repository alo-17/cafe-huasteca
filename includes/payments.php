<?php
/**
 * Pasarelas de pago en línea: Mercado Pago (Checkout Pro), PayPal (Orders v2) y tarjeta de crédito/débito (Stripe Checkout).
 *
 * Seguridad:
 *  - Los datos de tarjeta NUNCA pasan por este servidor: el cliente paga en la página segura de cada proveedor.
 *  - El monto sale siempre de la base de datos (no del navegador).
 *  - Un pago solo se da por bueno después de CONSULTARLO a la API del proveedor y comparar folio, monto y moneda.
 *  - Simulador (PAYMENTS_SIMULATE) para demostraciones sin cuentas; está bloqueado en producción.
 */

const PAY_LABELS = ['mercadopago' => 'Mercado Pago', 'paypal' => 'PayPal', 'tarjeta' => 'Tarjeta (Stripe)'];

/** ¿Qué métodos en línea están disponibles? ['mercadopago' => 'real'|'simulado', ...] */
function pay_available(): array {
    $real = [
        'mercadopago' => (string)cfg('MP_ACCESS_TOKEN') !== '',
        'paypal'      => (string)cfg('PAYPAL_CLIENT_ID') !== '' && (string)cfg('PAYPAL_SECRET') !== '',
        'tarjeta'     => (string)cfg('STRIPE_SECRET_KEY') !== '',
    ];
    $out = [];
    foreach ($real as $k => $ok) if ($ok) $out[$k] = 'real'; elseif (cfg('PAYMENTS_SIMULATE')) $out[$k] = 'simulado';
    return $out;
}

/** Petición HTTP JSON (o form-urlencoded para Stripe). Devuelve [código, arreglo]. */
function pay_http(string $method, string $url, array $headers, $body = null, bool $form = false): array {
    $ch = curl_init($url);
    $h = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        $h[] = $form ? 'Content-Type: application/x-www-form-urlencoded' : 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, $form ? http_build_query($body) : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $h,
        CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) { error_log("[PAGO] Error de red con $url: $err"); return [0, []]; }
    return [$code, json_decode((string)$raw, true) ?: []];
}

function pay_log(int $pedidoId, string $prov, ?string $ref, string $estado, ?float $monto = null, string $detalle = ''): void {
    q('INSERT INTO pagos (pedido_id, proveedor, referencia, estado, monto, detalle) VALUES (?,?,?,?,?,?)',
        [$pedidoId, $prov, $ref, $estado, $monto, mb_substr($detalle, 0, 255)]);
}

/** Marca el pedido como pagado (idempotente: si ya estaba pagado no hace nada). */
function pay_mark_paid(array $o, string $prov, string $ref, float $monto): bool {
    if (abs($monto - (float)$o['total']) > 0.01) {
        pay_log((int)$o['id'], $prov, $ref, 'error', $monto, 'El monto pagado no coincide con el total del pedido');
        error_log("[PAGO] Monto distinto en {$o['folio']}: pagado $monto, total {$o['total']}");
        return false;
    }
    $pdo = db();
    $pdo->beginTransaction();
    $cur = q('SELECT estado FROM pedidos WHERE id = ? FOR UPDATE', [$o['id']])->fetchColumn();
    if ($cur !== 'pendiente_pago') { $pdo->commit(); return $cur !== 'cancelado'; }
    q("UPDATE pedidos SET estado = 'pagado', pago_proveedor = ?, pago_referencia = ?, pagado_en = NOW() WHERE id = ?", [$prov, $ref, $o['id']]);
    q('INSERT INTO pedido_historial (pedido_id, estado, nota) VALUES (?, ?, ?)', [$o['id'], 'pagado', 'Pago aprobado con ' . (PAY_LABELS[$o['metodo_pago']] ?? $prov) . " (ref. $ref)"]);
    pay_log((int)$o['id'], $prov, $ref, 'aprobado', $monto);
    $pdo->commit();
    if (function_exists('send_mail')) send_mail($o['correo'], "Pago recibido · pedido {$o['folio']}", "Hola {$o['nombre']}:\n\nRecibimos tu pago de " . money2($monto) . " para el pedido {$o['folio']}. Ya estamos preparando tu café.\n\nSeguimiento: " . abs_url('seguimiento/') . "\n");
    return true;
}

/**
 * Crea el pago en la pasarela y devuelve la URL a la que se redirige al cliente.
 * @throws RuntimeException con un mensaje apto para mostrar al cliente
 */
function pay_create(array $o): string {
    $metodo = $o['metodo_pago'];
    $modo = pay_available()[$metodo] ?? null;
    if (!$modo) throw new RuntimeException('Este método de pago no está disponible por ahora.');
    $folio = $o['folio']; $total = round((float)$o['total'], 2);
    $ret = fn(string $prov) => abs_url("pago/$prov/") . '?folio=' . rawurlencode($folio);
    $https = str_starts_with((string)cfg('SITE_URL'), 'https://');

    if ($modo === 'simulado') {
        $tok = bin2hex(random_bytes(16));
        $_SESSION['pago_sim'][$folio] = $tok;
        pay_log((int)$o['id'], 'simulado-' . $metodo, $tok, 'creado', $total, 'Simulador de pagos (sin cobro real)');
        return url('pago-simulado/') . '?folio=' . rawurlencode($folio) . '&t=' . $tok;
    }

    if ($metodo === 'mercadopago') {
        $pref = ['items' => [['id' => $folio, 'title' => "Pedido $folio · Café Huasteca", 'quantity' => 1, 'currency_id' => 'MXN', 'unit_price' => $total]],
            'payer' => ['name' => $o['nombre'], 'email' => $o['correo']], 'external_reference' => $folio,
            'back_urls' => ['success' => $ret('mercadopago'), 'failure' => $ret('mercadopago'), 'pending' => $ret('mercadopago')],
            'statement_descriptor' => 'CAFE HUASTECA'];
        if ($https) { $pref['auto_return'] = 'approved'; $pref['notification_url'] = abs_url('api/webhook.php?proveedor=mercadopago'); }
        [$code, $r] = pay_http('POST', 'https://api.mercadopago.com/checkout/preferences', ['Authorization: Bearer ' . cfg('MP_ACCESS_TOKEN'), 'X-Idempotency-Key: ' . $folio . '-' . time()], $pref);
        $isTest = str_starts_with((string)cfg('MP_ACCESS_TOKEN'), 'TEST-');
        $link = $isTest ? ($r['sandbox_init_point'] ?? $r['init_point'] ?? '') : ($r['init_point'] ?? '');
        if ($code >= 300 || !$link) { pay_log((int)$o['id'], 'mercadopago', null, 'error', $total, 'HTTP ' . $code . ' ' . ($r['message'] ?? '')); throw new RuntimeException('Mercado Pago no respondió. Intenta de nuevo o elige otro método.'); }
        pay_log((int)$o['id'], 'mercadopago', $r['id'] ?? null, 'creado', $total);
        return $link;
    }

    if ($metodo === 'paypal') {
        try { $tok = paypal_token(); }
        catch (RuntimeException $e) { pay_log((int)$o['id'], 'paypal', null, 'error', $total, 'No se obtuvo token OAuth: revisa PAYPAL_CLIENT_ID / PAYPAL_SECRET / PAYPAL_MODE'); throw new RuntimeException('PayPal no respondió. Intenta de nuevo o elige otro método.'); }
        $body = ['intent' => 'CAPTURE', 'purchase_units' => [['reference_id' => $folio, 'custom_id' => $folio, 'description' => "Pedido $folio · Café Huasteca",
            'amount' => ['currency_code' => 'MXN', 'value' => number_format($total, 2, '.', '')]]],
            'payment_source' => ['paypal' => ['experience_context' => ['brand_name' => 'Café Huasteca', 'locale' => 'es-MX', 'shipping_preference' => 'NO_SHIPPING',
                'user_action' => 'PAY_NOW', 'return_url' => $ret('paypal'), 'cancel_url' => $ret('paypal') . '&cancelado=1']]]];
        [$code, $r] = pay_http('POST', paypal_base() . '/v2/checkout/orders', ['Authorization: Bearer ' . $tok, 'PayPal-Request-Id: ' . $folio . '-' . time()], $body);
        $link = '';
        foreach ($r['links'] ?? [] as $l) if (in_array($l['rel'], ['payer-action', 'approve'], true)) $link = $l['href'];
        if ($code >= 300 || !$link) { pay_log((int)$o['id'], 'paypal', null, 'error', $total, 'HTTP ' . $code . ' ' . ($r['message'] ?? '')); throw new RuntimeException('PayPal no respondió. Intenta de nuevo o elige otro método.'); }
        pay_log((int)$o['id'], 'paypal', $r['id'], 'creado', $total);
        return $link;
    }

    // Tarjeta de crédito o débito: Stripe Checkout (página segura de Stripe, solo tarjetas)
    [$code, $r] = pay_http('POST', 'https://api.stripe.com/v1/checkout/sessions', ['Authorization: Bearer ' . cfg('STRIPE_SECRET_KEY'), 'Idempotency-Key: ' . $folio . '-' . time()], [
        'mode' => 'payment', 'payment_method_types' => ['card'], 'locale' => 'es-419', 'customer_email' => $o['correo'], 'client_reference_id' => $folio,
        'metadata' => ['folio' => $folio], 'line_items' => [['quantity' => 1, 'price_data' => ['currency' => 'mxn', 'unit_amount' => (int)round($total * 100),
            'product_data' => ['name' => "Pedido $folio · Café Huasteca"]]]],
        'success_url' => $ret('tarjeta') . '&session_id={CHECKOUT_SESSION_ID}', 'cancel_url' => $ret('tarjeta') . '&cancelado=1'], true);
    if ($code >= 300 || empty($r['url'])) { pay_log((int)$o['id'], 'stripe', null, 'error', $total, 'HTTP ' . $code . ' ' . ($r['error']['message'] ?? '')); throw new RuntimeException('El pago con tarjeta no está disponible en este momento. Intenta de nuevo o elige otro método.'); }
    pay_log((int)$o['id'], 'stripe', $r['id'], 'creado', $total);
    return $r['url'];
}

function paypal_base(): string { return cfg('PAYPAL_MODE') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com'; }
function paypal_token(): string {
    $ch = curl_init(paypal_base() . '/v1/oauth2/token');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_USERPWD => cfg('PAYPAL_CLIENT_ID') . ':' . cfg('PAYPAL_SECRET'), CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    $r = json_decode((string)curl_exec($ch), true) ?: [];
    curl_close($ch);
    if (empty($r['access_token'])) throw new RuntimeException('No se pudo conectar con PayPal. Revisa las llaves en la configuración.');
    return $r['access_token'];
}

/**
 * Verifica el pago al regresar de la pasarela (o desde un webhook) CONSULTANDO a la API del proveedor.
 * @return array ['estado' => 'aprobado'|'pendiente'|'rechazado'|'cancelado'|'error', 'mensaje' => string]
 */
function pay_verify(array $o, array $p): array {
    $metodo = $o['metodo_pago'];
    if ($o['estado'] !== 'pendiente_pago') return ['estado' => $o['estado'] === 'cancelado' ? 'cancelado' : 'aprobado', 'mensaje' => ''];
    if (!empty($p['cancelado'])) { pay_log((int)$o['id'], $metodo, null, 'cancelado'); return ['estado' => 'cancelado', 'mensaje' => 'Cancelaste el pago. Tu pedido sigue apartado: puedes intentarlo de nuevo.']; }

    if ($metodo === 'mercadopago') {
        $pid = preg_replace('/\D/', '', (string)($p['payment_id'] ?? $p['collection_id'] ?? ''));
        if (!$pid) return ['estado' => 'pendiente', 'mensaje' => 'Aún no recibimos la confirmación de Mercado Pago.'];
        [$code, $r] = pay_http('GET', "https://api.mercadopago.com/v1/payments/$pid", ['Authorization: Bearer ' . cfg('MP_ACCESS_TOKEN')]);
        if ($code !== 200 || ($r['external_reference'] ?? '') !== $o['folio'] || ($r['currency_id'] ?? '') !== 'MXN') return ['estado' => 'error', 'mensaje' => 'No pudimos verificar el pago.'];
        $st = $r['status'] ?? '';
        if ($st === 'approved') return pay_mark_paid($o, 'mercadopago', $pid, (float)$r['transaction_amount']) ? ['estado' => 'aprobado', 'mensaje' => ''] : ['estado' => 'error', 'mensaje' => 'El monto no coincide; revisaremos tu pago.'];
        if (in_array($st, ['pending', 'in_process', 'authorized'], true)) { pay_log((int)$o['id'], 'mercadopago', $pid, 'pendiente'); return ['estado' => 'pendiente', 'mensaje' => 'Tu pago está en proceso. Te avisaremos por correo cuando se acredite.']; }
        pay_log((int)$o['id'], 'mercadopago', $pid, 'rechazado', null, $r['status_detail'] ?? '');
        return ['estado' => 'rechazado', 'mensaje' => 'Mercado Pago rechazó el pago. Puedes intentarlo con otro medio.'];
    }

    if ($metodo === 'paypal') {
        $oid = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($p['token'] ?? '')));
        $own = $oid ? q("SELECT 1 FROM pagos WHERE pedido_id = ? AND proveedor = 'paypal' AND referencia = ?", [$o['id'], $oid])->fetchColumn() : false;
        if (!$own) return ['estado' => 'error', 'mensaje' => 'No pudimos verificar el pago de PayPal.'];
        $tok = paypal_token();
        [$code, $r] = pay_http('POST', paypal_base() . "/v2/checkout/orders/$oid/capture", ['Authorization: Bearer ' . $tok, 'PayPal-Request-Id: cap-' . $oid], new stdClass());
        if ($code === 422 && str_contains(json_encode($r), 'ORDER_ALREADY_CAPTURED')) [$code, $r] = pay_http('GET', paypal_base() . "/v2/checkout/orders/$oid", ['Authorization: Bearer ' . $tok]);
        $cap = $r['purchase_units'][0]['payments']['captures'][0] ?? null;
        if (($r['status'] ?? '') === 'COMPLETED' && $cap && ($cap['amount']['currency_code'] ?? '') === 'MXN' && ($r['purchase_units'][0]['reference_id'] ?? $o['folio']) === $o['folio'])
            return pay_mark_paid($o, 'paypal', $cap['id'], (float)$cap['amount']['value']) ? ['estado' => 'aprobado', 'mensaje' => ''] : ['estado' => 'error', 'mensaje' => 'El monto no coincide; revisaremos tu pago.'];
        pay_log((int)$o['id'], 'paypal', $oid, 'rechazado', null, 'HTTP ' . $code . ' ' . ($r['details'][0]['issue'] ?? $r['status'] ?? ''));
        return ['estado' => 'rechazado', 'mensaje' => 'PayPal no completó el pago. Puedes intentarlo de nuevo.'];
    }

    // tarjeta (Stripe)
    $sid = preg_replace('/[^A-Za-z0-9_]/', '', (string)($p['session_id'] ?? ''));
    if (!$sid) return ['estado' => 'pendiente', 'mensaje' => 'Aún no recibimos la confirmación del pago con tarjeta.'];
    [$code, $r] = pay_http('GET', "https://api.stripe.com/v1/checkout/sessions/$sid", ['Authorization: Bearer ' . cfg('STRIPE_SECRET_KEY')]);
    if ($code !== 200 || ($r['client_reference_id'] ?? '') !== $o['folio'] || strtolower($r['currency'] ?? '') !== 'mxn') return ['estado' => 'error', 'mensaje' => 'No pudimos verificar el pago con tarjeta.'];
    if (($r['payment_status'] ?? '') === 'paid') return pay_mark_paid($o, 'stripe', (string)($r['payment_intent'] ?? $sid), $r['amount_total'] / 100) ? ['estado' => 'aprobado', 'mensaje' => ''] : ['estado' => 'error', 'mensaje' => 'El monto no coincide; revisaremos tu pago.'];
    return ['estado' => 'pendiente', 'mensaje' => 'Tu pago con tarjeta aún no se confirma.'];
}
