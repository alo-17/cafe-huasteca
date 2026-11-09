<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/orders.php';
require __DIR__ . '/includes/payments.php';

$o = order_load(strtoupper((string)($_GET['folio'] ?? '')));
if (!$o || !order_can_view($o)) not_found();   // no revela si el folio existe

$enLinea = in_array($o['metodo_pago'], PAGOS_EN_LINEA, true);
$pendiente = $o['estado'] === 'pendiente_pago';
$res = $_SESSION['pago_msg'][$o['folio']] ?? null;          // resultado del regreso de la pasarela
unset($_SESSION['pago_msg'][$o['folio']]);
if (!$res && ($_GET['pago'] ?? '') === 'error') $res = ['estado' => 'error', 'mensaje' => 'No pudimos abrir la página de pago. Tu pedido quedó apartado: intenta pagar de nuevo.'];
$online = $pendiente && $enLinea ? pay_available() : [];
// GA4 "purchase": solo cuando la venta es firme (pago aprobado o métodos fuera de línea)
$compraFirme = !$enLinea || !$pendiente;
// Abierto desde "Mis compras": vista de detalle (sin pasos del checkout ni mensaje de agradecimiento)
$u = current_user();
$esMia = $u && (int)$o['usuario_id'] === $u['id'];
$detalle = $esMia && ($_GET['desde'] ?? '') === 'compras' && !$res;

page_start(['title' => 'Pedido ' . $o['folio'] . ' | Café Huasteca', 'description' => 'Confirmación de tu pedido.', 'path' => 'pedido/' . $o['folio'] . '/',
    'robots' => 'noindex,nofollow', 'page' => 'pedido']);
?>
<section class="page" aria-labelledby="h1" id="orderConfirm" data-folio="<?= e($o['folio']) ?>" data-total="<?= (float)$o['total'] ?>" data-ship="<?= (float)$o['envio_costo'] ?>" data-purchase="<?= $compraFirme ? 1 : 0 ?>">
  <?php if ($esMia): ?><p><a class="backlink" href="<?= url('mis-compras/') ?>">← Mis compras</a></p><?php endif; ?>
  <?php if ($detalle): ?>
    <p class="eyebrow">Detalle de la compra</p>
    <h1 id="h1">Compra del <?= e(fecha_larga(strtotime($o['creado']))) ?></h1>
  <?php else: ?>
  <ol class="steps" aria-label="Pasos de compra"><li>1. Carrito</li><li>2. Datos y pago</li><li aria-current="step">3. Confirmación</li></ol>
  <?php endif; ?>

  <?php if ($detalle): ?>
  <?php elseif ($enLinea && $pendiente): ?>
    <p class="eyebrow">Pedido apartado</p>
    <h1 id="h1">Falta completar tu pago</h1>
  <?php else: ?>
    <p class="eyebrow">¡Gracias por tu compra!</p>
    <h1 id="h1"><?= $o['estado'] === 'pagado' ? 'Pago recibido' : 'Recibimos tu pedido' ?></h1>
  <?php endif; ?>
  <p><?= $detalle ? 'Folio' : 'Tu número de pedido es' ?></p>
  <p class="folio"><?= e($o['folio']) ?></p>

  <?php if ($res && $res['estado'] === 'aprobado' || ($o['estado'] === 'pagado' && $enLinea)): ?>
    <div class="notice notice--ok" role="status"><strong>✓ Pago aprobado</strong> con <?= e(METODOS_PAGO[$o['metodo_pago']]) ?><?= $o['pago_referencia'] ? ' · referencia ' . e($o['pago_referencia']) : '' ?>. Ya estamos preparando tu café.</div>
  <?php elseif ($res && $res['mensaje']): ?>
    <div class="notice" role="alert"><strong><?= ['rechazado' => 'Pago rechazado', 'cancelado' => 'Pago cancelado', 'pendiente' => 'Pago en proceso', 'error' => 'No se completó el pago'][$res['estado']] ?? 'Aviso' ?>.</strong> <?= e($res['mensaje']) ?></div>
  <?php endif; ?>

  <?php if ($enLinea && $pendiente && $online): ?>
    <div class="panel" id="payAgain" style="margin:1rem 0 2rem">
      <h2>Pagar ahora · <?= money2($o['total']) ?></h2>
      <p class="small muted">Tus productos quedan apartados mientras completas el pago.</p>
      <div class="buyrow">
        <?php foreach ($online as $k => $modo): ?>
          <button class="btn <?= $k === $o['metodo_pago'] ? '' : 'btn--ghost' ?>" data-pay="<?= e($k) ?>"><?= $k === $o['metodo_pago'] ? 'Pagar con ' : 'Usar ' ?><?= e(METODOS_PAGO[$k]) ?><?= $modo === 'simulado' ? ' (simulado)' : '' ?></button>
        <?php endforeach; ?>
      </div>
      <p class="form-msg" data-msg role="alert"></p>
    </div>
  <?php endif; ?>

  <?php if (!$detalle): ?>
  <p class="lead ed">Enviamos un resumen a <strong><?= e($o['correo']) ?></strong>. <?= $esMia ? 'Puedes consultarlo cuando quieras en <a href="' . url('mis-compras/') . '">Mis compras</a>.' : 'Guarda tu folio para consultar el <a href="' . url('seguimiento/') . '">seguimiento</a>.' ?></p>
  <?php endif; ?>
  <?php if ($o['metodo_pago'] === 'transferencia' && $pendiente): ?>
    <div class="notice"><strong>Siguiente paso: pago por transferencia.</strong><br>
      <?= cfg('BANK_INFO') ? nl2br(e(cfg('BANK_INFO'))) : 'Te enviaremos los datos bancarios por correo o WhatsApp.' ?><br>
      Usa tu folio <strong><?= e($o['folio']) ?></strong> como referencia. Prepararemos tu café al confirmar el pago.</div>
  <?php elseif ($o['metodo_pago'] === 'contra_entrega'): ?>
    <div class="notice">Pagarás al recoger tu pedido en Huejutla. Te avisaremos cuando esté listo.</div>
  <?php endif; ?>
  <?= order_view($o) ?>
  <p><a class="btn" href="<?= url('tienda/') ?>">Seguir comprando</a> <a class="btn btn--ghost" href="<?= url('mesa-de-ayuda/?categoria=pagos&pedido=' . rawurlencode($o['folio'])) ?>">¿Problemas con tu pedido o pago?</a></p>
</section>
<?php page_end(['pedido']);
