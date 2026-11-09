<?php
/**
 * Simulador de pasarela para demostraciones y pruebas (sin cuentas, sin cobros).
 * Solo existe si PAYMENTS_SIMULATE está activo y APP_ENV no es production.
 * En la versión real, aquí el cliente estaría en la página segura de Mercado Pago, PayPal o Stripe.
 */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/shop.php';
require __DIR__ . '/includes/payments.php';

if (!cfg('PAYMENTS_SIMULATE')) not_found();
$folio = strtoupper(clean($_REQUEST['folio'] ?? '', 20));
$tok = (string)($_REQUEST['t'] ?? '');
$o = q('SELECT * FROM pedidos WHERE folio = ?', [$folio])->fetch();
if (!$o || empty($_SESSION['pago_sim'][$folio]) || !hash_equals($_SESSION['pago_sim'][$folio], $tok)) not_found();
$metodo = $o['metodo_pago'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) not_found();
    unset($_SESSION['pago_sim'][$folio]);
    if (($_POST['accion'] ?? '') === 'aprobar') {
        pay_mark_paid($o, 'simulado-' . $metodo, 'SIM-' . strtoupper(substr($tok, 0, 10)), (float)$o['total']);
        $estado = 'aprobado'; $msg = '';
    } else {
        pay_log((int)$o['id'], 'simulado-' . $metodo, $tok, 'rechazado', null, 'Rechazo simulado');
        $estado = 'rechazado'; $msg = 'Pago rechazado (simulación). Tu pedido sigue apartado: puedes intentarlo de nuevo.';
    }
    $_SESSION['pago_msg'][$folio] = ['estado' => $estado, 'mensaje' => $msg];
    header('Location: ' . url("pedido/$folio/") . '?pago=' . $estado, true, 303);
    exit;
}

$nombres = ['mercadopago' => 'Mercado Pago', 'paypal' => 'PayPal', 'tarjeta' => 'Tarjeta de crédito o débito'];
page_start(['title' => 'Simulador de pago | Café Huasteca', 'robots' => 'noindex,nofollow', 'path' => 'pago-simulado/', 'page' => 'pago-simulado']);
?>
<section class="page narrow" aria-labelledby="h1">
  <p class="eyebrow">Modo demostración</p>
  <h1 id="h1">Simulador de <?= e($nombres[$metodo] ?? 'pago') ?></h1>
  <div class="notice">Esta pantalla <strong>simula</strong> la página segura de <?= e($nombres[$metodo] ?? 'la pasarela') ?>. No se cobra dinero y no se pide ningún dato bancario.
    Cuando se configuren las llaves reales, el cliente será enviado a la página oficial del proveedor.</div>
  <div class="panel">
    <div class="sumrow"><span>Pedido</span><strong><?= e($folio) ?></strong></div>
    <div class="sumrow"><span>Cliente</span><span><?= e($o['nombre']) ?></span></div>
    <div class="sumrow sumrow--total"><span>Total a pagar</span><strong><?= money2($o['total']) ?> MXN</strong></div>
    <form method="post" class="buyrow" style="margin-top:1rem">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="folio" value="<?= e($folio) ?>"><input type="hidden" name="t" value="<?= e($tok) ?>">
      <button class="btn" name="accion" value="aprobar">Aprobar pago</button>
      <button class="btn btn--ghost" name="accion" value="rechazar">Rechazar pago</button>
    </form>
  </div>
</section>
<?php page_end();
