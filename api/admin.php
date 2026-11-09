<?php
/**
 * API del panel de administración. Requiere sesión con rol admin + token CSRF en escrituras.
 * Recursos: resumen, pedidos, productos, cupones, envios, tickets, blog, clientes, suscriptores, opiniones, resenas, mejoras.
 */
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
$m = api_boot();
require_admin_api();
$r = $_GET['r'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$in = input();
$admin = current_user()['nombre'];
$enum = fn($v, array $ok, $def) => in_array($v, $ok, true) ? $v : $def;

switch ("$m $r") {
// ------------------------------------------------------------------ Resumen
case 'GET resumen':
    $one = fn($sql, $p = []) => q($sql, $p)->fetchColumn();
    $rt = q("SELECT AVG(TIMESTAMPDIFF(MINUTE, creado, resuelto_en)) FROM tickets WHERE resuelto_en IS NOT NULL")->fetchColumn();
    json_out([
        'kpis' => [
            ['Pedidos hoy', (int)$one('SELECT COUNT(*) FROM pedidos WHERE DATE(creado)=CURDATE()')],
            ['Ventas del mes (pagadas)', money2($one("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE estado IN ('pagado','preparando','enviado','entregado') AND creado >= DATE_FORMAT(CURDATE(),'%Y-%m-01')"))],
            ['Pedidos por cobrar', (int)$one("SELECT COUNT(*) FROM pedidos WHERE estado='pendiente_pago'")],
            ['Tickets abiertos', (int)$one("SELECT COUNT(*) FROM tickets WHERE estado IN ('abierto','en_proceso','pendiente')")],
            ['Tiempo prom. de resolución', $rt !== null ? round($rt / 60, 1) . ' h' : 'Sin datos'],
            ['Presentaciones con stock bajo', (int)$one('SELECT COUNT(*) FROM presentaciones WHERE stock <= 3')],
            ['Clientes registrados', (int)$one("SELECT COUNT(*) FROM usuarios WHERE rol='cliente'")],
            ['Suscriptores activos', (int)$one("SELECT COUNT(*) FROM suscriptores WHERE estado='activo'")],
            ['Opinión promedio del sitio', ($a = $one('SELECT AVG(calificacion) FROM opiniones_sitio')) ? round((float)$a, 1) . ' / 5' : 'Sin datos'],
            ['Carga real promedio (7 días)', ($c = $one('SELECT AVG(carga_ms) FROM metricas_rum WHERE creado > NOW() - INTERVAL 7 DAY')) ? round((float)$c) . ' ms' : 'Sin datos'],
        ],
        'stock_bajo' => q('SELECT p.nombre, pr.etiqueta, pr.stock FROM presentaciones pr JOIN productos p ON p.id=pr.producto_id WHERE pr.stock <= 3 ORDER BY pr.stock, p.nombre')->fetchAll(),
        'ultimos' => q('SELECT folio, nombre, total, estado, creado FROM pedidos ORDER BY id DESC LIMIT 6')->fetchAll(),
    ]);

// ------------------------------------------------------------------ Pedidos
case 'GET pedidos':
    $est = $_GET['estado'] ?? '';
    $rows = q('SELECT p.*, (SELECT GROUP_CONCAT(CONCAT(cantidad, \' × \', nombre, \' (\', presentacion, \')\') SEPARATOR \', \') FROM pedido_detalle WHERE pedido_id=p.id) items
               FROM pedidos p ' . (isset(ESTADOS_PEDIDO[$est]) ? 'WHERE estado = ? ' : '') . 'ORDER BY id DESC LIMIT 300', isset(ESTADOS_PEDIDO[$est]) ? [$est] : [])->fetchAll();
    json_out($rows);
case 'POST pedidos':
    $o = q('SELECT * FROM pedidos WHERE id = ?', [$id])->fetch();
    if (!$o) json_err('Pedido no encontrado', 404);
    $nuevo = $enum($in['estado'] ?? '', array_keys(ESTADOS_PEDIDO), $o['estado']);
    $guia = clean($in['guia'] ?? $o['guia'] ?? '', 80);
    $paq = array_key_exists('paqueteria', $in)
        ? (is_string($in['paqueteria']) && isset(PAQUETERIAS[$in['paqueteria']]) ? $in['paqueteria'] : null) : $o['paqueteria'];
    $nota = clean($in['nota'] ?? '', 255);
    db()->beginTransaction();
    if ($nuevo === 'cancelado' && $o['estado'] !== 'cancelado') {   // devuelve existencias
        foreach (q('SELECT presentacion_id, producto_id, cantidad FROM pedido_detalle WHERE pedido_id = ?', [$id])->fetchAll() as $d) {
            if ($d['presentacion_id']) q('UPDATE presentaciones SET stock = stock + ? WHERE id = ?', [$d['cantidad'], $d['presentacion_id']]);
            if ($d['producto_id']) q('UPDATE productos SET ventas = GREATEST(0, ventas - ?) WHERE id = ?', [$d['cantidad'], $d['producto_id']]);
        }
        if ($o['cupon_codigo']) q('UPDATE cupones SET usos = GREATEST(0, usos - 1) WHERE codigo = ?', [$o['cupon_codigo']]);   // libera el uso del cupón
    }
    q('UPDATE pedidos SET estado = ?, guia = ?, paqueteria = ? WHERE id = ?', [$nuevo, $guia ?: null, $paq, $id]);
    if ($nuevo !== $o['estado'] || $nota) q('INSERT INTO pedido_historial (pedido_id, estado, nota) VALUES (?,?,?)', [$id, $nuevo, $nota ?: "Actualizado por $admin"]);
    db()->commit();
    if ($nuevo !== $o['estado']) send_mail($o['correo'], "Tu pedido {$o['folio']}: " . ESTADOS_PEDIDO[$nuevo], "Hola {$o['nombre']}:\n\nTu pedido {$o['folio']} ahora está: " . ESTADOS_PEDIDO[$nuevo]
        . ($paq ? "\nPaquetería: " . PAQUETERIAS[$paq] : '') . ($guia ? "\nGuía de paquetería: $guia" : '') . "\n\nSeguimiento: " . abs_url('seguimiento/') . "\n");
    json_out(['ok' => true]);

// ------------------------------------------------------------------ Productos
case 'GET productos':
    $rows = q('SELECT * FROM productos ORDER BY orden, id')->fetchAll();
    $pres = q('SELECT * FROM presentaciones ORDER BY orden, gramos')->fetchAll();
    foreach ($rows as &$p) $p['presentaciones'] = array_values(array_filter($pres, fn($x) => $x['producto_id'] == $p['id']));
    json_out($rows);
case 'POST productos':
    $nombre = clean($in['nombre'] ?? '', 120);
    if (mb_strlen($nombre) < 2) json_err('El producto necesita un nombre', 422);
    $slug = slugify($in['slug'] ?? '' ?: $nombre);
    if (q('SELECT 1 FROM productos WHERE slug = ? AND id <> ?', [$slug, $id])->fetchColumn()) json_err('Ya existe un producto con esa URL (slug)', 409);
    $img = clean($in['imagen'] ?? '', 160);
    if ($img !== '' && !preg_match('~^images/[a-z0-9/_.-]+\.(webp|svg|jpg|png)$~', $img)) json_err('La imagen debe estar en la carpeta images/ (ej. images/mi-cafe.webp)', 422);
    $gal = array_values(array_filter(array_map(fn($g) => clean($g, 160), preg_split('/[\s,]+/', (string)($in['galeria'] ?? ''))), fn($g) => preg_match('~^images/[a-z0-9/_.-]+\.(webp|svg|jpg|png)$~', $g)));
    $vals = [$slug, $nombre, clean($in['descripcion'] ?? '', 300), clean($in['descripcion_larga'] ?? '', 3000), clean($in['notas'] ?? '', 200),
        $enum($in['tueste'] ?? '', ['Claro', 'Medio', 'Oscuro', 'Variado'], 'Medio'), clean($in['categoria'] ?? 'Café en grano o molido', 60), $img,
        json_encode($gal ?: array_filter([$img])), clean($in['meta_title'] ?? '', 70) ?: null, clean($in['meta_description'] ?? '', 160) ?: null,
        !empty($in['destacado']) ? 1 : 0, !empty($in['activo']) ? 1 : 0, (int)($in['orden'] ?? 0)];
    db()->beginTransaction();
    if ($id) q('UPDATE productos SET slug=?, nombre=?, descripcion=?, descripcion_larga=?, notas=?, tueste=?, categoria=?, imagen=?, galeria=?, meta_title=?, meta_description=?, destacado=?, activo=?, orden=? WHERE id=?', [...$vals, $id]);
    else { q('INSERT INTO productos (slug, nombre, descripcion, descripcion_larga, notas, tueste, categoria, imagen, galeria, meta_title, meta_description, destacado, activo, orden) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', $vals); $id = (int)db()->lastInsertId(); }
    $keep = [];
    foreach ((array)($in['presentaciones'] ?? []) as $i => $x) {
        $et = clean($x['etiqueta'] ?? '', 30); if ($et === '') continue;
        $row = [$et, max(1, (int)($x['gramos'] ?? 250)), max(0, round((float)($x['precio'] ?? 0), 2)), max(0, (int)($x['stock'] ?? 0)), $i];
        if (!empty($x['id']) && q('SELECT 1 FROM presentaciones WHERE id=? AND producto_id=?', [(int)$x['id'], $id])->fetchColumn()) {
            q('UPDATE presentaciones SET etiqueta=?, gramos=?, precio=?, stock=?, orden=? WHERE id=?', [...$row, (int)$x['id']]); $keep[] = (int)$x['id'];
        } else { q('INSERT INTO presentaciones (etiqueta, gramos, precio, stock, orden, producto_id) VALUES (?,?,?,?,?,?)', [...$row, $id]); $keep[] = (int)db()->lastInsertId(); }
    }
    if (!$keep) { db()->rollBack(); json_err('Agrega al menos una presentación con precio', 422); }
    q('DELETE FROM presentaciones WHERE producto_id = ? AND id NOT IN (' . implode(',', $keep) . ')', [$id]);
    db()->commit();
    json_out(['id' => $id]);
case 'DELETE productos':
    // Si tiene ventas se desactiva (conserva el historial); si no, se elimina
    if (q('SELECT 1 FROM pedido_detalle WHERE producto_id = ?', [$id])->fetchColumn()) { q('UPDATE productos SET activo = 0 WHERE id = ?', [$id]); json_out(['ok' => true, 'mensaje' => 'El producto tiene ventas: se desactivó en lugar de borrarse.']); }
    q('DELETE FROM productos WHERE id = ?', [$id]);
    json_out(['ok' => true, 'mensaje' => 'Producto eliminado']);

// ------------------------------------------------------------------ Cupones y envíos
case 'GET cupones': json_out(q('SELECT * FROM cupones ORDER BY id DESC')->fetchAll());
case 'POST cupones':
    $cod = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string)($in['codigo'] ?? '')));
    if (strlen($cod) < 4) json_err('El código debe tener al menos 4 letras o números', 422);
    $tipo = $enum($in['tipo'] ?? '', ['porcentaje', 'monto'], 'porcentaje'); $valor = (float)($in['valor'] ?? 0);
    if ($valor <= 0 || ($tipo === 'porcentaje' && $valor > 90)) json_err('Valor no válido (porcentaje máximo 90)', 422);
    if (q('SELECT 1 FROM cupones WHERE codigo = ? AND id <> ?', [$cod, $id])->fetchColumn()) json_err('Ese código ya existe', 409);
    $vals = [$cod, clean($in['descripcion'] ?? '', 160), $tipo, $valor, max(0, (float)($in['minimo'] ?? 0)),
        ($in['usos_max'] ?? '') === '' ? null : max(1, (int)$in['usos_max']), ($in['vigente_hasta'] ?? '') ?: null, !empty($in['activo']) ? 1 : 0];
    if ($id) q('UPDATE cupones SET codigo=?, descripcion=?, tipo=?, valor=?, minimo=?, usos_max=?, vigente_hasta=?, activo=? WHERE id=?', [...$vals, $id]);
    else q('INSERT INTO cupones (codigo, descripcion, tipo, valor, minimo, usos_max, vigente_hasta, activo) VALUES (?,?,?,?,?,?,?,?)', $vals);
    json_out(['ok' => true]);
case 'DELETE cupones': q('DELETE FROM cupones WHERE id = ?', [$id]); json_out(['ok' => true]);
case 'GET envios': json_out(q('SELECT * FROM metodos_envio ORDER BY orden')->fetchAll());
case 'POST envios':
    q('UPDATE metodos_envio SET nombre=?, descripcion=?, costo=?, gratis_desde=?, activo=? WHERE id=?', [clean($in['nombre'] ?? '', 80), clean($in['descripcion'] ?? '', 160),
        max(0, (float)($in['costo'] ?? 0)), ($in['gratis_desde'] ?? '') === '' ? null : max(0, (float)$in['gratis_desde']), !empty($in['activo']) ? 1 : 0, $id]);
    json_out(['ok' => true]);

// ------------------------------------------------------------------ Tickets (ITIL)
case 'GET tickets':
    $w = []; $p = [];
    foreach (['estado' => TICKET_ESTADOS, 'prioridad' => TICKET_PRIORIDADES, 'categoria' => TICKET_CATEGORIAS] as $k => $ok)
        if (isset($ok[$_GET[$k] ?? ''])) { $w[] = "$k = ?"; $p[] = $_GET[$k]; }
    json_out(q('SELECT id, folio, nombre, correo, tipo, categoria, prioridad, estado, asunto, asignado_a, creado, actualizado FROM tickets'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY FIELD(estado,'abierto','en_proceso','pendiente','resuelto','cerrado'), FIELD(prioridad,'critica','alta','media','baja'), id DESC LIMIT 300", $p)->fetchAll());
case 'GET ticket':
    $t = q('SELECT * FROM tickets WHERE id = ?', [$id])->fetch();
    if (!$t) json_err('Ticket no encontrado', 404);
    unset($t['codigo_hash']);
    $t['mensajes'] = q('SELECT autor, nombre, mensaje, creado FROM ticket_mensajes WHERE ticket_id = ? ORDER BY id', [$id])->fetchAll();
    $t['historial'] = q('SELECT etapa, detalle, por, creado FROM ticket_historial WHERE ticket_id = ? ORDER BY id', [$id])->fetchAll();
    json_out($t);
case 'POST ticket':
    $t = q('SELECT * FROM tickets WHERE id = ?', [$id])->fetch();
    if (!$t) json_err('Ticket no encontrado', 404);
    $new = [
        'categoria' => $enum($in['categoria'] ?? '', array_keys(TICKET_CATEGORIAS), $t['categoria']),
        'prioridad' => $enum($in['prioridad'] ?? '', array_keys(TICKET_PRIORIDADES), $t['prioridad']),
        'estado' => $enum($in['estado'] ?? '', array_keys(TICKET_ESTADOS), $t['estado']),
        'asignado_a' => clean($in['asignado_a'] ?? '', 120) ?: null,
        'diagnostico' => clean($in['diagnostico'] ?? '', 4000) ?: null,
        'solucion' => clean($in['solucion'] ?? '', 4000) ?: null,
    ];
    if ($new['estado'] === 'resuelto' && !$new['solucion']) json_err('Para marcarlo como Resuelto escribe la solución aplicada', 422);
    $hist = [];
    if ($new['categoria'] !== $t['categoria']) $hist[] = ['clasificacion', 'Reclasificado: ' . TICKET_CATEGORIAS[$new['categoria']]];
    if ($new['prioridad'] !== $t['prioridad']) $hist[] = ['priorizacion', 'Prioridad: ' . TICKET_PRIORIDADES[$new['prioridad']]];
    if ($new['asignado_a'] !== $t['asignado_a'] && $new['asignado_a']) $hist[] = ['asignacion', 'Asignado a ' . $new['asignado_a']];
    if ($new['diagnostico'] !== $t['diagnostico'] && $new['diagnostico']) $hist[] = ['diagnostico', 'Diagnóstico registrado'];
    if ($new['estado'] !== $t['estado']) {
        $et = ['resuelto' => 'resolucion', 'cerrado' => 'cierre', 'en_proceso' => 'diagnostico', 'pendiente' => 'diagnostico', 'abierto' => 'registro'][$new['estado']];
        $hist[] = [$et, 'Estado: ' . TICKET_ESTADOS[$t['estado']] . ' → ' . TICKET_ESTADOS[$new['estado']]];
    }
    db()->beginTransaction();
    q('UPDATE tickets SET categoria=?, prioridad=?, estado=?, asignado_a=?, diagnostico=?, solucion=?,
        resuelto_en = CASE WHEN ? = \'resuelto\' AND resuelto_en IS NULL THEN NOW() WHEN ? IN (\'abierto\',\'en_proceso\',\'pendiente\') THEN NULL ELSE resuelto_en END,
        cerrado_en = CASE WHEN ? = \'cerrado\' THEN COALESCE(cerrado_en, NOW()) ELSE NULL END WHERE id=?',
        [...array_values($new), $new['estado'], $new['estado'], $new['estado'], $id]);
    foreach ($hist as [$e, $d]) q('INSERT INTO ticket_historial (ticket_id, etapa, detalle, por) VALUES (?,?,?,?)', [$id, $e, $d, $admin]);
    $resp = clean($in['respuesta'] ?? '', 4000);
    if ($resp !== '') q('INSERT INTO ticket_mensajes (ticket_id, autor, nombre, mensaje) VALUES (?,?,?,?)', [$id, 'agente', $admin, $resp]);
    db()->commit();
    if ($resp !== '' || $new['estado'] !== $t['estado'])
        send_mail($t['correo'], "Actualización de tu ticket {$t['folio']}", "Hola {$t['nombre']}:\n\nTu ticket {$t['folio']} está: " . TICKET_ESTADOS[$new['estado']] . ($resp ? "\n\nRespuesta del equipo:\n$resp" : '') . "\n\nConsúltalo en " . abs_url('mesa-de-ayuda/') . "\n");
    json_out(['ok' => true]);

// ------------------------------------------------------------------ Blog
case 'GET blog': json_out(q('SELECT * FROM blog_posts ORDER BY fecha DESC, id DESC')->fetchAll());
case 'POST blog':
    $tit = clean($in['titulo'] ?? '', 160);
    if (mb_strlen($tit) < 5) json_err('El título es muy corto', 422);
    $slug = slugify($in['slug'] ?? '' ?: $tit);
    if (q('SELECT 1 FROM blog_posts WHERE slug = ? AND id <> ?', [$slug, $id])->fetchColumn()) json_err('Ya existe un artículo con esa URL', 409);
    require_once __DIR__ . '/../includes/data.php';
    $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['fecha'] ?? '')) ? $in['fecha'] : date('Y-m-d');
    $vals = [$slug, $tit, clean($in['extracto'] ?? '', 300), safe_html((string)($in['contenido'] ?? '')), clean($in['categoria'] ?? 'General', 60),
        clean($in['autor'] ?? 'Equipo Café Huasteca', 80), clean($in['imagen'] ?? '', 160), clean($in['imagen_alt'] ?? '', 160),
        clean($in['meta_title'] ?? '', 70) ?: null, clean($in['meta_description'] ?? '', 160) ?: null,
        implode(',', array_filter(array_map('intval', explode(',', (string)($in['productos_rel'] ?? ''))))), !empty($in['publicado']) ? 1 : 0, $fecha];
    if ($id) q('UPDATE blog_posts SET slug=?, titulo=?, extracto=?, contenido=?, categoria=?, autor=?, imagen=?, imagen_alt=?, meta_title=?, meta_description=?, productos_rel=?, publicado=?, fecha=? WHERE id=?', [...$vals, $id]);
    else q('INSERT INTO blog_posts (slug, titulo, extracto, contenido, categoria, autor, imagen, imagen_alt, meta_title, meta_description, productos_rel, publicado, fecha) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', $vals);
    json_out(['ok' => true]);
case 'DELETE blog': q('DELETE FROM blog_posts WHERE id = ?', [$id]); json_out(['ok' => true]);

// ------------------------------------------------------------------ Clientes y marketing
case 'GET clientes':
    json_out(q("SELECT u.id, u.nombre, u.correo, u.telefono, u.ciudad, u.rol, u.creado, u.ultimo_acceso,
        (SELECT COUNT(*) FROM pedidos WHERE usuario_id=u.id) pedidos, (SELECT COALESCE(SUM(total),0) FROM pedidos WHERE usuario_id=u.id AND estado<>'cancelado') comprado
        FROM usuarios u ORDER BY u.id DESC")->fetchAll());
case 'GET suscriptores':
    $rows = q('SELECT correo, estado, origen, sincronizado, creado FROM suscriptores ORDER BY id DESC')->fetchAll();
    if (($_GET['formato'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="suscriptores-cafe-huasteca.csv"');
        echo "\xEF\xBB\xBFcorreo,estado,origen,sincronizado,creado\n";
        foreach ($rows as $s) echo implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string)$v) . '"', $s)) . "\n";
        exit;
    }
    json_out($rows);
case 'POST suscriptores':
    q('UPDATE suscriptores SET estado = ? WHERE correo = ?', [$enum($in['estado'] ?? '', ['activo', 'baja'], 'baja'), mb_strtolower(clean($in['correo'] ?? '', 190))]);
    json_out(['ok' => true]);
case 'GET opiniones': json_out(q('SELECT * FROM opiniones_sitio ORDER BY id DESC LIMIT 300')->fetchAll());
case 'GET resenas': json_out(q('SELECT r.id, r.nombre, r.calificacion, r.comentario, r.aprobada, r.creado, p.nombre producto FROM resenas r JOIN productos p ON p.id=r.producto_id ORDER BY r.id DESC')->fetchAll());
case 'POST resenas': q('UPDATE resenas SET aprobada = ? WHERE id = ?', [!empty($in['aprobada']) ? 1 : 0, $id]); json_out(['ok' => true]);

// ------------------------------------------------------------------ Mejora continua (PDCA)
case 'GET mejoras': json_out(q("SELECT * FROM mejoras ORDER BY FIELD(fase,'planificar','hacer','verificar','actuar'), fecha DESC")->fetchAll());
case 'POST mejoras':
    $vals = [clean($in['problema'] ?? ''), clean($in['fuente'] ?? '', 60), clean($in['propuesta'] ?? ''), clean($in['responsable'] ?? '', 120),
        preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['fecha'] ?? '')) ? $in['fecha'] : date('Y-m-d'), clean($in['accion'] ?? ''), clean($in['resultado'] ?? ''),
        $enum($in['fase'] ?? '', ['planificar', 'hacer', 'verificar', 'actuar'], 'planificar')];
    if (mb_strlen($vals[0]) < 5 || mb_strlen($vals[2]) < 5 || mb_strlen($vals[3]) < 2) json_err('Problema, propuesta y responsable son obligatorios', 422);
    if ($id) q('UPDATE mejoras SET problema=?, fuente=?, propuesta=?, responsable=?, fecha=?, accion=?, resultado=?, fase=? WHERE id=?', [...$vals, $id]);
    else q('INSERT INTO mejoras (problema, fuente, propuesta, responsable, fecha, accion, resultado, fase) VALUES (?,?,?,?,?,?,?,?)', $vals);
    json_out(['ok' => true]);
case 'DELETE mejoras': q('DELETE FROM mejoras WHERE id = ?', [$id]); json_out(['ok' => true]);
}
json_err('Recurso no válido', 404);
