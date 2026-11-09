<?php
/**
 * Genera imágenes WebP demostrativas de los productos (empaque + detalle) con PHP-GD.
 * Uso:  php tools/make_media.php [carpeta-de-fuentes-ttf]
 * Las imágenes son ilustraciones de ejemplo: reemplázalas por fotografías reales en WebP
 * con el mismo nombre (images/<slug>.webp y images/<slug>-detalle.webp), máx. 200 KB.
 */
if (PHP_SAPI !== 'cli') exit('Solo desde la terminal');
$fontDir = rtrim($argv[1] ?? (PHP_OS_FAMILY === 'Windows' ? 'C:/Windows/Fonts' : '/usr/share/fonts/truetype/dejavu'), '/\\');
$F = [
    'bold' => first_font($fontDir, ['segoeuib.ttf', 'arialbd.ttf', 'DejaVuSans-Bold.ttf']),
    'reg'  => first_font($fontDir, ['segoeui.ttf', 'arial.ttf', 'DejaVuSans.ttf']),
    'ital' => first_font($fontDir, ['georgiai.ttf', 'DejaVuSerif-Italic.ttf', 'arial.ttf']),
];
function first_font($dir, $names) { foreach ($names as $n) if (is_file("$dir/$n")) return "$dir/$n"; fwrite(STDERR, "No se encontró fuente TTF en $dir\n"); exit(1); }

$out = dirname(__DIR__) . '/images';
$P = [
    ['pluma-hidalgo-tostado', 'Pluma Hidalgo', 'tostado', 'TUESTE MEDIO', '#C47A45', 'Panela · Nuez'],
    ['mezcla-huasteca', 'Mezcla', 'Huasteca', 'TUESTE MEDIO', '#A85E2C', 'Chocolate · Final suave'],
    ['cafe-claro-lavado', 'Claro', 'lavado', 'TUESTE CLARO', '#D6C2A6', 'Frutal · Acidez suave'],
    ['cafe-oscuro-de-montana', 'Oscuro de', 'montaña', 'TUESTE OSCURO', '#3A2C22', 'Tostado · Intenso'],
    ['cafe-de-temporada', 'Café de', 'temporada', 'EDICIÓN LIMITADA', '#5B9E8F', 'Perfil según el lote'],
    ['paquete-degustacion', 'Paquete', 'degustación', '3 × 250 g', '#C0607A', 'Selección de la casa'],
    ['cafe-de-olla-huasteco', 'Café', 'de olla', 'MOLIDO GRUESO', '#8E5732', 'Piloncillo · Canela'],
    ['cafe-descafeinado-natural', 'Descafeinado', 'natural', 'TUESTE CLARO', '#D8A954', 'Limpio · Amable'],
];

const S = 2;   // supersampling para bordes suaves
function hex($im, $h, $a = 0) { [$r, $g, $b] = sscanf($h, '#%02x%02x%02x'); return imagecolorallocatealpha($im, $r, $g, $b, $a); }
function shade($h, $f) { [$r, $g, $b] = sscanf($h, '#%02x%02x%02x'); $c = fn($v) => max(0, min(255, (int)round($v * $f))); return sprintf('#%02x%02x%02x', $c($r), $c($g), $c($b)); }
function canvas($w, $h) {
    $im = imagecreatetruecolor($w * S, $h * S); imagealphablending($im, true); imageantialias($im, true);
    // Fondo con degradado radial suave
    imagefill($im, 0, 0, hex($im, '#15100D'));
    $cx = $w * S / 2; $cy = $h * S * .42; $max = max($w, $h) * S * .75;
    for ($r = $max; $r > 0; $r -= 6 * S) { $t = $r / $max; imagefilledellipse($im, (int)$cx, (int)$cy, (int)($r * 2), (int)($r * 2), hex($im, '#3A2C22', (int)(127 - 9 * (1 - $t)))); }
    return $im;
}
function text_c($im, $font, $size, $y, $str, $col, $cx) {
    $b = imagettfbbox($size * S, 0, $font, $str); $w = $b[2] - $b[0];
    imagettftext($im, (int)($size * S), 0, (int)($cx - $w / 2), (int)$y, $col, $font, $str);
}
function bean($im, $x, $y, $rx, $ry, $ang, $col, $line) {
    $pts = []; for ($i = 0; $i < 36; $i++) { $t = $i / 36 * 2 * M_PI; $px = $rx * cos($t); $py = $ry * sin($t);
        $pts[] = (int)($x + $px * cos($ang) - $py * sin($ang)); $pts[] = (int)($y + $px * sin($ang) + $py * cos($ang)); }
    imagefilledpolygon($im, $pts, $col);
    imagesetthickness($im, max(2, (int)($rx / 6)));
    $p = []; for ($i = -10; $i <= 10; $i++) { $u = $i / 10 * $rx * .8; $v = sin($i / 10 * M_PI) * $ry * .25; $p[] = [$x + $u * cos($ang) - $v * sin($ang), $y + $u * sin($ang) + $v * cos($ang)]; }
    for ($i = 1; $i < count($p); $i++) imageline($im, (int)$p[$i - 1][0], (int)$p[$i - 1][1], (int)$p[$i][0], (int)$p[$i][1], $line);
    imagesetthickness($im, 1);
}
function bag($im, $cx, $by, $w, $h, $color, $name1, $name2, $roast, $F) {
    $x0 = $cx - $w / 2; $x1 = $cx + $w / 2; $top = $by - $h;
    imagefilledellipse($im, (int)$cx, (int)($by + 8 * S), (int)($w * 1.25), (int)(40 * S), hex($im, '#000000', 70));
    imagefilledpolygon($im, [(int)($x0 + 10 * S), (int)$top, (int)($x1 - 10 * S), (int)$top, (int)$x1, (int)$by, (int)$x0, (int)$by], hex($im, $color));
    imagefilledpolygon($im, [(int)($x0 + 10 * S), (int)$top, (int)($cx), (int)$top, (int)($cx), (int)$by, (int)$x0, (int)$by], hex($im, shade($color, 1.08), 40));
    imagefilledrectangle($im, (int)($x0 + 10 * S), (int)$top, (int)($x1 - 10 * S), (int)($top + $h * .08), hex($im, shade($color, .7)));
    // Franja textil
    $ty = $top + $h * .14; $cols = ['#C0607A', '#D8A954', '#5B9E8F', '#F5ECDF'];
    for ($i = 0, $x = $x0 + 12 * S; $x < $x1 - 12 * S; $x += 14 * S, $i++) imagefilledrectangle($im, (int)$x, (int)$ty, (int)min($x + 13 * S, $x1 - 12 * S), (int)($ty + 10 * S), hex($im, $cols[$i % 4]));
    // Etiqueta
    $lx0 = $x0 + $w * .12; $lx1 = $x1 - $w * .12; $ly0 = $top + $h * .25; $ly1 = $by - $h * .12;
    imagefilledrectangle($im, (int)$lx0, (int)$ly0, (int)$lx1, (int)$ly1, hex($im, '#F5ECDF'));
    imagerectangle($im, (int)($lx0 + 6 * S), (int)($ly0 + 6 * S), (int)($lx1 - 6 * S), (int)($ly1 - 6 * S), hex($im, '#C47A45'));
    $lh = $ly1 - $ly0; $dark = hex($im, '#201812');
    $fs = $w / S / 300;
    text_c($im, $F['bold'], 15 * $fs, $ly0 + $lh * .16, 'CAFÉ HUASTECA', hex($im, '#C47A45'), $cx);
    bean($im, $cx, $ly0 + $lh * .32, 22 * S * $fs, 15 * S * $fs, -.4, hex($im, '#4A3326'), hex($im, '#F5ECDF'));
    text_c($im, $F['bold'], 22 * $fs, $ly0 + $lh * .56, $name1, $dark, $cx);
    text_c($im, $F['ital'], 21 * $fs, $ly0 + $lh * .72, $name2, $dark, $cx);
    text_c($im, $F['bold'], 11 * $fs, $ly0 + $lh * .9, $roast, hex($im, '#2D221B'), $cx);
    imagefilledellipse($im, (int)($x1 - $w * .2), (int)($top + $h * .2 + 26 * S), (int)(16 * S), (int)(16 * S), hex($im, shade($color, .6)));
}
function save($im, $w, $h, $file) {
    $o = imagecreatetruecolor($w, $h); imagecopyresampled($o, $im, 0, 0, 0, 0, $w, $h, $w * S, $h * S);
    imagewebp($o, $file, 82); imagedestroy($o); imagedestroy($im);
    printf("  %s (%d KB)\n", basename($file), filesize($file) / 1024);
}

foreach ($P as [$slug, $n1, $n2, $roast, $color, $notas]) {
    // 1) Empaque
    $im = canvas(600, 600);
    if ($slug === 'paquete-degustacion') {
        bag($im, 170 * S, 520 * S, 200 * S, 300 * S, '#D6C2A6', 'Claro', 'lavado', 'CLARO', $F);
        bag($im, 430 * S, 520 * S, 200 * S, 300 * S, '#3A2C22', 'Oscuro', 'montaña', 'OSCURO', $F);
        bag($im, 300 * S, 545 * S, 230 * S, 350 * S, '#C47A45', 'Mezcla', 'Huasteca', 'MEDIO', $F);
        text_c($im, $F['bold'], 24, 90 * S, 'PAQUETE DEGUSTACIÓN', hex($im, '#D8A954'), 300 * S);
        text_c($im, $F['ital'], 18, 128 * S, '3 bolsas de 250 g', hex($im, '#F5ECDF'), 300 * S);
    } else {
        bag($im, 300 * S, 540 * S, 300 * S, 450 * S, $color, $n1, $n2, $roast, $F);
    }
    save($im, 600, 600, "$out/$slug.webp");

    // 2) Detalle: granos + notas de sabor
    $im = canvas(600, 600);
    mt_srand(crc32($slug));
    $tones = $roast === 'TUESTE CLARO' ? ['#9a6a3a', '#b07a45', '#8a5a30'] : ($roast === 'TUESTE OSCURO' || $roast === 'MOLIDO GRUESO' ? ['#3B2015', '#2a160d', '#4a2a1a'] : ['#7A4A2A', '#6a3d22', '#8a5530']);
    for ($i = 0; $i < 70; $i++) {
        $a = mt_rand() / mt_getrandmax() * 2 * M_PI; $r = sqrt(mt_rand() / mt_getrandmax()) * 220 * S;
        bean($im, 300 * S + cos($a) * $r * 1.2, 380 * S + sin($a) * $r * .55, 22 * S, 15 * S, mt_rand(0, 314) / 100, hex($im, $tones[$i % 3]), hex($im, '#15100D'));
    }
    imagefilledrectangle($im, 0, 0, 600 * S, 170 * S, hex($im, '#15100D', 30));
    text_c($im, $F['bold'], 30, 80 * S, "$n1 $n2", hex($im, '#F5ECDF'), 300 * S);
    text_c($im, $F['ital'], 20, 128 * S, "Notas: $notas", hex($im, '#D8A954'), 300 * S);
    $cols = ['#C0607A', '#D8A954', '#5B9E8F', '#C47A45'];
    for ($i = 0, $x = 0; $x < 600 * S; $x += 24 * S, $i++) imagefilledrectangle($im, $x, 580 * S, $x + 23 * S, 600 * S, hex($im, $cols[$i % 4]));
    save($im, 600, 600, "$out/$slug-detalle.webp");
}
// 3) Portada del video (1200×800): granos tostándose + botón de reproducción
$W = 1200; $H = 800;
$im = canvas($W, $H);
mt_srand(2026);
$tones = ['#C9A26A', '#9a6a3a', '#7A4A2A', '#5a3a24', '#3B2015'];   // de claro a oscuro: el tueste avanza
for ($i = 0; $i < 230; $i++) {
    $x = mt_rand(0, $W) * S; $y = (440 + mt_rand(0, 360)) * S;
    bean($im, $x, $y, 26 * S, 18 * S, mt_rand(0, 314) / 100, hex($im, $tones[min(4, intdiv((int)($x / S), 240))]), hex($im, '#15100D'));
}
imagefilledrectangle($im, 0, 0, $W * S, 400 * S, hex($im, '#15100D', 40));
text_c($im, $F['bold'], 22, 120 * S, 'CAFÉ HUASTECA', hex($im, '#D68E55'), $W / 2 * S);
text_c($im, $F['bold'], 54, 215 * S, 'Tostado artesanal', hex($im, '#F5ECDF'), $W / 2 * S);
text_c($im, $F['ital'], 28, 275 * S, 'en lotes pequeños', hex($im, '#D8A954'), $W / 2 * S);
imagefilledellipse($im, (int)($W / 2 * S), 520 * S, 150 * S, 150 * S, hex($im, '#F5ECDF', 15));
imagefilledpolygon($im, [(int)(($W / 2 - 20) * S), 480 * S, (int)(($W / 2 - 20) * S), 560 * S, (int)(($W / 2 + 42) * S), 520 * S], hex($im, '#C47A45'));
$cols = ['#C0607A', '#D8A954', '#5B9E8F', '#C47A45'];
for ($i = 0, $x = 0; $x < $W * S; $x += 30 * S, $i++) imagefilledrectangle($im, $x, ($H - 22) * S, $x + 29 * S, $H * S, hex($im, $cols[$i % 4]));
save($im, $W, $H, "$out/video-poster-tostado.webp");

echo "Listo. Imágenes demostrativas en images/\n";
