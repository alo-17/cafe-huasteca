<?php
/**
 * Plantilla común: <head> con SEO, barra de navegación, carrito lateral y pie de página.
 * Uso: page_start(['title'=>..., 'description'=>..., 'path'=>'cafes/x/', ...]); ... page_end(['producto']);
 */

const BRAND = 'Café Huasteca';
const SLOGAN = 'El auténtico sabor de nuestra tierra';

function social_links(): array {
    $wa = preg_replace('/\D/', '', (string)cfg('WHATSAPP'));
    return array_filter([
        'Facebook'  => cfg('FACEBOOK_URL'),
        'Instagram' => cfg('INSTAGRAM_URL'),
        'TikTok'    => cfg('TIKTOK_URL'),
        'WhatsApp'  => $wa ? "https://wa.me/$wa" : '',
    ]);
}
function wa_link(string $text): string {
    $wa = preg_replace('/\D/', '', (string)cfg('WHATSAPP'));
    return $wa ? "https://wa.me/$wa?text=" . rawurlencode($text) : '';
}
function jsonld(array $o): string {
    return '<script type="application/ld+json">' . json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n";
}
function breadcrumbs(array $items): string {
    $ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => []];
    $html = '<nav class="crumbs" aria-label="Ruta de navegación"><ol>';
    foreach ($items as $i => [$name, $path]) {
        $ld['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => abs_url($path ?? '')];
        $html .= $path !== null && $i < count($items) - 1 ? '<li><a href="' . e(url($path)) . '">' . e($name) . '</a></li>' : '<li aria-current="page">' . e($name) . '</li>';
    }
    return $html . '</ol></nav>' . jsonld($ld);
}

function page_start(array $m): void {
    $title = $m['title'] ?? BRAND;
    $desc = $m['description'] ?? 'Café artesanal tostado en lotes pequeños en Huejutla, Hidalgo.';
    $path = $m['path'] ?? '';
    $img = abs_url($m['image'] ?? 'images/og-cafe-huasteca.webp');
    $robots = $m['robots'] ?? 'index,follow,max-image-preview:large';
    $u = current_user();
    $nav = $m['nav'] ?? '';
    ?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#15100D">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<link rel="canonical" href="<?= e(abs_url($path)) ?>">
<meta property="og:type" content="<?= e($m['og_type'] ?? 'website') ?>">
<meta property="og:locale" content="es_MX">
<meta property="og:site_name" content="<?= BRAND ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e(abs_url($path)) ?>">
<meta property="og:image" content="<?= e($img) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if (cfg('GSC_VERIFICATION')): ?><meta name="google-site-verification" content="<?= e(cfg('GSC_VERIFICATION')) ?>">
<?php endif; ?>
<link rel="icon" href="<?= asset('assets/img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('assets/css/main.css') ?>">
<?= $m['head'] ?? '' ?>
</head>
<body data-base="<?= e(base_path()) ?>" data-csrf="<?= e(csrf_token()) ?>" data-ga="<?= e(cfg('GA4_ID')) ?>" data-wa="<?= e(preg_replace('/\D/', '', (string)cfg('WHATSAPP'))) ?>" data-page="<?= e($m['page'] ?? '') ?>">
<a class="skip" href="#contenido">Saltar al contenido</a>
<header class="topbar">
  <div class="topbar__in">
    <a class="brand" href="<?= url() ?>" aria-label="Café Huasteca, inicio">
      <svg class="brand__mark" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="19" fill="#2D221B" stroke="#D68E55" stroke-width="2"/><path d="M13 21c0-7 7-11 14-8-2 8-8 12-14 8z" fill="#D8A954"/><path d="M14 22c4-2 8-5 11-8" stroke="#2D221B" stroke-width="2" fill="none"/><path d="M10 29h20" stroke="#5B9E8F" stroke-width="2"/><path d="M12 32h16" stroke="#C0607A" stroke-width="2"/></svg>
      <span>CAFÉ HUASTECA<small>Huejutla, Hidalgo</small></span>
    </a>
    <nav class="mainnav" id="mainnav" aria-label="Principal">
      <form class="search search--mobile" action="<?= url('tienda/') ?>" method="get" role="search">
        <label class="sr" for="mq">Buscar café</label>
        <input id="mq" name="q" type="search" placeholder="Buscar café, sabor o artículo" autocomplete="off" data-suggest>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </form>
      <a href="<?= url() ?>" <?= $nav === 'inicio' ? 'aria-current="page"' : '' ?>>Inicio</a>
      <a href="<?= url('tienda/') ?>" <?= $nav === 'productos' ? 'aria-current="page"' : '' ?>>Productos</a>
      <a href="<?= url('#nosotros') ?>">Nosotros</a>
      <a href="<?= url('#contacto') ?>">Contacto</a>
      <span class="mainnav__extra"><a href="<?= url('blog/') ?>">Blog</a><a href="<?= url('servicios/') ?>">Servicios</a><a href="<?= url('mesa-de-ayuda/') ?>">Mesa de ayuda</a></span>
    </nav>
    <div class="tools">
      <form class="search" action="<?= url('tienda/') ?>" method="get" role="search">
        <label class="sr" for="hq">Buscar café</label>
        <input id="hq" name="q" type="search" placeholder="Buscar café" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" data-suggest>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      </form>
      <div class="acct">
        <?php if ($u): ?>
          <button class="pill" id="acctBtn" aria-expanded="false" aria-controls="acctMenu"><?= e(explode(' ', $u['nombre'])[0]) ?></button>
          <div class="acct__menu" id="acctMenu" hidden>
            <a href="<?= url('cuenta/') ?>">Mi cuenta</a>
            <a href="<?= url('mis-compras/') ?>">Mis compras</a>
            <?php if (is_admin()): ?><a href="<?= url('admin/') ?>">Panel de administración</a><?php endif; ?>
            <button type="button" data-logout>Cerrar sesión</button>
          </div>
        <?php else: ?>
          <a class="pill" href="<?= url('cuenta/') ?>">Entrar</a>
        <?php endif; ?>
      </div>
      <button class="pill pill--cart" id="cartBtn" aria-controls="drawer" aria-label="Abrir carrito">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 7h14l-1.5 12h-11z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
        <span class="cart-count" id="cartCount">0</span>
      </button>
      <button class="burger" id="burger" aria-controls="mainnav" aria-expanded="false" aria-label="Abrir menú"><span></span></button>
    </div>
  </div>
</header>
<main id="contenido">
<?php
}

function page_end(array $scripts = []): void {
    $soc = social_links();
    ?>
</main>
<footer class="foot">
  <div class="textile textile--thin" aria-hidden="true"></div>
  <div class="foot__in">
    <section class="foot__brand" aria-labelledby="fb1">
      <h2 id="fb1" class="foot__logo">CAFÉ HUASTECA</h2>
      <p class="ed">“<?= SLOGAN ?>”</p>
      <p>Café artesanal tostado en lotes pequeños en Huejutla de Reyes, Hidalgo.</p>
    </section>
    <nav aria-labelledby="fb2">
      <h2 id="fb2">Tienda</h2>
      <ul>
        <li><a href="<?= url('tienda/') ?>">Todos los cafés</a></li>
        <li><a href="<?= url('tueste/claro/') ?>">Tueste claro</a></li>
        <li><a href="<?= url('tueste/medio/') ?>">Tueste medio</a></li>
        <li><a href="<?= url('tueste/oscuro/') ?>">Tueste oscuro</a></li>
        <li><a href="<?= url('cafes/paquete-degustacion/') ?>">Paquete degustación</a></li>
        <li><a href="<?= url('blog/') ?>">Blog cafetero</a></li>
      </ul>
    </nav>
    <nav aria-labelledby="fb3">
      <h2 id="fb3">Atención al cliente</h2>
      <ul>
        <li><a href="<?= url('servicios/') ?>">Catálogo de servicios</a></li>
        <li><a href="<?= url('mesa-de-ayuda/') ?>">Mesa de ayuda</a></li>
        <li><a href="<?= url('mis-compras/') ?>">Mis compras</a></li>
        <li><a href="<?= url('seguimiento/') ?>">Seguimiento de pedido</a></li>
        <li><a href="<?= url('legal/envios/') ?>">Política de envíos</a></li>
        <li><a href="<?= url('legal/devoluciones/') ?>">Política de devoluciones</a></li>
        <li><a href="<?= url('legal/pagos/') ?>">Métodos de pago</a></li>
      </ul>
    </nav>
    <section aria-labelledby="fb4">
      <h2 id="fb4">Contacto y redes</h2>
      <?php if ($soc): ?>
        <ul class="social"><?php foreach ($soc as $n => $l): ?><li><a href="<?= e($l) ?>" target="_blank" rel="noopener"><?= e($n) ?></a></li><?php endforeach; ?></ul>
      <?php else: ?>
        <p class="muted small">Redes sociales: se activan al configurar sus enlaces oficiales.</p>
      <?php endif; ?>
      <?php if (cfg('CONTACT_EMAIL')): ?><p><a href="mailto:<?= e(cfg('CONTACT_EMAIL')) ?>"><?= e(cfg('CONTACT_EMAIL')) ?></a></p><?php endif; ?>
      <p>Huejutla de Reyes, Hidalgo, México.</p>
    </section>
  </div>
  <div class="foot__legal">
    <p>© <?= date('Y') ?> Café Huasteca. Todos los derechos reservados. Proyecto académico · Gestiones Tecnológicas Empresariales · Instituto Tecnológico de Huejutla.</p>
    <p><a href="<?= url('legal/privacidad/') ?>">Aviso de privacidad</a> · <a href="<?= url('legal/terminos/') ?>">Términos y condiciones</a> · <a href="<?= url('legal/envios/') ?>">Envíos</a> · <a href="<?= url('legal/devoluciones/') ?>">Devoluciones</a> · <a href="<?= url('legal/pagos/') ?>">Métodos de pago</a></p>
  </div>
</footer>

<aside class="drawer" id="drawer" aria-label="Carrito" aria-hidden="true" inert>
  <div class="drawer__head"><h2>Tu carrito</h2><button class="x" data-close-drawer aria-label="Cerrar carrito">×</button></div>
  <div class="drawer__items" id="drawerItems"></div>
  <div class="drawer__foot">
    <div class="sumrow"><span>Subtotal</span><strong id="drawerTotal">$0</strong></div>
    <a class="btn btn--block" href="<?= url('carrito/') ?>">Ver carrito y pagar</a>
  </div>
</aside>
<div class="scrim" id="scrim" hidden></div>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<?php if (wa_link('Hola')): ?>
<a class="wa-float" href="<?= e(wa_link('Hola, quiero información sobre Café Huasteca.')) ?>" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"/><path d="M9 9.5c.5 2 2.5 4 4.5 4.5l1-1 2 1c-.3 1.2-1.3 1.8-2.5 1.6-3-.6-5.5-3.1-6-6-.2-1.2.4-2.2 1.6-2.5l1 2z"/></svg>
</a>
<?php endif; ?>
<script src="<?= asset('assets/js/core.js') ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= asset("assets/js/$s.js") ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Página de error 404 reutilizable */
function not_found(): void {
    http_response_code(404);
    page_start(['title' => 'Página no encontrada | ' . BRAND, 'robots' => 'noindex,follow', 'path' => '']);
    echo '<section class="page narrow center"><p class="eyebrow">Error 404</p><h1>Esta taza está vacía</h1><p class="lead ed">No encontramos la página que buscas. Puede que el enlace haya cambiado.</p><p><a class="btn" href="' . url('tienda/') . '">Ver cafés</a> <a class="btn btn--ghost" href="' . url() . '">Ir al inicio</a></p></section>';
    page_end();
    exit;
}
