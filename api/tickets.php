<?php
/**
 * Mesa de ayuda (cliente). Flujo ITIL: registro → clasificación → priorización → asignación → diagnóstico → resolución → cierre.
 * Privacidad: un ticket solo se muestra a su dueño (sesión) o a quien presente folio + correo + código de acceso.
 */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
$m = api_boot();
$accion = $_GET['accion'] ?? '';
$in = input();
$u = current_user();

function ticket_public(array $t): array {
    $msgs = q('SELECT autor, nombre, mensaje, creado FROM ticket_mensajes WHERE ticket_id = ? ORDER BY id', [$t['id']])->fetchAll();
    $hist = q('SELECT etapa, detalle, creado FROM ticket_historial WHERE ticket_id = ? ORDER BY id', [$t['id']])->fetchAll();
    return ['folio' => $t['folio'], 'tipo' => $t['tipo'], 'categoria' => TICKET_CATEGORIAS[$t['categoria']], 'prioridad' => TICKET_PRIORIDADES[$t['prioridad']],
        'prioridad_clave' => $t['prioridad'], 'estado' => $t['estado'], 'estado_txt' => TICKET_ESTADOS[$t['estado']], 'asunto' => $t['asunto'],
        'descripcion' => $t['descripcion'], 'pedido' => $t['pedido_folio'], 'asignado' => $t['asignado_a'] ? 'Asignado a un agente' : 'Sin asignar',
        'solucion' => $t['solucion'], 'creado' => $t['creado'], 'actualizado' => $t['actualizado'], 'mensajes' => $msgs, 'historial' => $hist];
}
function ticket_owned(string $folio): ?array {
    $t = q('SELECT * FROM tickets WHERE folio = ?', [$folio])->fetch();
    if (!$t) return null;
    $u = current_user();
    if (is_admin() || ($u && (int)$t['usuario_id'] === $u['id']) || !empty($_SESSION['tickets'][$folio])) return $t;
    return null;
}

if ($accion === 'crear' && $m === 'POST') {
    $tipo = in_array($in['tipo'] ?? '', ['incidente', 'solicitud'], true) ? $in['tipo'] : '';
    $cat = (string)($in['categoria'] ?? ''); $prio = (string)($in['prioridad'] ?? 'media');
    $nombre = clean($in['nombre'] ?? ($u['nombre'] ?? ''), 120); $correo = mb_strtolower(clean($in['correo'] ?? ($u['correo'] ?? ''), 190));
    $asunto = clean($in['asunto'] ?? '', 160); $desc = clean($in['descripcion'] ?? '', 4000); $pedido = strtoupper(clean($in['pedido'] ?? '', 20));
    $err = [];
    if (!$tipo) $err[] = 'tipo';
    if (!isset(TICKET_CATEGORIAS[$cat])) $err[] = 'categoría';
    if (!isset(TICKET_PRIORIDADES[$prio])) $err[] = 'prioridad';
    if (mb_strlen($nombre) < 2) $err[] = 'nombre';
    if (!valid_email($correo)) $err[] = 'correo';
    if (mb_strlen($asunto) < 5) $err[] = 'asunto (mínimo 5 caracteres)';
    if (mb_strlen($desc) < 15) $err[] = 'descripción (mínimo 15 caracteres)';
    if ($err) json_err('Revisa: ' . implode(', ', $err) . '.', 422);
    if ($prio === 'critica' && $tipo === 'solicitud') $prio = 'alta';   // una solicitud no es crítica por definición
    // Límite anti-abuso: 5 tickets por hora por sesión
    $_SESSION['tk_times'] = array_filter($_SESSION['tk_times'] ?? [], fn($t) => $t > time() - 3600);
    if (count($_SESSION['tk_times']) >= 5) json_err('Registraste varios tickets en poco tiempo. Espera un momento.', 429);
    $_SESSION['tk_times'][] = time();

    $codigo = strtoupper(bin2hex(random_bytes(4)));   // 8 caracteres, se muestra una sola vez
    db()->beginTransaction();
    q('INSERT INTO tickets (usuario_id, nombre, correo, tipo, categoria, prioridad, asunto, descripcion, pedido_folio, codigo_hash) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$u['id'] ?? null, $nombre, $correo, $tipo, $cat, $prio, $asunto, $desc, $pedido ?: null, hash('sha256', $codigo)]);
    $id = (int)db()->lastInsertId();
    $folio = new_folio('TK', $id);
    q('UPDATE tickets SET folio = ? WHERE id = ?', [$folio, $id]);
    q('INSERT INTO ticket_historial (ticket_id, etapa, detalle, por) VALUES (?,?,?,?), (?,?,?,?), (?,?,?,?)', [
        $id, 'registro', 'Ticket registrado por el cliente (' . $tipo . ')', 'Cliente',
        $id, 'clasificacion', 'Categoría: ' . TICKET_CATEGORIAS[$cat], 'Cliente',
        $id, 'priorizacion', 'Prioridad inicial: ' . TICKET_PRIORIDADES[$prio], 'Cliente']);
    db()->commit();
    $_SESSION['tickets'][$folio] = true;
    send_mail($correo, "Ticket $folio registrado · Café Huasteca", "Hola $nombre:\n\nRegistramos tu " . $tipo . ": \"$asunto\".\nFolio: $folio\nCódigo de acceso: $codigo\n\nConsulta el estado en " . abs_url('mesa-de-ayuda/') . "\n");
    json_out(['folio' => $folio, 'codigo' => $codigo], 201);
}

if ($accion === 'consultar' && $m === 'POST') {
    $folio = strtoupper(clean($in['folio'] ?? '', 20)); $correo = mb_strtolower(clean($in['correo'] ?? '', 190)); $codigo = strtoupper(clean($in['codigo'] ?? '', 20));
    if (too_many_fails('#consulta-ticket')) json_err('Demasiados intentos fallidos. Espera 15 minutos.', 429);
    $t = q('SELECT * FROM tickets WHERE folio = ?', [$folio])->fetch();
    if (!$t || !hash_equals(mb_strtolower($t['correo']), $correo) || !hash_equals($t['codigo_hash'], hash('sha256', $codigo))) {
        record_fail('#consulta-ticket');
        json_err('No encontramos un ticket con esos datos. Revisa folio, correo y código.', 404);
    }
    $_SESSION['tickets'][$folio] = true;
    json_out(ticket_public($t));
}

if ($accion === 'ver' && $m === 'GET') {
    $t = ticket_owned(strtoupper(clean($_GET['folio'] ?? '', 20)));
    if (!$t) json_err('Ticket no encontrado', 404);
    json_out(ticket_public($t));
}

if ($accion === 'responder' && $m === 'POST') {
    $t = ticket_owned(strtoupper(clean($in['folio'] ?? '', 20)));
    if (!$t) json_err('Ticket no encontrado', 404);
    if ($t['estado'] === 'cerrado') json_err('El ticket está cerrado. Registra uno nuevo si lo necesitas.', 409);
    $msg = clean($in['mensaje'] ?? '', 4000);
    if (mb_strlen($msg) < 2) json_err('Escribe un mensaje');
    q('INSERT INTO ticket_mensajes (ticket_id, autor, nombre, mensaje) VALUES (?,?,?,?)', [$t['id'], 'cliente', $t['nombre'], $msg]);
    if (in_array($t['estado'], ['pendiente', 'resuelto'], true)) {
        q("UPDATE tickets SET estado = 'en_proceso', resuelto_en = NULL WHERE id = ?", [$t['id']]);
        q('INSERT INTO ticket_historial (ticket_id, etapa, detalle, por) VALUES (?,?,?,?)', [$t['id'], 'diagnostico', 'El cliente respondió; el ticket vuelve a En proceso', 'Cliente']);
    }
    json_out(ticket_public(q('SELECT * FROM tickets WHERE id = ?', [$t['id']])->fetch()));
}

if ($accion === 'cerrar' && $m === 'POST') {
    $t = ticket_owned(strtoupper(clean($in['folio'] ?? '', 20)));
    if (!$t) json_err('Ticket no encontrado', 404);
    if ($t['estado'] !== 'resuelto') json_err('Solo puedes confirmar el cierre de un ticket resuelto', 409);
    q("UPDATE tickets SET estado = 'cerrado', cerrado_en = NOW() WHERE id = ?", [$t['id']]);
    q('INSERT INTO ticket_historial (ticket_id, etapa, detalle, por) VALUES (?,?,?,?)', [$t['id'], 'cierre', 'El cliente confirmó la solución', 'Cliente']);
    json_out(ticket_public(q('SELECT * FROM tickets WHERE id = ?', [$t['id']])->fetch()));
}

json_err('Acción no válida', 400);
