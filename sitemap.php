<?php
// Sitemap XML dinámico: se genera desde MySQL en cada petición (productos, categorías, blog y páginas públicas).
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$x = fn($s) => htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$today = date('Y-m-d');
$urls = [];
$add = function (string $path, string $pri, string $freq, string $mod, string $extra = '') use (&$urls, $x) {
    $urls[] = "  <url><loc>{$x(abs_url($path))}</loc><lastmod>$mod</lastmod><changefreq>$freq</changefreq><priority>$pri</priority>$extra</url>";
};
$img = fn($src, $title) => "<image:image><image:loc>{$x(abs_url($src))}</image:loc><image:title>{$x($title)}</image:title></image:image>";

$add('', '1.0', 'weekly', $today, $img('images/og-cafe-huasteca.webp', 'Café Huasteca, café artesanal de Huejutla')
    . '<video:video><video:thumbnail_loc>' . $x(abs_url('images/hero-cafe-huasteca.webp')) . '</video:thumbnail_loc><video:title>Tostado de café artesanal en Huejutla</video:title>'
    . '<video:description>Video corto del tostado artesanal del café de la Huasteca hidalguense.</video:description><video:content_loc>' . $x(abs_url('videos/tostado-cafe-huasteca.mp4')) . '</video:content_loc><video:duration>6</video:duration></video:video>');
$add('tienda/', '0.9', 'daily', $today);
foreach (['claro', 'medio', 'oscuro'] as $t) $add("tueste/$t/", '0.8', 'weekly', $today);
foreach (q('SELECT slug, nombre, imagen, DATE(actualizado) m FROM productos WHERE activo = 1 ORDER BY orden')->fetchAll() as $p)
    $add('cafes/' . $p['slug'] . '/', '0.9', 'weekly', $p['m'], $img($p['imagen'], 'Café artesanal ' . $p['nombre']));
$add('blog/', '0.7', 'weekly', $today);
$cats = [];
foreach (q('SELECT slug, titulo, categoria, imagen, GREATEST(fecha, DATE(actualizado)) m FROM blog_posts WHERE publicado = 1 ORDER BY fecha DESC')->fetchAll() as $b) {
    $add('blog/' . $b['slug'] . '/', '0.7', 'monthly', $b['m']);
    $cats[slugify($b['categoria'])] = true;
}
foreach (array_keys($cats) as $c) $add("blog/categoria/$c/", '0.5', 'weekly', $today);
foreach (['servicios/', 'mesa-de-ayuda/', 'seguimiento/'] as $p) $add($p, '0.5', 'monthly', $today);
foreach (['privacidad', 'terminos', 'envios', 'devoluciones', 'pagos'] as $p) $add("legal/$p/", '0.3', 'yearly', '2026-11-09');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
   . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n"
   . implode("\n", $urls) . "\n</urlset>\n";
