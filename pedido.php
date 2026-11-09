<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/orders.php';

$o = order_load(strtoupper((string)($_GET['folio'] ?? '')));
if (!$o || !order_can_view($o)) not_found();   // no revela si el folio existe

page_start(['title' => 'Pedido ' . $o['folio'] . ' | Café Huasteca', 'description' => 'Confirmación de tu pedido.', 'path' => 'pedido/' . $o['folio'] . '/',
    'robots' => 'noindex,nofollow', 'page' => 'pedido']);
?>
<section class="page" aria-labelledby="h1" id="orderConfirm" data-folio="<?= e($o['folio']) ?>" data-total="<?= (float)$o['total'] ?>" data-ship="<?= (float)$o['envio_costo'] ?>">
  <ol class="steps" aria-label="Pasos de compra"><li>1. Carrito</li><li>2. Datos y pago</li><li aria-current="step">3. Confirmación</li></ol>
  <p class="eyebrow">¡Gracias por tu compra!</p>
  <h1 id="h1">Recibimos tu pedido</h1>
  <p>Tu número de pedido es</p>
  <p class="folio"><?= e($o['folio']) ?></p>
  <p class="lead ed">Enviamos un resumen a <strong><?= e($o['correo']) ?></strong>. Guarda tu folio para consultar el <a href="<?= url('seguimiento/') ?>">seguimiento</a>.</p>
  <?php if ($o['metodo_pago'] === 'transferencia' && $o['estado'] === 'pendiente_pago'): ?>
    <div class="notice"><strong>Siguiente paso: pago por transferencia.</strong><br>
      <?= cfg('BANK_INFO') ? nl2br(e(cfg('BANK_INFO'))) : 'Te enviaremos los datos bancarios por correo o WhatsApp.' ?><br>
      Usa tu folio <strong><?= e($o['folio']) ?></strong> como referencia. Prepararemos tu café al confirmar el pago.</div>
  <?php elseif ($o['metodo_pago'] === 'contra_entrega'): ?>
    <div class="notice">Pagarás al recoger tu pedido en Huejutla. Te avisaremos cuando esté listo.</div>
  <?php endif; ?>
  <?= order_view($o) ?>
  <p><a class="btn" href="<?= url('tienda/') ?>">Seguir comprando</a> <a class="btn btn--ghost" href="<?= url('mesa-de-ayuda/?categoria=pedidos&pedido=' . rawurlencode($o['folio'])) ?>">¿Problemas con tu pedido?</a></p>
</section>
<?php page_end(['pedido']);
