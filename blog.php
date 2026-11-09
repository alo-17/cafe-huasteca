<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/data.php';

$cats = q('SELECT DISTINCT categoria FROM blog_posts WHERE publicado = 1 ORDER BY categoria')->fetchAll(PDO::FETCH_COLUMN);
$catSlug = (string)($_GET['cat'] ?? '');
$cat = null;
foreach ($cats as $c) if (slugify($c) === $catSlug) $cat = $c;
if ($catSlug !== '' && !$cat) not_found();
$lista = posts(0, $cat);
$path = $cat ? 'blog/categoria/' . slugify($cat) . '/' : 'blog/';
$title = $cat ? "$cat · Blog cafetero | Café Huasteca" : 'Blog cafetero: preparación, tueste y cultura del café | Café Huasteca';
page_start(['title' => $title, 'description' => $cat ? "Artículos de $cat sobre café artesanal de la Huasteca hidalguense." : 'Aprende a preparar café en casa, conoce los tipos de tueste, el tostado artesanal y la cultura del café en la Huasteca hidalguense.',
    'path' => $path, 'page' => 'blog',
    'head' => jsonld(['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => 'Blog cafetero de Café Huasteca', 'url' => abs_url('blog/'),
        'blogPost' => array_map(fn($b) => ['@type' => 'BlogPosting', 'headline' => $b['titulo'], 'url' => abs_url('blog/' . $b['slug'] . '/'), 'datePublished' => $b['fecha']], $lista)])]);
?>
<section class="page" aria-labelledby="h1">
  <?= breadcrumbs(array_values(array_filter([['Inicio', ''], ['Blog', 'blog/'], $cat ? [$cat, $path] : null]))) ?>
  <h1 id="h1"><?= $cat ? e($cat) : 'Blog cafetero' ?></h1>
  <p class="lead ed">Guías, consejos y cultura del café para disfrutar mejor cada taza.</p>
  <nav class="catlinks" aria-label="Categorías del blog">
    <a class="chip" href="<?= url('blog/') ?>" <?= !$cat ? 'aria-current="page"' : '' ?>>Todas</a>
    <?php foreach ($cats as $c): ?><a class="chip" href="<?= url('blog/categoria/' . slugify($c) . '/') ?>" <?= $cat === $c ? 'aria-current="page"' : '' ?>><?= e($c) ?></a><?php endforeach; ?>
  </nav>
  <div class="posts">
    <?php foreach ($lista as $i => $b): $href = url('blog/' . $b['slug'] . '/'); ?>
    <article>
      <a href="<?= e($href) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(asset($b['imagen'])) ?>" alt="<?= e($b['imagen_alt']) ?>" title="<?= e($b['titulo']) ?>" width="800" height="500" <?= $i ? 'loading="lazy"' : '' ?>></a>
      <div>
        <p class="meta"><span><?= e($b['categoria']) ?></span> · <time datetime="<?= e($b['fecha']) ?>"><?= fecha_es($b['fecha']) ?></time> · <?= e($b['autor']) ?></p>
        <h2><a href="<?= e($href) ?>"><?= e($b['titulo']) ?></a></h2>
        <p class="ed"><?= e($b['extracto']) ?></p>
        <a class="arrowlink" href="<?= e($href) ?>">Leer artículo →</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php page_end();
