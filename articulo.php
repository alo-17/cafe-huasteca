<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/data.php';

$b = q('SELECT * FROM blog_posts WHERE slug = ? AND publicado = 1', [(string)($_GET['slug'] ?? '')])->fetch();
if (!$b) not_found();
$path = 'blog/' . $b['slug'] . '/';
$rel = $b['productos_rel'] ? products(['ids' => explode(',', $b['productos_rel']), 'limit' => 4]) : [];
$otros = q('SELECT slug, titulo, categoria, fecha FROM blog_posts WHERE publicado = 1 AND id <> ? ORDER BY fecha DESC LIMIT 3', [$b['id']])->fetchAll();
page_start([
    'title' => $b['meta_title'] ?: mb_substr($b['titulo'] . ' | Café Huasteca', 0, 70),
    'description' => $b['meta_description'] ?: mb_substr($b['extracto'], 0, 158),
    'path' => $path, 'og_type' => 'article', 'page' => 'articulo',
    'head' => jsonld(['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $b['titulo'], 'description' => $b['extracto'],
        'image' => abs_url($b['imagen']), 'datePublished' => $b['fecha'], 'dateModified' => date('c', strtotime($b['actualizado'])),
        'author' => ['@type' => 'Organization', 'name' => $b['autor']], 'publisher' => ['@type' => 'Organization', 'name' => BRAND],
        'mainEntityOfPage' => abs_url($path), 'articleSection' => $b['categoria']])
        . '<meta property="article:published_time" content="' . e($b['fecha']) . '"><meta property="article:section" content="' . e($b['categoria']) . '">',
]);
?>
<article class="page narrow" aria-labelledby="h1">
  <?= breadcrumbs([['Inicio', ''], ['Blog', 'blog/'], [$b['categoria'], 'blog/categoria/' . slugify($b['categoria']) . '/'], [$b['titulo'], $path]]) ?>
  <p class="meta"><span><?= e($b['categoria']) ?></span> · <time datetime="<?= e($b['fecha']) ?>"><?= fecha_es($b['fecha']) ?></time> · Por <?= e($b['autor']) ?></p>
  <h1 id="h1"><?= e($b['titulo']) ?></h1>
  <p class="lead ed"><?= e($b['extracto']) ?></p>
  <img class="article__hero" src="<?= e(asset($b['imagen'])) ?>" alt="<?= e($b['imagen_alt']) ?>" title="<?= e($b['titulo']) ?>" width="1200" height="600" fetchpriority="high">
  <div class="prose"><?= safe_html($b['contenido']) ?></div>
  <?= share_buttons($path, $b['titulo']) ?>
</article>
<?php if ($rel): ?>
<section class="page" aria-labelledby="rpT"><h2 id="rpT">Cafés recomendados para este artículo</h2><div class="pgrid"><?php foreach ($rel as $p) echo product_card($p); ?></div></section>
<?php endif; ?>
<?php if ($otros): ?>
<section class="page narrow" aria-labelledby="moT"><h2 id="moT">Sigue leyendo</h2>
  <ul class="journal__list"><?php foreach ($otros as $o): ?><li><p class="meta"><span><?= e($o['categoria']) ?></span> · <?= fecha_es($o['fecha']) ?></p><h3><a href="<?= url('blog/' . $o['slug'] . '/') ?>"><?= e($o['titulo']) ?></a></h3></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
<?php page_end();
