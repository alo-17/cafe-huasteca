<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/orders.php';

$o = null; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) $err = 'La sesión expiró. Intenta de nuevo.';
    elseif (too_many_fails('#seguimiento')) $err = 'Demasiados intentos fallidos. Espera 15 minutos e intenta de nuevo.';
    else {
        $folio = strtoupper(clean($_POST['folio'] ?? '', 20)); $correo = mb_strtolower(clean($_POST['correo'] ?? '', 190));
        $o = order_load($folio);
        if (!$o || !hash_equals(mb_strtolower($o['correo']), $correo)) { $o = null; record_fail('#seguimiento'); $err = 'No encontramos un pedido con ese folio y correo.'; }
    }
}
page_start(['title' => 'Seguimiento de pedido | Café Huasteca', 'description' => 'Consulta el estado de tu pedido de Café Huasteca con tu folio y correo.',
    'path' => 'seguimiento/', 'page' => 'seguimiento']);
?>
<section class="page narrow" aria-labelledby="h1">
  <?= breadcrumbs([['Inicio', ''], ['Seguimiento de pedido', 'seguimiento/']]) ?>
  <h1 id="h1">Seguimiento de pedido</h1>
  <p class="lead ed">Escribe el folio que recibiste al comprar y el correo con el que hiciste el pedido.</p>
  <form class="panel" method="post" action="<?= url('seguimiento/') ?>">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="field--row">
      <div class="field"><label for="folio">Folio</label><input id="folio" name="folio" required placeholder="CH-26-00001" value="<?= e($_POST['folio'] ?? '') ?>"></div>
      <div class="field"><label for="correo">Correo</label><input id="correo" name="correo" type="email" required value="<?= e($_POST['correo'] ?? '') ?>"></div>
    </div>
    <button class="btn">Consultar</button>
    <?php if ($err): ?><p class="form-msg err" role="alert"><?= e($err) ?></p><?php endif; ?>
  </form>
  <?php if (current_user()): ?><p class="small">También puedes ver todos tus pedidos en <a href="<?= url('cuenta/#pedidos') ?>">Mi cuenta</a>.</p><?php endif; ?>
</section>
<?php if ($o): ?><section class="page" aria-label="Detalle del pedido"><h2>Pedido <?= e($o['folio']) ?></h2><?= order_view($o) ?></section><?php endif; ?>
<?php page_end();
