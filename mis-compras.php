<?php
/** Mis compras: historial de compras del cliente con estado de envío, filtros y búsqueda. */
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/orders.php';

$u = current_user();
if (!$u) { header('Location: ' . url('cuenta/?next=mis-compras/'), true, 303); exit; }

$todas = array_map('order_load', q('SELECT folio FROM pedidos WHERE usuario_id = ? ORDER BY id DESC', [$u['id']])->fetchAll(PDO::FETCH_COLUMN));
$grupos = ['todas' => 'Todas', 'curso' => 'En curso', 'entregadas' => 'Entregadas', 'canceladas' => 'Canceladas'];
$cuenta = ['todas' => count($todas), 'curso' => 0, 'entregadas' => 0, 'canceladas' => 0];
foreach ($todas as $o) $cuenta[order_group($o['estado'])]++;

$f = isset($grupos[$_GET['f'] ?? '']) ? $_GET['f'] : 'todas';
$buscar = clean($_GET['buscar'] ?? '', 60);
$lista = array_filter($todas, function ($o) use ($f, $buscar) {
    if ($f !== 'todas' && order_group($o['estado']) !== $f) return false;
    if ($buscar === '') return true;
    $txt = slugify($o['folio'] . ' ' . implode(' ', array_column($o['items'], 'nombre')));   // sin acentos ni mayúsculas
    return str_contains($txt, slugify($buscar));
});
// Agrupadas por día de compra, como un historial
$porDia = [];
foreach ($lista as $o) $porDia[date('Y-m-d', strtotime($o['creado']))][] = $o;
// Total comprado: sin canceladas ni pagos en línea/transferencias aún no confirmados (contra entrega sí cuenta)
$gastado = array_sum(array_map(fn($o) => $o['estado'] === 'cancelado' || ($o['estado'] === 'pendiente_pago' && $o['metodo_pago'] !== 'contra_entrega') ? 0 : (float)$o['total'], $todas));

page_start(['title' => 'Mis compras | Café Huasteca', 'description' => 'Historial de tus compras en Café Huasteca.', 'path' => 'mis-compras/',
    'robots' => 'noindex,nofollow', 'page' => 'compras']);
$link = fn($g) => url('mis-compras/') . ($g !== 'todas' ? '?f=' . $g : '') . ($buscar !== '' ? ($g !== 'todas' ? '&' : '?') . 'buscar=' . rawurlencode($buscar) : '');
?>
<section class="page compras" aria-labelledby="h1">
  <div class="compras__head">
    <div>
      <p class="eyebrow">Hola, <?= e(explode(' ', $u['nombre'])[0]) ?></p>
      <h1 id="h1">Mis compras</h1>
      <?php if ($todas): ?><p class="muted"><?= count($todas) ?> <?= count($todas) === 1 ? 'compra' : 'compras' ?> · <?= money2($gastado) ?> en café</p><?php endif; ?>
    </div>
    <?php if ($todas): ?>
    <form class="compras__search" role="search" action="<?= url('mis-compras/') ?>">
      <?php if ($f !== 'todas'): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?>
      <label class="sr" for="bq">Buscar en mis compras</label>
      <input id="bq" name="buscar" type="search" value="<?= e($buscar) ?>" placeholder="Buscar por café o folio" autocomplete="off">
      <button class="btn btn--sm">Buscar</button>
    </form>
    <?php endif; ?>
  </div>

  <?php if ($todas): ?>
  <nav class="chips compras__chips" aria-label="Filtrar compras">
    <?php foreach ($grupos as $g => $lbl): ?>
      <a class="chip" href="<?= e($link($g)) ?>"<?= $g === $f ? ' aria-current="page"' : '' ?>><?= e($lbl) ?> <span><?= $cuenta[$g] ?></span></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>

  <?php if (!$todas): ?>
    <div class="empty compras__empty">
      <svg viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" aria-hidden="true"><path d="M4 10h12v4a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M16 11h1.5a2.5 2.5 0 0 1 0 5H16M8 3.5c-.8.9.8 1.6 0 2.6M12 3.5c-.8.9.8 1.6 0 2.6"/></svg>
      <h2>Tu taza está vacía</h2>
      <p>Aún no tienes compras con esta cuenta. Cuando compres, aquí verás el estado de tu envío.</p>
      <p><a class="btn" href="<?= url('tienda/') ?>">Descubrir cafés</a></p>
      <p class="small muted">¿Compraste sin iniciar sesión? Consulta tu pedido en <a href="<?= url('seguimiento/') ?>">Seguimiento</a> con tu folio y correo.</p>
    </div>
  <?php elseif (!$lista): ?>
    <p class="empty">No encontramos compras<?= $buscar !== '' ? ' con “' . e($buscar) . '”' : '' ?> en «<?= e($grupos[$f]) ?>». <a href="<?= url('mis-compras/') ?>">Ver todas</a></p>
  <?php else: ?>
    <?php foreach ($porDia as $dia => $ords): $t = strtotime($dia); ?>
      <div class="compras__day">
        <h2 class="compras__date"><?= e(fecha_larga($t)) ?><?= date('Y', $t) !== date('Y') ? ' de ' . date('Y', $t) : '' ?></h2>
        <?php foreach ($ords as $o) echo purchase_card($o); ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php page_end(['compras']);
