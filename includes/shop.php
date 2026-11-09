<?php
/**
 * Lógica de comercio: el servidor recalcula SIEMPRE precios, existencias, cupones y envío.
 * Lo que manda el navegador (precio, nombre) se ignora; solo se usa presentacion_id + cantidad.
 */

/** @param array $items [['pid'=>int,'q'=>int], ...] */
function price_cart(array $items, string $cupon = '', string $envioClave = ''): array {
    $wanted = [];
    foreach ($items as $i) {
        $pid = (int)($i['pid'] ?? 0); $qty = (int)($i['q'] ?? 0);
        if ($pid > 0 && $qty > 0) $wanted[$pid] = min(99, ($wanted[$pid] ?? 0) + $qty);
    }
    $lines = []; $warnings = []; $subtotal = 0.0;
    if ($wanted) {
        $rows = q('SELECT pr.id pid, pr.etiqueta, pr.precio, pr.stock, p.id producto_id, p.nombre, p.slug, p.imagen
                   FROM presentaciones pr JOIN productos p ON p.id = pr.producto_id
                   WHERE p.activo = 1 AND pr.id IN (' . implode(',', array_fill(0, count($wanted), '?')) . ')', array_keys($wanted))->fetchAll();
        $byId = array_column($rows, null, 'pid');
        foreach ($wanted as $pid => $qty) {
            $r = $byId[$pid] ?? null;
            if (!$r) { $warnings[] = 'Un producto de tu carrito ya no está disponible y se quitó.'; continue; }
            if ($r['stock'] <= 0) { $warnings[] = "{$r['nombre']} ({$r['etiqueta']}) se agotó y se quitó del carrito."; continue; }
            if ($qty > $r['stock']) { $warnings[] = "Solo hay {$r['stock']} de {$r['nombre']} ({$r['etiqueta']}); ajustamos la cantidad."; $qty = (int)$r['stock']; }
            $lt = round($r['precio'] * $qty, 2);
            $subtotal += $lt;
            $lines[] = ['pid' => (int)$pid, 'productId' => (int)$r['producto_id'], 'name' => $r['nombre'], 'label' => $r['etiqueta'], 'slug' => $r['slug'],
                'img' => $r['imagen'], 'price' => (float)$r['precio'], 'q' => $qty, 'total' => $lt, 'stock' => (int)$r['stock']];
        }
    }

    // Cupón
    $descuento = 0.0; $cuponInfo = null;
    $cupon = strtoupper(clean($cupon, 30));
    if ($cupon !== '') {
        $c = q('SELECT * FROM cupones WHERE codigo = ? AND activo = 1', [$cupon])->fetch();
        if (!$c) $cuponInfo = ['ok' => false, 'msg' => 'El cupón no existe o no está activo.'];
        elseif ($c['vigente_hasta'] && $c['vigente_hasta'] < date('Y-m-d')) $cuponInfo = ['ok' => false, 'msg' => 'El cupón ya venció.'];
        elseif ($c['usos_max'] !== null && $c['usos'] >= $c['usos_max']) $cuponInfo = ['ok' => false, 'msg' => 'El cupón alcanzó su límite de usos.'];
        elseif ($subtotal < $c['minimo']) $cuponInfo = ['ok' => false, 'msg' => 'Este cupón aplica en compras desde ' . money($c['minimo']) . '.'];
        else {
            $descuento = $c['tipo'] === 'porcentaje' ? round($subtotal * $c['valor'] / 100, 2) : min((float)$c['valor'], $subtotal);
            $cuponInfo = ['ok' => true, 'codigo' => $c['codigo'], 'msg' => $c['descripcion'] ?: 'Cupón aplicado'];
        }
    }

    // Envío
    $envios = q('SELECT clave, nombre, descripcion, costo, gratis_desde FROM metodos_envio WHERE activo = 1 ORDER BY orden')->fetchAll();
    $base = $subtotal - $descuento;
    foreach ($envios as &$m) {
        $m['costo_final'] = ($m['gratis_desde'] !== null && $base >= $m['gratis_desde']) ? 0.0 : (float)$m['costo'];
    }
    unset($m);
    $envio = null;
    foreach ($envios as $m) if ($m['clave'] === $envioClave) $envio = $m;
    if (!$envio && $envios) $envio = $envios[0];
    $costoEnvio = $lines && $envio ? $envio['costo_final'] : 0.0;

    return [
        'lineas' => $lines, 'avisos' => $warnings, 'subtotal' => round($subtotal, 2), 'descuento' => round($descuento, 2),
        'cupon' => $cuponInfo, 'envios' => $envios, 'envio' => $envio ? $envio['clave'] : null, 'envio_costo' => $costoEnvio,
        'total' => round(max(0, $subtotal - $descuento) + $costoEnvio, 2),
    ];
}

function new_folio(string $prefix, int $id): string { return sprintf('%s-%s-%05d', $prefix, date('y'), $id); }

/** Envía un correo, o lo guarda en logs/mail.log si el correo no está configurado (desarrollo). */
function send_mail(string $to, string $subject, string $body): bool {
    if (cfg('MAIL_ENABLED')) {
        $headers = 'From: Café Huasteca <' . cfg('MAIL_FROM') . ">\r\nContent-Type: text/plain; charset=UTF-8";
        $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
        if ($ok) return true;
        error_log("[MAIL] No se pudo enviar a $to: $subject");
    }
    @file_put_contents(ROOT . '/logs/mail.log', '[' . date('c') . "] Para: $to\nAsunto: $subject\n$body\n" . str_repeat('-', 60) . "\n", FILE_APPEND | LOCK_EX);
    return false;
}
