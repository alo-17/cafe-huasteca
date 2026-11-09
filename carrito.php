<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
page_start(['title' => 'Tu carrito | Café Huasteca', 'description' => 'Revisa los cafés de tu carrito, aplica cupones y calcula el envío.',
    'path' => 'carrito/', 'robots' => 'noindex,follow', 'page' => 'carrito']);
?>
<section class="page" aria-labelledby="h1">
  <ol class="steps" aria-label="Pasos de compra"><li aria-current="step">1. Carrito</li><li>2. Datos y pago</li><li>3. Confirmación</li></ol>
  <h1 id="h1">Tu carrito</h1>
  <div id="cartWarn"></div>
  <div class="two" id="cartPage">
    <div>
      <table class="cart-table" aria-label="Productos en el carrito">
        <thead><tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th><span class="sr">Quitar</span></th></tr></thead>
        <tbody id="cartRows"><tr><td colspan="5" class="muted">Cargando…</td></tr></tbody>
      </table>
      <p><a href="<?= url('tienda/') ?>">← Seguir comprando</a></p>
    </div>
    <aside class="panel panel--sticky" aria-labelledby="sumT">
      <h2 id="sumT">Resumen</h2>
      <form class="coupon" id="couponForm">
        <label class="sr" for="cupon">Cupón de descuento</label>
        <input id="cupon" placeholder="Cupón de descuento" autocomplete="off" maxlength="30">
        <button class="btn btn--sm btn--ghost">Aplicar</button>
      </form>
      <p class="form-msg" id="couponMsg" role="status"></p>
      <h3 class="small muted">Envío</h3>
      <div class="radios" id="shipOpts"></div>
      <div class="sumrow"><span>Subtotal</span><strong id="sSub">$0</strong></div>
      <div class="sumrow"><span>Descuento</span><strong id="sDisc">$0</strong></div>
      <div class="sumrow"><span>Envío</span><strong id="sShip">$0</strong></div>
      <div class="sumrow sumrow--total"><span>Total</span><strong id="sTotal">$0</strong></div>
      <a class="btn btn--block" id="goCheckout" href="<?= url('checkout/') ?>">Continuar con la compra</a>
      <p class="small muted">Los precios y existencias se confirman en el servidor al pagar.</p>
    </aside>
  </div>
</section>
<?php page_end(['carrito']);
