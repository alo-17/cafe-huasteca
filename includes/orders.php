<?php
/** Vista de un pedido (confirmación, seguimiento y cuenta). */
function order_load(string $folio): ?array {
    $o = q('SELECT * FROM pedidos WHERE folio = ?', [$folio])->fetch();
    if (!$o) return null;
    $o['items'] = q('SELECT nombre, presentacion, cantidad, precio_unit FROM pedido_detalle WHERE pedido_id = ?', [$o['id']])->fetchAll();
    $o['historial'] = q('SELECT estado, nota, creado FROM pedido_historial WHERE pedido_id = ? ORDER BY id', [$o['id']])->fetchAll();
    return $o;
}
function order_can_view(array $o): bool {
    $u = current_user();
    return is_admin() || ($u && (int)$o['usuario_id'] === $u['id']) || in_array($o['folio'], $_SESSION['pedidos'] ?? [], true);
}
function order_view(array $o): string {
    $flow = ['pendiente_pago', 'pagado', 'preparando', 'enviado', 'entregado'];
    $idx = array_search($o['estado'], $flow, true);
    ob_start(); ?>
  <div class="two">
    <div>
      <h2>Estado del pedido</h2>
      <p><span class="status status--<?= e($o['estado']) ?>"><?= e(ESTADOS_PEDIDO[$o['estado']]) ?></span>
        <?php if ($o['guia']): ?> · Guía de paquetería: <strong><?= e($o['guia']) ?></strong><?php endif; ?></p>
      <?php if ($o['estado'] === 'cancelado'): ?>
        <p class="notice">Este pedido fue cancelado.</p>
      <?php else: ?>
      <ol class="timeline">
        <?php foreach ($flow as $i => $st): ?>
          <li class="<?= $idx !== false && $i < $idx ? 'done' : ($i === $idx ? 'now' : '') ?>"><strong><?= e(ESTADOS_PEDIDO[$st]) ?></strong>
          <?php foreach ($o['historial'] as $h) if ($h['estado'] === $st): ?><br><span class="muted small"><?= e(date('d/m/Y H:i', strtotime($h['creado']))) ?><?= $h['nota'] ? ' · ' . e($h['nota']) : '' ?></span><?php endif; ?></li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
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
