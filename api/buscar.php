<?php
/**
 * Sugerencias del buscador (autocompletado). GET ?q=texto
 * Busca en productos (nombre, descripción, notas, tueste, categoría) y en el blog.
 * La intercalación utf8mb4_unicode_ci ignora acentos y mayúsculas ("cafe" encuentra "Café").
 */
require __DIR__ . '/../includes/bootstrap.php';
if (api_boot() !== 'GET') json_err('Método no permitido', 405);

$q = clean($_GET['q'] ?? '', 60);
$words = array_slice(array_filter(preg_split('/\s+/u', $q), fn($w) => mb_strlen($w) >= 2), 0, 5);
if (!$words) json_out(['productos' => [], 'articulos' => []]);
// Palabras de relleno: se ignoran si hay otras más específicas ("tueste medio" → "medio")
$stop = ['de', 'del', 'la', 'el', 'los', 'las', 'en', 'con', 'para', 'un', 'una', 'tueste', 'cafe', 'café'];
$useful = array_values(array_filter($words, fn($w) => !in_array(mb_strtolower($w), $stop, true)));
if ($useful) $words = $useful;

$like = fn($w) => '%' . addcslashes($w, '%_\\') . '%';
// Cada palabra debe aparecer en alguno de los campos
$pw = []; $pp = [];
foreach ($words as $w) { $pw[] = '(p.nombre LIKE ? OR p.descripcion LIKE ? OR p.notas LIKE ? OR p.tueste LIKE ? OR p.categoria LIKE ?)'; array_push($pp, ...array_fill(0, 5, $like($w))); }
$prods = q('SELECT p.id, p.slug, p.nombre, p.tueste, p.notas, p.imagen, MIN(pr.precio) desde, SUM(pr.stock) stock,
              (p.nombre LIKE ?) AS en_nombre
            FROM productos p JOIN presentaciones pr ON pr.producto_id = p.id
            WHERE p.activo = 1 AND ' . implode(' AND ', $pw) . '
            GROUP BY p.id ORDER BY en_nombre DESC, p.ventas DESC, p.orden LIMIT 6', array_merge([$like($q)], $pp))->fetchAll();

$bw = []; $bp = [];
foreach ($words as $w) { $bw[] = '(titulo LIKE ? OR extracto LIKE ? OR categoria LIKE ?)'; array_push($bp, ...array_fill(0, 3, $like($w))); }
$posts = q('SELECT slug, titulo, categoria FROM blog_posts WHERE publicado = 1 AND ' . implode(' AND ', $bw) . ' ORDER BY fecha DESC LIMIT 3', $bp)->fetchAll();

header('Cache-Control: private, max-age=30');
json_out([
    'productos' => array_map(fn($p) => ['nombre' => $p['nombre'], 'url' => url('cafes/' . $p['slug'] . '/'), 'img' => asset($p['imagen']),
        'detalle' => ($p['tueste'] === 'Variado' ? 'Selección especial' : 'Tueste ' . mb_strtolower($p['tueste'])) . ' · ' . $p['notas'],
        'precio' => money($p['desde']), 'agotado' => (int)$p['stock'] <= 0], $prods),
    'articulos' => array_map(fn($b) => ['titulo' => $b['titulo'], 'url' => url('blog/' . $b['slug'] . '/'), 'categoria' => $b['categoria']], $posts),
]);
