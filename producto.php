<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/data.php';

$p = product_by_slug((string)($_GET['slug'] ?? ''));
if (!$p) not_found();

$path = 'cafes/' . $p['slug'] . '/';
$rel = products(['tueste' => $p['tueste'] === 'Variado' ? null : $p['tueste'], 'exclude' => $p['id']]);
if (count($rel) < 3) $rel = array_merge($rel, array_filter(products(['exclude' => $p['id']]), fn($x) => !in_array($x['id'], array_column($rel, 'id'))));
$rel = array_slice($rel, 0, 4);
$resenas = q('SELECT nombre, calificacion, comentario, creado FROM resenas WHERE producto_id = ? AND aprobada = 1 ORDER BY creado DESC LIMIT 20', [$p['id']])->fetchAll();
$u = current_user();
$yaReseno = $u ? (bool)q('SELECT 1 FROM resenas WHERE producto_id=? AND usuario_id=?', [$p['id'], $u['id']])->fetchColumn() : false;
$first = null;
foreach ($p['presentaciones'] as $x) if ($x['stock'] > 0) { $first = $x; break; }
$tuesteSlug = TUESTES[$p['tueste']] ?? null;

$crumbs = [['Inicio', ''], ['Tienda', 'tienda/']];
if ($tuesteSlug) $crumbs[] = ['Tueste ' . mb_strtolower($p['tueste']), "tueste/$tuesteSlug/"];
$crumbs[] = [$p['nombre'], $path];

page_start([
    'title' => $p['meta_title'] ?: mb_substr($p['nombre'] . ' | Café artesanal de Huejutla · Café Huasteca', 0, 70),
    'description' => $p['meta_description'] ?: mb_substr($p['nombre'] . ': café artesanal ' . ($tuesteSlug ? "de tueste $tuesteSlug " : '') . 'de Huejutla, Hidalgo. ' . $p['descripcion'] . ' Desde ' . money($p['precio_desde']) . '.', 0, 158),
    'path' => $path, 'image' => $p['imagen'], 'og_type' => 'product', 'nav' => 'productos', 'page' => 'producto',
    'head' => jsonld(product_ld($p)),
]);
?>
<section class="page" aria-labelledby="h1">
  <?= breadcrumbs($crumbs) ?>
  <div class="product" id="product" data-id="<?= (int)$p['id'] ?>" data-name="<?= e($p['nombre']) ?>" data-slug="<?= e($p['slug']) ?>" data-img="<?= e($p['imagen']) ?>">
    <div class="gallery">
      <div class="gallery__main"><img id="gMain" src="<?= e(asset($p['galeria_arr'][0])) ?>" alt="<?= e(img_alt($p)) ?>" title="<?= e($p['nombre']) ?>" width="600" height="600" fetchpriority="high"></div>
      <?php if (count($p['galeria_arr']) > 1): ?>
      <div class="gallery__thumbs" role="group" aria-label="Galería de imágenes">
        <?php foreach ($p['galeria_arr'] as $i => $g): ?>
          <button type="button" data-src="<?= e(asset($g)) ?>" aria-current="<?= $i ? 'false' : 'true' ?>" aria-label="Ver imagen <?= $i + 1 ?>">
            <img src="<?= e(asset($g)) ?>" alt="<?= e($p['nombre'] . ', imagen ' . ($i + 1)) ?>" title="<?= e($p['nombre']) ?>" width="76" height="76" loading="lazy"></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="product__info">
      <p class="roast roast--<?= e(strtolower($p['tueste'])) ?>"><?= $p['tueste'] === 'Variado' ? 'Selección especial' : 'Tueste ' . e(mb_strtolower($p['tueste'])) ?></p>
      <h1 id="h1"><?= e($p['nombre']) ?></h1>
      <?php if ($p['n_resenas']): ?><p><a href="#opiniones" class="small"><?= stars((float)$p['rating'], (int)$p['n_resenas']) ?> opiniones</a></p><?php endif; ?>
      <p class="product__price" id="pPrice"><?= money($first['precio'] ?? $p['precio_desde']) ?></p>
      <p class="lead ed"><?= e($p['descripcion_larga'] ?: $p['descripcion']) ?></p>
      <dl class="facts">
        <div><dt>Tueste</dt><dd><?= e($p['tueste']) ?></dd></div>
        <div><dt>Notas de sabor</dt><dd><?= e($p['notas']) ?></dd></div>
        <div><dt>Categoría</dt><dd><?= e($p['categoria']) ?></dd></div>
      </dl>
      <fieldset>
        <legend class="small muted">Presentación</legend>
        <div class="sizes" id="sizes">
          <?php foreach ($p['presentaciones'] as $x): ?>
            <label><input type="radio" name="pres" value="<?= (int)$x['id'] ?>" data-price="<?= (float)$x['precio'] ?>" data-label="<?= e($x['etiqueta']) ?>" data-stock="<?= (int)$x['stock'] ?>"
              <?= $first && $first['id'] == $x['id'] ? 'checked' : '' ?> <?= $x['stock'] <= 0 ? 'disabled' : '' ?>>
              <span><?= e($x['etiqueta']) ?><small><?= $x['stock'] > 0 ? money($x['precio']) : 'Agotado' ?></small></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <p class="stock" id="pStock" aria-live="polite"></p>
      <div class="buyrow">
        <span class="qty"><button type="button" id="qMinus" aria-label="Menos">−</button><input id="qty" value="1" inputmode="numeric" aria-label="Cantidad"><button type="button" id="qPlus" aria-label="Más">+</button></span>
        <button class="btn" id="addBtn" <?= $first ? '' : 'disabled' ?>>Agregar al carrito</button>
        <button class="btn btn--ghost" id="buyBtn" <?= $first ? '' : 'disabled' ?>>Comprar ahora</button>
      </div>
      <?php if (!$first): ?><p class="notice">Producto agotado por ahora. <a href="<?= url('mesa-de-ayuda/?tipo=solicitud&categoria=productos&asunto=' . rawurlencode('Avísame cuando haya ' . $p['nombre'])) ?>">Pide que te avisemos</a>.</p><?php endif; ?>
      <?= share_buttons($path, $p['nombre'] . ' · Café Huasteca') ?>
      <?php if (wa_link('x')): ?><p class="small"><a href="<?= e(wa_link('Hola, tengo una duda sobre ' . $p['nombre'])) ?>" target="_blank" rel="noopener">¿Dudas? Pregúntanos por WhatsApp</a></p><?php endif; ?>
    </div>
  </div>
</section>

<section class="page reviews" id="opiniones" aria-labelledby="rT">
  <div>
    <h2 id="rT">Opiniones de clientes</h2>
    <?php if ($p['n_resenas']): ?><p class="lead"><?= stars((float)$p['rating']) ?> <?= number_format((float)$p['rating'], 1) ?> de 5 · <?= (int)$p['n_resenas'] ?> opiniones</p>
    <?php else: ?><p class="muted">Aún no hay opiniones de este café. ¡Sé el primero en compartir la tuya!</p><?php endif; ?>
    <?php if (!$u): ?>
      <p><a class="btn btn--ghost btn--sm" href="<?= url('cuenta/?next=' . rawurlencode($path)) ?>">Inicia sesión para opinar</a></p>
    <?php elseif ($yaReseno): ?>
      <p class="notice notice--ok">Gracias, ya registramos tu opinión sobre este café.</p>
    <?php else: ?>
      <form class="panel" id="reviewForm" novalidate>
        <h3>Escribe tu opinión</h3>
        <fieldset class="rate"><legend class="small muted">Calificación</legend>
          <?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" name="calificacion" id="rv<?= $s ?>" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?>><label for="rv<?= $s ?>" title="<?= $s ?> de 5">★</label><?php endfor; ?>
        </fieldset>
        <div class="field"><label for="rvT">Comentario</label><textarea id="rvT" name="comentario" rows="3" maxlength="1000" required></textarea></div>
        <button class="btn btn--sm">Publicar opinión</button>
        <p class="form-msg" data-msg role="alert"></p>
      </form>
    <?php endif; ?>
  </div>
  <div>
    <?php foreach ($resenas as $r): ?>
      <article class="review"><?= stars((float)$r['calificacion']) ?> <strong><?= e($r['nombre']) ?></strong> <span class="muted small">· <?= fecha_es($r['creado']) ?></span><p class="ed"><?= e($r['comentario']) ?></p></article>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($rel): ?>
<section class="page" aria-labelledby="relT">
  <h2 id="relT">También te puede gustar</h2>
  <div class="pgrid"><?php foreach ($rel as $r) echo product_card($r); ?></div>
</section>
<?php endif; ?>
<?php page_end(['producto']);
