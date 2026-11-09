<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = current_user();
$perfil = $u ? q('SELECT nombre, correo, telefono, direccion, cp, ciudad, estado FROM usuarios WHERE id = ?', [$u['id']])->fetch() : [];
require __DIR__ . '/includes/payments.php';
$online = pay_available();   // ['mercadopago' => 'real'|'simulado', ...]
$pagos = [
    'mercadopago' => ['Mercado Pago', 'Paga con tu cuenta de Mercado Pago, tarjeta, OXXO o transferencia SPEI en la página segura de Mercado Pago.', 'mp'],
    'paypal'      => ['PayPal', 'Paga con tu cuenta PayPal o con tarjeta a través de PayPal.', 'pp'],
    'tarjeta'     => ['Tarjeta de crédito o débito', 'Visa, Mastercard o American Express en la página segura de Stripe. Tus datos de tarjeta nunca pasan por nuestro sitio.', 'card'],
];
$first = array_key_first($online) ?? 'transferencia';
$estados = ['Aguascalientes','Baja California','Baja California Sur','Campeche','Chiapas','Chihuahua','Ciudad de México','Coahuila','Colima','Durango','Estado de México','Guanajuato','Guerrero','Hidalgo','Jalisco','Michoacán','Morelos','Nayarit','Nuevo León','Oaxaca','Puebla','Querétaro','Quintana Roo','San Luis Potosí','Sinaloa','Sonora','Tabasco','Tamaulipas','Tlaxcala','Veracruz','Yucatán','Zacatecas'];
$v = fn($k, $d = '') => e($perfil[$k] ?? $d);
page_start(['title' => 'Finalizar compra | Café Huasteca', 'description' => 'Datos de envío y método de pago.', 'path' => 'checkout/', 'robots' => 'noindex,nofollow', 'page' => 'checkout']);
?>
<section class="page" aria-labelledby="h1">
  <ol class="steps" aria-label="Pasos de compra"><li>1. Carrito</li><li aria-current="step">2. Datos y pago</li><li>3. Confirmación</li></ol>
  <h1 id="h1">Finalizar compra</h1>
  <?php if (!$u): ?><p class="notice">¿Ya tienes cuenta? <a href="<?= url('cuenta/?next=checkout/') ?>">Inicia sesión</a> para guardar el pedido en tu historial. También puedes comprar como invitado.</p><?php endif; ?>
  <form class="two" id="checkoutForm" novalidate>
    <div>
      <fieldset class="panel">
        <legend><h2>Datos de contacto</h2></legend>
        <div class="field"><label for="nombre">Nombre completo *</label><input id="nombre" name="nombre" required maxlength="120" autocomplete="name" value="<?= $v('nombre') ?>"></div>
        <div class="field--row">
          <div class="field"><label for="correo">Correo *</label><input id="correo" name="correo" type="email" required maxlength="190" autocomplete="email" value="<?= $v('correo') ?>"></div>
          <div class="field"><label for="telefono">Teléfono (10 dígitos) *</label><input id="telefono" name="telefono" type="tel" required pattern="[0-9 +\(\)\-]{10,20}" inputmode="tel" maxlength="20" autocomplete="tel" value="<?= $v('telefono') ?>"></div>
        </div>
      </fieldset>
      <fieldset class="panel" style="margin-top:1rem">
        <legend><h2>Dirección de envío</h2></legend>
        <div class="field"><label for="direccion">Calle, número y colonia *</label><input id="direccion" name="direccion" required maxlength="255" autocomplete="street-address" value="<?= $v('direccion') ?>"></div>
        <div class="field--row">
          <div class="field"><label for="cp">Código postal *</label><input id="cp" name="cp" required pattern="[0-9]{5}" inputmode="numeric" maxlength="5" autocomplete="postal-code" value="<?= $v('cp') ?>"></div>
          <div class="field"><label for="ciudad">Ciudad *</label><input id="ciudad" name="ciudad" required maxlength="80" autocomplete="address-level2" value="<?= $v('ciudad') ?>"></div>
          <div class="field"><label for="estado">Estado *</label>
            <select id="estado" name="estado" required autocomplete="address-level1"><option value="">Selecciona</option>
              <?php foreach ($estados as $es): ?><option <?= ($perfil['estado'] ?? 'Hidalgo') === $es ? 'selected' : '' ?>><?= $es ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="field"><label for="notas">Indicaciones para la entrega (opcional)</label><textarea id="notas" name="notas" rows="2" maxlength="500"></textarea></div>
      </fieldset>
      <fieldset class="panel" style="margin-top:1rem">
        <legend><h2>Método de envío</h2></legend>
        <div class="radios" id="shipOpts"></div>
      </fieldset>
      <fieldset class="panel" style="margin-top:1rem">
        <legend><h2>Método de pago</h2></legend>
        <p class="small muted" style="margin-top:-.4rem">Pago en línea</p>
        <div class="radios">
          <?php foreach ($pagos as $k => [$n, $d, $ico]): $modo = $online[$k] ?? null; ?>
          <label class="<?= $modo ? '' : 'disabled' ?>"><input type="radio" name="pago" value="<?= $k ?>" <?= $modo ? '' : 'disabled' ?> <?= $k === $first ? 'checked' : '' ?>>
            <span class="payico payico--<?= $ico ?>" aria-hidden="true"></span>
            <span><?= e($n) ?><?php if ($modo === 'simulado'): ?> <em class="tag-demo">simulado</em><?php endif; ?><small><?= $modo ? e($d) : 'Se activa al configurar sus llaves.' ?></small></span></label>
          <?php endforeach; ?>
        </div>
        <p class="small muted">Otras formas de pago</p>
        <div class="radios">
          <label><input type="radio" name="pago" value="transferencia" <?= $first === 'transferencia' ? 'checked' : '' ?>><span class="payico payico--bank" aria-hidden="true"></span><span>Transferencia bancaria<small>Te enviamos los datos de pago con tu folio. El pedido se prepara al confirmar el pago.</small></span></label>
          <label><input type="radio" name="pago" value="contra_entrega"><span class="payico payico--cash" aria-hidden="true"></span><span>Pago contra entrega<small>Solo para "Recoger en Huejutla".</small></span></label>
        </div>
        <p class="small muted">🔒 No guardamos datos de tarjetas ni cuentas bancarias: los pagos en línea se hacen en la página segura de cada proveedor.</p>
        <?php if (in_array('simulado', $online, true)): ?><p class="notice small">Modo demostración: los pagos marcados como "simulado" no cobran dinero. Se convierten en reales al poner las llaves de cada pasarela en la configuración.</p><?php endif; ?>
      </fieldset>
    </div>
    <aside class="panel panel--sticky" aria-labelledby="sumT">
      <h2 id="sumT">Tu pedido</h2>
      <div id="sumLines"></div>
      <div class="coupon"><label class="sr" for="cupon">Cupón</label><input id="cupon" placeholder="Cupón" maxlength="30"><button type="button" class="btn btn--sm btn--ghost" id="applyCoupon">Aplicar</button></div>
      <p class="form-msg" id="couponMsg" role="status"></p>
      <div class="sumrow"><span>Subtotal</span><strong id="sSub">$0</strong></div>
      <div class="sumrow"><span>Descuento</span><strong id="sDisc">$0</strong></div>
      <div class="sumrow"><span>Envío</span><strong id="sShip">$0</strong></div>
      <div class="sumrow sumrow--total"><span>Total</span><strong id="sTotal">$0</strong></div>
      <label class="check"><input type="checkbox" name="terminos" required> Acepto los <a href="<?= url('legal/terminos/') ?>" target="_blank">términos y condiciones</a> y el <a href="<?= url('legal/privacidad/') ?>" target="_blank">aviso de privacidad</a>.</label>
      <button class="btn btn--block" id="placeOrder" style="margin-top:1rem">Confirmar pedido</button>
      <p class="form-msg" data-msg role="alert"></p>
    </aside>
  </form>
</section>
<?php page_end(['carrito']);
