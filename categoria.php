<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/data.php';

$info = [
    'claro'  => ['Claro', 'El tueste claro conserva la acidez y las notas frutales del grano. Es ideal para cafetera de filtro, V60 o prensa francesa.'],
    'medio'  => ['Medio', 'El tueste medio equilibra dulzor, cuerpo y acidez. Funciona muy bien en cafetera de filtro, prensa francesa y moka.'],
    'oscuro' => ['Oscuro', 'El tueste oscuro da cuerpo intenso y sabor tostado. Es una buena opción para espresso, moka y bebidas con leche.'],
];
$t = $_GET['t'] ?? '';
if ($t !== '' && !isset($info[$t])) not_found();
$tuesteFijo = $t ? $info[$t][0] : '';
$lista = products($t ? ['tueste' => $tuesteFijo] : []);
$path = $t ? "tueste/$t/" : 'tienda/';
$h1 = $t ? "Café de tueste $t artesanal de Huejutla" : 'Tienda de café artesanal de la Huasteca';
$crumbs = [['Inicio', ''], ['Tienda', 'tienda/']];
if ($t) $crumbs[] = ["Tueste $t", $path];

page_start([
    'title' => $t ? "Café de tueste $t artesanal de Huejutla | Café Huasteca" : 'Comprar café artesanal de Huejutla en línea | Café Huasteca',
    'description' => $t ? mb_substr("Compra café de tueste $t artesanal de la Huasteca hidalguense. " . $info[$t][1], 0, 158)
                        : 'Compra café artesanal tostado en Huejutla: tueste claro, medio y oscuro en 250 g, 500 g y 1 kg. Envíos a todo México.',
    'path' => $path, 'nav' => 'productos', 'page' => $t ? "tueste-$t" : 'tienda',
    'head' => jsonld(['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $h1, 'url' => abs_url($path),
        'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(fn($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1,
            'url' => abs_url('cafes/' . $p['slug'] . '/'), 'name' => $p['nombre']], $lista, array_keys($lista))]]),
]);
?>
<section class="page" aria-labelledby="h1">
  <?= breadcrumbs($crumbs) ?>
  <h1 id="h1"><?= e($h1) ?></h1>
  <p class="lead ed"><?= e($t ? $info[$t][1] : 'Todos nuestros cafés en un solo lugar. Busca por nombre o sabor, filtra por tueste, precio o presentación y ordena por popularidad.') ?></p>
  <nav class="catlinks" aria-label="Categorías">
    <a class="chip" href="<?= url('tienda/') ?>" <?= !$t ? 'aria-current="page"' : '' ?>>Todos</a>
    <?php foreach ($info as $k => [$n]): ?><a class="chip" href="<?= url("tueste/$k/") ?>" <?= $t === $k ? 'aria-current="page"' : '' ?>>Tueste <?= mb_strtolower($n) ?></a><?php endforeach; ?>
  </nav>
  <?php include __DIR__ . '/includes/catalog-filters.php'; ?>
  <h2 class="sr">Productos</h2>
  <p class="empty" id="pempty" hidden>No encontramos cafés con esos filtros. <button class="linkbtn" data-reset-filters>Quitar filtros</button></p>
  <div class="pgrid" id="pgrid">
    <?php foreach ($lista as $i => $p) echo product_card($p, $i > 3); ?>
  </div>
</section>
<?php page_end(['catalogo']);
