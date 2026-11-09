<?php
/** Consultas de catálogo/blog y componentes HTML reutilizables. */

function products(array $f = []): array {
    $where = ['p.activo = 1']; $params = [];
    if (!empty($f['tueste'])) { $where[] = 'p.tueste = ?'; $params[] = $f['tueste']; }
    if (!empty($f['ids'])) {
        $ids = array_values(array_filter(array_map('intval', $f['ids'])));
        if (!$ids) return [];
        $where[] = 'p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')'; array_push($params, ...$ids);
    }
    if (!empty($f['exclude'])) { $where[] = 'p.id <> ?'; $params[] = (int)$f['exclude']; }
    $rows = q('SELECT p.*, COALESCE(r.prom,0) AS rating, COALESCE(r.n,0) AS n_resenas
               FROM productos p
               LEFT JOIN (SELECT producto_id, AVG(calificacion) prom, COUNT(*) n FROM resenas WHERE aprobada=1 GROUP BY producto_id) r ON r.producto_id = p.id
               WHERE ' . implode(' AND ', $where) . ' ORDER BY p.orden, p.id' . (!empty($f['limit']) ? ' LIMIT ' . (int)$f['limit'] : ''), $params)->fetchAll();
    if (!$rows) return [];
    $pres = q('SELECT * FROM presentaciones WHERE producto_id IN (' . implode(',', array_column($rows, 'id')) . ') ORDER BY orden, gramos')->fetchAll();
    $by = [];
    foreach ($pres as $x) $by[$x['producto_id']][] = $x;
    foreach ($rows as &$r) {
        $r['presentaciones'] = $by[$r['id']] ?? [];
        $r['stock_total'] = array_sum(array_column($r['presentaciones'], 'stock'));
        $r['precio_desde'] = $r['presentaciones'] ? min(array_column($r['presentaciones'], 'precio')) : 0;
        $r['galeria_arr'] = json_decode((string)$r['galeria'], true) ?: array_filter([$r['imagen']]);
    }
    return $rows;
}

function product_by_slug(string $slug): ?array {
    $id = q('SELECT id FROM productos WHERE slug = ? AND activo = 1', [$slug])->fetchColumn();
    return $id ? (products(['ids' => [$id]])[0] ?? null) : null;
}

function img_alt(array $p): string {
    return 'Bolsa de café artesanal ' . $p['nombre'] . ($p['tueste'] !== 'Variado' ? ' de tueste ' . mb_strtolower($p['tueste']) : '') . ' de Huejutla, Hidalgo';
}

function stars(float $r, int $n = 0): string {
    $full = (int)round($r);
    $s = '<span class="stars" aria-label="Calificación ' . number_format($r, 1) . ' de 5">' . str_repeat('★', $full) . '<span class="stars__off">' . str_repeat('★', 5 - $full) . '</span></span>';
    return $n ? $s . ' <span class="muted small">(' . $n . ')</span>' : $s;
}

/** Tarjeta de producto para catálogo (con atributos data-* para filtrar en el navegador). */
function product_card(array $p, bool $lazy = true): string {
    $pres = $p['presentaciones'];
    $avail = $p['stock_total'] > 0;
    $sizes = implode(' ', array_map(fn($x) => (int)$x['gramos'], $pres));
    $first = null;
    foreach ($pres as $x) if ($x['stock'] > 0) { $first = $x; break; }
    $first = $first ?: ($pres[0] ?? null);
    $href = url('cafes/' . $p['slug'] . '/');
    ob_start(); ?>
<article class="pcard" data-id="<?= (int)$p['id'] ?>" data-name="<?= e(mb_strtolower($p['nombre'] . ' ' . $p['descripcion'] . ' ' . $p['notas'] . ' ' . $p['tueste'])) ?>"
  data-roast="<?= e($p['tueste']) ?>" data-price="<?= (float)$p['precio_desde'] ?>" data-sizes="<?= e($sizes) ?>"
  data-stock="<?= $avail ? 1 : 0 ?>" data-pop="<?= (int)$p['ventas'] * 10 + (float)$p['rating'] + (int)$p['destacado'] ?>" data-order="<?= (int)$p['orden'] ?>">
  <a class="pcard__img" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true">
    <img src="<?= e(asset($p['imagen'])) ?>" alt="<?= e(img_alt($p)) ?>" title="<?= e($p['nombre']) ?>" width="600" height="600" <?= $lazy ? 'loading="lazy" decoding="async"' : '' ?>>
    <?php if (!$avail): ?><span class="badge badge--out">Agotado</span><?php elseif ($p['destacado']): ?><span class="badge">Favorito</span><?php endif; ?>
  </a>
  <div class="pcard__body">
    <p class="roast roast--<?= e(strtolower($p['tueste'])) ?>"><?= $p['tueste'] === 'Variado' ? 'Selección especial' : 'Tueste ' . e(mb_strtolower($p['tueste'])) ?></p>
    <h3><a href="<?= e($href) ?>"><?= e($p['nombre']) ?></a></h3>
    <p class="pcard__desc ed"><?= e($p['descripcion']) ?></p>
    <p class="notes"><span>Notas:</span> <?= e($p['notas']) ?></p>
    <?php if ($p['n_resenas']): ?><p class="small"><?= stars((float)$p['rating'], (int)$p['n_resenas']) ?></p><?php endif; ?>
    <div class="pcard__buy">
      <div class="pcard__price"><strong data-price-out><?= money($first['precio'] ?? 0) ?></strong> <span class="muted" data-size-out><?= e($first['etiqueta'] ?? '') ?></span></div>
      <label class="sr" for="sz<?= (int)$p['id'] ?>">Presentación de <?= e($p['nombre']) ?></label>
      <select id="sz<?= (int)$p['id'] ?>" data-size-select>
        <?php foreach ($pres as $x): ?>
          <option value="<?= (int)$x['id'] ?>" data-price="<?= (float)$x['precio'] ?>" data-label="<?= e($x['etiqueta']) ?>" data-stock="<?= (int)$x['stock'] ?>" <?= $first && $x['id'] == $first['id'] ? 'selected' : '' ?> <?= $x['stock'] <= 0 ? 'disabled' : '' ?>><?= e($x['etiqueta']) ?><?= $x['stock'] <= 0 ? ' · agotado' : '' ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn--sm" data-add data-name="<?= e($p['nombre']) ?>" data-slug="<?= e($p['slug']) ?>" data-img="<?= e($p['imagen']) ?>" <?= $avail ? '' : 'disabled' ?>><?= $avail ? 'Agregar' : 'Agotado' ?></button>
    </div>
  </div>
</article>
<?php
    return (string)ob_get_clean();
}

function product_ld(array $p): array {
    $offers = array_map(fn($x) => ['@type' => 'Offer', 'name' => $x['etiqueta'], 'price' => number_format((float)$x['precio'], 2, '.', ''),
        'priceCurrency' => 'MXN', 'availability' => $x['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => abs_url('cafes/' . $p['slug'] . '/')], $p['presentaciones']);
    $ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['nombre'], 'description' => $p['descripcion'],
        'image' => array_map('abs_url', $p['galeria_arr']), 'sku' => 'CH-' . $p['id'], 'brand' => ['@type' => 'Brand', 'name' => BRAND],
        'category' => $p['categoria'], 'offers' => count($offers) === 1 ? $offers[0] : [
            '@type' => 'AggregateOffer', 'priceCurrency' => 'MXN', 'lowPrice' => min(array_column($offers, 'price')),
            'highPrice' => max(array_column($offers, 'price')), 'offerCount' => count($offers), 'offers' => $offers]];
    if ($p['n_resenas'] > 0) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round((float)$p['rating'], 1), 'reviewCount' => (int)$p['n_resenas']];
    return $ld;
}

function posts(int $limit = 0, ?string $cat = null): array {
    $sql = 'SELECT * FROM blog_posts WHERE publicado = 1' . ($cat ? ' AND categoria = ?' : '') . ' ORDER BY fecha DESC, id DESC' . ($limit ? ' LIMIT ' . $limit : '');
    return q($sql, $cat ? [$cat] : [])->fetchAll();
}

function fecha_es(string $d): string {
    $m = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($d);
    return date('j', $t) . ' de ' . $m[(int)date('n', $t)] . ' de ' . date('Y', $t);
}

/** Permite solo etiquetas básicas en el contenido del blog (evita XSS si el admin pega HTML). */
function safe_html(string $html): string {
    $html = strip_tags($html, '<h2><h3><p><ul><ol><li><strong><em><a><br><blockquote>');
    $html = preg_replace('/\s(on\w+|style)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    return preg_replace('/href\s*=\s*(["\'])\s*(javascript|data):[^"\']*\1/i', 'href="#"', $html);
}

function share_buttons(string $path, string $title): string {
    $u = rawurlencode(abs_url($path)); $t = rawurlencode($title);
    return '<div class="share" aria-label="Compartir"><span class="muted small">Compartir:</span>'
        . '<a href="https://www.facebook.com/sharer/sharer.php?u=' . $u . '" target="_blank" rel="noopener">Facebook</a>'
        . '<a href="https://wa.me/?text=' . $t . '%20' . $u . '" target="_blank" rel="noopener">WhatsApp</a>'
        . '<a href="https://twitter.com/intent/tweet?url=' . $u . '&amp;text=' . $t . '" target="_blank" rel="noopener">X</a>'
        . '<button type="button" class="linkbtn" data-copy="' . e(abs_url($path)) . '">Copiar enlace</button></div>';
}
