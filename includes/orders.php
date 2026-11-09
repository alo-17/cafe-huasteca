<?php
/** Vista de un pedido (confirmación, seguimiento y cuenta) con rastreador de envío. */
function order_load(string $folio): ?array {
    $o = q('SELECT * FROM pedidos WHERE folio = ?', [$folio])->fetch();
    if (!$o) return null;
    $o['items'] = q('SELECT d.nombre, d.presentacion, d.cantidad, d.precio_unit, d.producto_id, d.presentacion_id, p.slug, p.imagen,
                            pr.precio AS precio_actual, pr.stock AS stock_actual
                     FROM pedido_detalle d LEFT JOIN productos p ON p.id = d.producto_id LEFT JOIN presentaciones pr ON pr.id = d.presentacion_id
                     WHERE d.pedido_id = ? ORDER BY d.id', [$o['id']])->fetchAll();
    $o['historial'] = q('SELECT estado, nota, creado FROM pedido_historial WHERE pedido_id = ? ORDER BY id', [$o['id']])->fetchAll();
    return $o;
}
function order_can_view(array $o): bool {
    $u = current_user();
    return is_admin() || ($u && (int)$o['usuario_id'] === $u['id']) || in_array($o['folio'], $_SESSION['pedidos'] ?? [], true);
}

// ---------- Fechas en español ----------
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
/** "12 de noviembre" */
function fecha_larga(int $t): string { return date('j', $t) . ' de ' . MESES[date('n', $t) - 1]; }
/** "08 nov 21:52" */
function fecha_hora(int $t): string { return date('d', $t) . ' ' . mb_substr(MESES[date('n', $t) - 1], 0, 3) . ' ' . date('H:i', $t); }
/** "entre el 12 y 17 de noviembre" / "entre el 28 de noviembre y el 3 de diciembre" */
function rango_fechas(int $a, int $b): string {
    if ($a === $b) return 'el ' . fecha_larga($a);
    return date('n', $a) === date('n', $b) ? 'entre el ' . date('j', $a) . ' y ' . fecha_larga($b) : 'entre el ' . fecha_larga($a) . ' y el ' . fecha_larga($b);
}
function dias_habiles(int $t, int $n): int {
    while ($n > 0) { $t = strtotime('+1 day', $t); if ((int)date('N', $t) < 6) $n--; }
    return $t;
}

/**
 * Modelo del rastreador: 4 etapas (como las de una paquetería) a partir del estado del pedido y su historial.
 * Para "Recoger en Huejutla" la etapa 3 es "Listo para recoger" (el administrador usa el estado "Enviado").
 */
function order_track(array $o, ?int $now = null): array {
    $now ??= time();
    $recoger = $o['envio_clave'] === 'recoger';
    $porEstado = [];                                  // primera fecha y notas visibles de cada estado
    foreach ($o['historial'] as $h) {
        $porEstado[$h['estado']]['t'] ??= strtotime($h['creado']);
        $nota = trim($h['nota']);
        // Las notas automáticas ("Actualizado por …", "Pedido creado") no se muestran al cliente
        if ($nota !== '' && !preg_match('/^(Actualizado por|Pedido creado|Pedido recibido|Pago aprobado|Cambio de método)/u', $nota)) $porEstado[$h['estado']]['notas'][] = $nota;
    }
    $pendiente = $o['estado'] === 'pendiente_pago';
    $confirmadoSinPago = $pendiente && $o['metodo_pago'] === 'contra_entrega';   // se paga al recoger: el pedido ya cuenta
    $tConf = !empty($o['pagado_en']) ? strtotime($o['pagado_en']) : ($porEstado['pagado']['t'] ?? null);
    if ($confirmadoSinPago || (!$tConf && !$pendiente)) $tConf = strtotime($o['creado']);

    $dest = trim($o['ciudad'] . ', ' . $o['estado_dir'], ', ');
    $steps = [
        ['key' => 'pagado', 'icon' => 'receipt',
         'label' => $pendiente && !$confirmadoSinPago ? 'Esperando pago' : 'Compra confirmada',
         'desc' => $pendiente && !$confirmadoSinPago ? 'Tu café está apartado. Lo preparamos en cuanto se confirme el pago.'
                 : ($confirmadoSinPago ? 'Registramos tu pedido. Pagarás al recogerlo.' : 'Recibimos tu pago y apartamos tu café.'),
         't' => $pendiente && !$confirmadoSinPago ? null : $tConf],
        ['key' => 'preparando', 'icon' => 'box', 'label' => 'En preparación',
         'desc' => 'Estamos empacando tu café en Huejutla con cuidado para que llegue fresco.', 't' => $porEstado['preparando']['t'] ?? null],
        ['key' => 'enviado', 'icon' => $recoger ? 'store' : 'truck', 'label' => $recoger ? 'Listo para recoger' : 'En camino',
         'desc' => $recoger ? 'Tu pedido te espera en Huejutla. Trae tu folio.' : 'Tu paquete salió de Huejutla rumbo a ' . $dest . '.',
         't' => $porEstado['enviado']['t'] ?? null],
        ['key' => 'entregado', 'icon' => 'cup', 'label' => 'Entregado',
         'desc' => '¡Disfruta tu café! Nos encantará saber qué te pareció.', 't' => $porEstado['entregado']['t'] ?? null],
    ];
    $cur = ['pendiente_pago' => $confirmadoSinPago ? 0 : -1, 'pagado' => 0, 'preparando' => 1, 'enviado' => 2, 'entregado' => 3][$o['estado']] ?? -1;
    foreach ($steps as $i => &$s) {
        $s['state'] = $i < $cur ? 'done' : ($i === $cur ? 'now' : 'todo');
        if ($i === 0 && $cur === -1) $s['state'] = 'wait';
        $s['notas'] = $porEstado[$s['key']]['notas'] ?? [];
    }
    unset($s);

    // Encabezado y fecha estimada
    $titulos = $recoger
        ? ['Pedido confirmado', 'Estamos preparando tu café', 'Tu pedido está listo para recoger', '¡Ya tienes tu café!']
        : ['Compra confirmada', 'Estamos preparando tu café', 'Tu café va en camino', '¡Tu café llegó!'];
    $title = $o['estado'] === 'cancelado' ? 'Pedido cancelado' : ($cur === -1 ? 'Esperando tu pago' : $titulos[$cur]);
    $eta = null;
    if ($cur === 3) {
        $eta = ['tone' => 'ok', 'tag' => 'Entregado', 'text' => 'el ' . fecha_larga($steps[3]['t'] ?? time())];
    } elseif ($cur >= 0 && !$recoger && isset(ENVIO_DIAS[$o['envio_clave']])) {
        [$min, $max] = ENVIO_DIAS[$o['envio_clave']];
        $a = dias_habiles($tConf, $min); $b = dias_habiles($tConf, $max);
        $tarde = strtotime('tomorrow', $b) <= $now;
        $eta = $tarde ? ['tone' => 'late', 'tag' => 'Demorado', 'text' => 'Tu envío tarda más de lo previsto. Si necesitas ayuda, abre un ticket.']
                      : ['tone' => 'ok', 'tag' => 'A tiempo', 'text' => 'Llega ' . rango_fechas($a, $b)];
    } elseif ($recoger && $cur >= 0 && $cur < 3) {
        $eta = ['tone' => $cur === 2 ? 'ok' : 'wait', 'tag' => $cur === 2 ? 'Listo' : 'Recoger en Huejutla',
                'text' => $cur === 2 ? 'Pasa por tu pedido en Huejutla' : 'Te avisaremos cuando esté listo'];
    } elseif ($cur === -1 && $o['estado'] !== 'cancelado') {
        $eta = ['tone' => 'wait', 'tag' => 'Pendiente', 'text' => 'Completa tu pago para que empecemos a prepararlo'];
    }
    return ['steps' => $steps, 'cur' => $cur, 'title' => $title, 'eta' => $eta, 'recoger' => $recoger];
}

/** Íconos de línea (SVG inline, sin dependencias) */
function track_icon(string $k): string {
    $p = [
        'receipt' => '<path d="M6 3h12v18l-2.5-1.6L13 21l-2-1.6L9 21l-3-1.6z"/><path d="m9 11.5 2 2 4-4.5"/>',
        'box'     => '<path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z"/><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9M7.8 5.2l8.5 4.6"/>',
        'truck'   => '<path d="M2 6h12v10H2zM14 9.5h4l3 3.2V16h-7z"/><circle cx="6" cy="17.5" r="1.9"/><circle cx="17.5" cy="17.5" r="1.9"/>',
        'store'   => '<path d="M3.5 9 5.5 4h13l2 5M4.5 9v11h15V9M9.5 20v-6h5v6M3.5 9h17"/>',
        'cup'     => '<path d="M4 10h12v4a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M16 11h1.5a2.5 2.5 0 0 1 0 5H16M8 3.5c-.8.9.8 1.6 0 2.6M12 3.5c-.8.9.8 1.6 0 2.6"/>',
        'pin'     => '<path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
        'help'    => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.3a2.5 2.5 0 1 1 3.4 2.4c-.7.3-1 .8-1 1.5v.4M12 16.8v.2"/>',
        'star'    => '<path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8-4.3-4.1 5.9-.9z"/>',
        'copy'    => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
    ][$k] ?? '';
    return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function order_tracker(array $o): string {
    $t = order_track($o);
    $sheet = 'envio-' . preg_replace('/[^A-Za-z0-9-]/', '', $o['folio']);
    $first = $o['items'][0] ?? null;
    $nItems = array_sum(array_column($o['items'], 'cantidad'));
    $paq = $o['paqueteria'] ? (PAQUETERIAS[$o['paqueteria']] ?? $o['paqueteria']) : null;
    $pct = $t['cur'] <= 0 ? 0 : $t['cur'] / 3;
    ob_start(); ?>
  <article class="trk<?= $o['estado'] === 'cancelado' ? ' trk--off' : '' ?>" aria-labelledby="<?= $sheet ?>-t">
    <div class="trk__head">
      <div>
        <?php if ($t['eta']): ?>
          <p class="trk__eta trk__eta--<?= $t['eta']['tone'] ?>"><span class="trk__tag"><?= e($t['eta']['tag']) ?></span> <?= e($t['eta']['text']) ?></p>
        <?php endif; ?>
        <h2 class="trk__title" id="<?= $sheet ?>-t"><?= e($t['title']) ?></h2>
        <?php if ($o['estado'] === 'cancelado'): ?><p class="muted">Este pedido fue cancelado. Si se realizó un cargo, el reembolso se gestiona por la mesa de ayuda.</p><?php endif; ?>
      </div>
      <?php if ($first && $first['imagen']): ?>
        <a class="trk__thumb" href="<?= $first['slug'] ? url('cafes/' . $first['slug'] . '/') : '#' ?>" title="<?= e($first['nombre']) ?>">
          <img src="<?= e(asset($first['imagen'])) ?>" alt="<?= e($first['nombre']) ?>" width="84" height="84" loading="lazy">
          <?php if ($nItems > 1): ?><span><?= (int)$nItems ?> piezas</span><?php endif; ?>
        </a>
      <?php endif; ?>
    </div>

    <?php if ($o['estado'] !== 'cancelado'): ?>
    <div class="trk__bar" style="--p:<?= round($pct, 3) ?>">
    <?php if ($t['cur'] >= 0 && $t['cur'] < 3): ?><span class="trk__go" aria-hidden="true"></span><?php endif; ?>
    <ol aria-label="Progreso del envío">
      <?php foreach ($t['steps'] as $i => $s): ?>
        <li class="is-<?= $s['state'] ?>"<?= $s['state'] === 'now' ? ' aria-current="step"' : '' ?>>
          <span class="trk__dot"><?= track_icon($s['icon']) ?></span>
          <span class="trk__lbl"><?= e($s['label']) ?><?php if ($s['t'] && $s['state'] !== 'todo'): ?><small><?= e(fecha_hora($s['t'])) ?></small><?php endif; ?></span>
        </li>
      <?php endforeach; ?>
    </ol>
    </div>
    <?php endif; ?>

    <div class="trk__foot">
      <button type="button" class="trk__more" data-sheet="<?= $sheet ?>" aria-haspopup="dialog">Detalle del envío <span aria-hidden="true">›</span></button>
      <div class="trk__acts">
        <?php if ($o['guia']): ?>
          <button type="button" class="trk__act" data-copy="<?= e($o['guia']) ?>"><span><?= track_icon('copy') ?></span>Copiar guía</button>
        <?php endif; ?>
        <?php if ($t['cur'] === 3 && $first && $first['slug']): ?>
          <a class="trk__act" href="<?= url('cafes/' . $first['slug'] . '/') ?>#opiniones"><span><?= track_icon('star') ?></span>Opinar del café</a>
        <?php endif; ?>
        <a class="trk__act" href="<?= url('mesa-de-ayuda/?categoria=pedidos&pedido=' . rawurlencode($o['folio'])) ?>"><span><?= track_icon('help') ?></span>Ayuda con mi pedido</a>
      </div>
    </div>
  </article>

  <dialog class="sheet" id="<?= $sheet ?>" aria-labelledby="<?= $sheet ?>-h">
    <header class="sheet__head">
      <h2 id="<?= $sheet ?>-h">Detalle del envío</h2>
      <button type="button" class="sheet__x" data-close aria-label="Cerrar">×</button>
    </header>
    <p class="muted small">Pedido <strong><?= e($o['folio']) ?></strong> · <?= e($o['envio_nombre']) ?></p>
    <?php if ($o['estado'] === 'cancelado'): ?>
      <p class="notice">Este pedido fue cancelado<?= isset($o['historial']) && $o['historial'] ? ' el ' . e(fecha_larga(strtotime(end($o['historial'])['creado']))) : '' ?>.</p>
    <?php else: ?>
    <ol class="vtl">
      <?php foreach ($t['steps'] as $s): ?>
        <li class="is-<?= $s['state'] ?>">
          <span class="vtl__dot"><?= $s['state'] === 'now' ? track_icon($s['icon']) : '' ?></span>
          <strong><?= e($s['label']) ?></strong>
          <?php if ($s['state'] !== 'todo'): ?>
            <p><?= e($s['desc']) ?></p>
            <?php foreach ($s['notas'] as $n): ?><p class="vtl__note">“<?= e($n) ?>”</p><?php endforeach; ?>
            <?php if ($s['t']): ?><time datetime="<?= date('c', $s['t']) ?>"><?= e(fecha_hora($s['t'])) ?></time><?php endif; ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ol>
    <?php endif; ?>
    <div class="carrier">
      <span class="carrier__ico"><?= track_icon($t['recoger'] ? 'store' : 'truck') ?></span>
      <div>
        <?php if ($t['recoger']): ?><strong>Recoger en Huejutla, Hidalgo</strong><br><span class="muted small">Te avisamos por correo cuando esté listo.</span>
        <?php elseif ($paq): ?><strong>Enviado por <?= e($paq) ?></strong><?php if ($o['guia']): ?><br><span class="muted small">Guía <?= e($o['guia']) ?></span><?php endif; ?>
        <?php else: ?><strong>Paquetería por asignar</strong><br><span class="muted small">Te enviaremos la guía por correo cuando salga tu paquete.</span><?php endif; ?>
      </div>
      <?php if ($o['guia'] && !$t['recoger']): ?><button type="button" class="btn btn--sm btn--ghost" data-copy="<?= e($o['guia']) ?>">Copiar</button><?php endif; ?>
    </div>
    <?php if (!$t['recoger']): ?>
    <div class="carrier">
      <span class="carrier__ico"><?= track_icon('pin') ?></span>
      <div><strong><?= e($o['nombre']) ?></strong><br><span class="muted small"><?= e($o['direccion']) ?>, CP <?= e($o['cp']) ?>, <?= e($o['ciudad']) ?>, <?= e($o['estado_dir']) ?></span></div>
    </div>
    <?php endif; ?>
  </dialog>
<?php
    return (string)ob_get_clean();
}

/** Grupo de "Mis compras" al que pertenece un pedido */
function order_group(string $estado): string {
    return $estado === 'entregado' ? 'entregadas' : ($estado === 'cancelado' ? 'canceladas' : 'curso');
}

/** Tarjeta de una compra para "Mis compras" (estado, llegada estimada, mini progreso y acciones) */
function purchase_card(array $o): string {
    $t = order_track($o);
    $ver = url('pedido/' . $o['folio'] . '/') . '?desde=compras';
    $first = $o['items'][0] ?? null;
    $nItems = array_sum(array_column($o['items'], 'cantidad'));
    $otros = count($o['items']) - 1;
    $st = $o['estado'] === 'cancelado' ? 'Cancelada' : ($t['cur'] === -1 ? 'Esperando pago' : $t['steps'][$t['cur']]['label']);
    if ($t['cur'] === 0 && $t['steps'][0]['label'] === 'Compra confirmada') $st = 'Compra confirmada';
    // Volver a comprar: solo presentaciones que siguen existiendo y con existencias, al precio de hoy
    $rebuy = [];
    foreach ($o['items'] as $it) {
        if (!$it['presentacion_id'] || $it['precio_actual'] === null || (int)$it['stock_actual'] < 1) continue;
        $rebuy[] = ['pid' => (int)$it['presentacion_id'], 'productId' => (int)$it['producto_id'], 'name' => $it['nombre'], 'label' => $it['presentacion'],
            'price' => (float)$it['precio_actual'], 'img' => (string)$it['imagen'], 'slug' => $it['slug'], 'q' => min((int)$it['cantidad'], (int)$it['stock_actual'])];
    }
    ob_start(); ?>
  <article class="buy buy--<?= e($o['estado']) ?>" data-group="<?= order_group($o['estado']) ?>">
    <a class="buy__img" href="<?= e($ver) ?>" tabindex="-1" aria-hidden="true">
      <?php foreach (array_slice($o['items'], 0, 2) as $it): if (!$it['imagen']) continue; ?>
        <img src="<?= e(asset($it['imagen'])) ?>" alt="" width="88" height="88" loading="lazy">
      <?php endforeach; ?>
      <?php if (count($o['items']) > 2): ?><span>+<?= count($o['items']) - 2 ?></span><?php endif; ?>
    </a>
    <div class="buy__info">
      <p class="buy__st"><?= e($st) ?></p>
      <?php if ($t['eta'] && $o['estado'] !== 'cancelado'): ?>
        <p class="buy__eta buy__eta--<?= $t['eta']['tone'] ?>"><?= e($t['eta']['tone'] === 'ok' && $t['cur'] === 3 ? 'Llegó ' . $t['eta']['text'] : $t['eta']['text']) ?></p>
      <?php endif; ?>
      <h3 class="buy__name"><a href="<?= e($ver) ?>"><?= e($first['nombre'] ?? 'Compra') ?></a></h3>
      <p class="muted small"><?= e($first['presentacion'] ?? '') ?> · <?= (int)$nItems ?> <?= $nItems === 1 ? 'unidad' : 'unidades' ?><?= $otros > 0 ? ' · y ' . $otros . ($otros === 1 ? ' producto más' : ' productos más') : '' ?></p>
      <?php if ($o['estado'] !== 'cancelado'): ?>
        <div class="buy__prog" role="img" aria-label="Avance: <?= max(0, $t['cur'] + 1) ?> de 4 etapas">
          <?php foreach ($t['steps'] as $i => $s): ?><span class="<?= $i <= $t['cur'] ? 'on' : '' ?>"></span><?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="buy__side">
      <p class="buy__total"><strong><?= money2($o['total']) ?></strong><span class="muted small">Folio <?= e($o['folio']) ?></span></p>
      <a class="btn btn--sm" href="<?= e($ver) ?>"><?= $t['cur'] === -1 && $o['estado'] !== 'cancelado' && in_array($o['metodo_pago'], PAGOS_EN_LINEA, true) ? 'Completar pago' : 'Ver compra' ?></a>
      <?php if ($t['cur'] === 3 && $first && $first['slug']): ?>
        <a class="btn btn--sm btn--ghost" href="<?= url('cafes/' . $first['slug'] . '/') ?>#opiniones">Opinar</a>
      <?php endif; ?>
      <?php if ($rebuy && in_array($o['estado'], ['entregado', 'cancelado', 'enviado'], true)): ?>
        <button type="button" class="btn btn--sm btn--ghost" data-rebuy="<?= e(json_encode($rebuy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">Volver a comprar</button>
      <?php endif; ?>
    </div>
  </article>
<?php
    return (string)ob_get_clean();
}

function order_view(array $o): string {
    ob_start(); ?>
  <?= order_tracker($o) ?>
  <div class="two">
    <div>
      <h2>Entrega</h2>
      <p><?= e($o['nombre']) ?> · <?= e($o['telefono']) ?><br><?= e($o['direccion']) ?>, CP <?= e($o['cp']) ?>, <?= e($o['ciudad']) ?>, <?= e($o['estado_dir']) ?><br>
        <span class="muted"><?= e($o['envio_nombre']) ?> · Pago: <?= e(METODOS_PAGO[$o['metodo_pago']] ?? $o['metodo_pago']) ?>
        <?php if (!empty($o['pagado_en'])): ?> · pagado el <?= e(date('d/m/Y H:i', strtotime($o['pagado_en']))) ?><?= str_starts_with((string)$o['pago_proveedor'], 'simulado') ? ' (simulado)' : '' ?><?php endif; ?></span></p>
    </div>
    <aside class="panel">
      <h2>Resumen</h2>
      <?php foreach ($o['items'] as $it): ?>
        <div class="sumrow"><span><?= (int)$it['cantidad'] ?> × <?= e($it['nombre']) ?> <span class="muted small">(<?= e($it['presentacion']) ?>)</span></span><span><?= money2($it['precio_unit'] * $it['cantidad']) ?></span></div>
      <?php endforeach; ?>
      <div class="sumrow"><span>Subtotal</span><span><?= money2($o['subtotal']) ?></span></div>
      <?php if ($o['descuento'] > 0): ?><div class="sumrow"><span>Descuento <?= e($o['cupon_codigo']) ?></span><span>−<?= money2($o['descuento']) ?></span></div><?php endif; ?>
      <div class="sumrow"><span>Envío</span><span><?= $o['envio_costo'] > 0 ? money2($o['envio_costo']) : 'Gratis' ?></span></div>
      <div class="sumrow sumrow--total"><span>Total</span><strong><?= money2($o['total']) ?></strong></div>
    </aside>
  </div>
<?php
    return (string)ob_get_clean();
}
