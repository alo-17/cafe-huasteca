<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/data.php';

$productos = products();
$entradas = posts(4);
$metodos = require __DIR__ . '/includes/metodos.php';

$ld = jsonld(['@context' => 'https://schema.org', '@type' => 'Store', 'name' => BRAND, 'slogan' => SLOGAN, 'url' => abs_url(),
        'image' => abs_url('images/og-cafe-huasteca.webp'), 'description' => 'Café artesanal tostado en lotes pequeños en Huejutla, Hidalgo.',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Huejutla de Reyes', 'addressRegion' => 'Hidalgo', 'addressCountry' => 'MX'],
        'sameAs' => array_values(array_filter([cfg('FACEBOOK_URL'), cfg('INSTAGRAM_URL'), cfg('TIKTOK_URL')]))])
    . jsonld(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => BRAND, 'url' => abs_url(),
        'potentialAction' => ['@type' => 'SearchAction', 'target' => abs_url('tienda/') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']])
    . jsonld(['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => array_map(fn($p, $i) => [
        '@type' => 'ListItem', 'position' => $i + 1, 'url' => abs_url('cafes/' . $p['slug'] . '/'), 'name' => $p['nombre']], $productos, array_keys($productos))])
    . jsonld(['@context' => 'https://schema.org', '@type' => 'VideoObject', 'name' => 'Tostado de café artesanal en Huejutla',
        'description' => 'Video corto del tostado artesanal del café de la Huasteca hidalguense.', 'thumbnailUrl' => [abs_url('images/hero-cafe-huasteca.webp')],
        'uploadDate' => '2026-10-15', 'duration' => 'PT6S', 'contentUrl' => abs_url('videos/tostado-cafe-huasteca.mp4')]);

page_start([
    'title' => 'Café Huasteca | Café Artesanal Tostado de Huejutla, Hidalgo',
    'description' => 'Descubre Café Huasteca, café artesanal tostado en lotes pequeños. Compra café de la Huasteca hidalguense y disfruta su auténtico sabor.',
    'path' => '', 'nav' => 'inicio', 'page' => 'inicio', 'head' => $ld,
]);
?>
<!-- ============ HERO EDITORIAL ASIMÉTRICO ============ -->
<section class="hero" aria-labelledby="h1">
  <div class="hero__copy">
    <p class="eyebrow">Café artesanal · Sabor huasteco</p>
    <h1 id="h1">Café artesanal del corazón de Huejutla</h1>
    <p class="hero__lead ed">Tostado en lotes pequeños con granos de la Huasteca hidalguense. Prepáralo en jarrito de barro o como más te guste.</p>
    <div class="hero__cta">
      <a class="btn" href="#productos">Ver nuestros cafés</a>
      <a class="btn btn--ghost" href="#nosotros">Nuestra historia</a>
    </div>
    <ul class="hero__facts">
      <li><strong>Lotes pequeños</strong><span>tostado por pedido</span></li>
      <li><strong>3 tuestes</strong><span>claro, medio y oscuro</span></li>
      <li><strong>Envíos</strong><span>a todo México</span></li>
    </ul>
  </div>
  <figure class="hero__art">
    <div class="hero__arch" aria-hidden="true"></div>
    <svg class="hero__svg" viewBox="0 0 520 560" role="img" aria-labelledby="heroT">
      <title id="heroT">Jarrito de barro con café humeante sobre un textil huasteco bordado</title>
      <defs>
        <linearGradient id="barro" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#D68E55"/><stop offset=".55" stop-color="#C47A45"/><stop offset="1" stop-color="#7A4A2C"/></linearGradient>
        <linearGradient id="borde" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8E5732"/><stop offset="1" stop-color="#5E2F17"/></linearGradient>
        <radialGradient id="cafe" cx=".5" cy=".4" r=".6"><stop offset="0" stop-color="#4A3326"/><stop offset="1" stop-color="#15100D"/></radialGradient>
        <pattern id="punto" width="28" height="28" patternUnits="userSpaceOnUse"><path d="M14 4l4 10-4 10-4-10z" fill="#D8A954"/><circle cx="0" cy="14" r="3" fill="#C0607A"/><circle cx="28" cy="14" r="3" fill="#C0607A"/></pattern>
      </defs>
      <!-- textil -->
      <g transform="rotate(-6 260 470)">
        <rect x="-10" y="430" width="540" height="96" rx="6" fill="#F5ECDF"/>
        <rect x="-10" y="440" width="540" height="10" fill="#5B9E8F"/><rect x="-10" y="506" width="540" height="10" fill="#5B9E8F"/>
        <rect x="-10" y="456" width="540" height="44" fill="url(#punto)"/>
      </g>
      <!-- vapor -->
      <g class="steam" fill="none" stroke="#F5ECDF" stroke-linecap="round" stroke-width="5" opacity=".55">
        <path d="M220 170c-20-30 20-45 0-80"/><path d="M262 160c-22-32 22-50 0-92" class="steam--2"/><path d="M304 170c-20-30 20-45 0-80" class="steam--3"/>
      </g>
      <!-- jarrito -->
      <ellipse cx="262" cy="452" rx="150" ry="18" fill="#000" opacity=".35"/>
      <path d="M400 290c58 0 70 80 8 104" fill="none" stroke="url(#borde)" stroke-width="22" stroke-linecap="round"/>
      <path d="M120 240h284c6 40 12 80 4 120-12 64-62 96-146 96s-134-32-146-96c-8-40-2-80 4-120z" fill="url(#barro)"/>
      <ellipse cx="262" cy="240" rx="150" ry="30" fill="url(#borde)"/>
      <ellipse cx="262" cy="242" rx="132" ry="22" fill="url(#cafe)"/>
      <ellipse cx="236" cy="236" rx="40" ry="6" fill="#D6C2A6" opacity=".25"/>
      <!-- decoración del barro -->
      <g fill="none" stroke="#F5ECDF" stroke-width="4" stroke-linecap="round" opacity=".85">
        <path d="M140 300c20 14 40 14 60 0s40-14 60 0 40 14 60 0 40-14 60 0"/>
      </g>
      <g fill="#F5ECDF" opacity=".85"><circle cx="170" cy="340" r="5"/><circle cx="215" cy="350" r="5"/><circle cx="262" cy="354" r="5"/><circle cx="309" cy="350" r="5"/><circle cx="354" cy="340" r="5"/></g>
      <!-- granos -->
      <g fill="#4A3326" stroke="#201812" stroke-width="2">
        <g transform="translate(70 410) rotate(-30)"><ellipse rx="16" ry="11"/><path d="M-14 0c8-4 20 4 28 0" fill="none" stroke="#15100D"/></g>
        <g transform="translate(430 420) rotate(25)"><ellipse rx="16" ry="11"/><path d="M-14 0c8-4 20 4 28 0" fill="none" stroke="#15100D"/></g>
        <g transform="translate(455 392) rotate(-10)"><ellipse rx="13" ry="9"/><path d="M-11 0c6-3 16 3 22 0" fill="none" stroke="#15100D"/></g>
      </g>
    </svg>
    <div class="seal" aria-hidden="true">
      <svg viewBox="0 0 120 120"><defs><path id="circ" d="M60 60m-44 0a44 44 0 1 1 88 0a44 44 0 1 1-88 0"/></defs>
        <circle cx="60" cy="60" r="58" fill="#D8A954"/><text font-size="11.5" font-weight="700" letter-spacing="2.4" fill="#15100D"><textPath href="#circ">TOSTADO EN LOTES PEQUEÑOS ·</textPath></text>
        <path d="M48 64c0-12 12-18 24-13-3 13-14 20-24 13z" fill="#2D221B"/></svg>
    </div>
    <figcaption class="sr">Ilustración de un jarrito de barro con café de olla</figcaption>
  </figure>
</section>
<div class="textile" aria-hidden="true"></div>

<!-- ============ CATÁLOGO (protagonista) ============ -->
<section class="catalog" id="productos" aria-labelledby="catT">
  <header class="catalog__head">
    <div>
      <h2 id="catT">Comprar café artesanal tostado en la Huasteca</h2>
      <p class="lead ed">Busca por nombre o sabor y filtra por tueste.</p>
    </div>
    <a class="arrowlink" href="<?= url('tienda/') ?>">Ver la tienda completa →</a>
  </header>
  <?php include __DIR__ . '/includes/catalog-filters.php'; ?>
  <p class="empty" id="pempty" hidden>No encontramos cafés con esos filtros. Prueba con otra palabra o <button class="linkbtn" data-reset-filters>quita los filtros</button>.</p>
  <div class="pgrid" id="pgrid">
    <?php foreach ($productos as $i => $p) echo product_card($p, $i > 3); ?>
  </div>
</section>

<!-- ============ EXPERIENCIA CAFETERA (horizontal) ============ -->
<section class="journey" aria-labelledby="jT">
  <div class="journey__intro">
    <p class="eyebrow">Experiencia cafetera</p>
    <h2 id="jT">Más que café, una tradición que se comparte</h2>
  </div>
  <ol class="journey__track">
    <li>
      <img src="<?= asset('images/ilustraciones/etapa-seleccion.svg') ?>" alt="Ilustración de manos seleccionando granos de café maduros" title="Selección del grano" width="360" height="240" loading="lazy">
      <span class="journey__n">01</span><h3>Selección del grano</h3>
      <p class="ed">Elegimos granos de la Huasteca hidalguense y separamos los que no cumplen para que cada lote sea parejo.</p>
    </li>
    <li>
      <img src="<?= asset('images/ilustraciones/etapa-tostado.svg') ?>" alt="Ilustración de un tambor de tostado artesanal con granos de café" title="Tostado artesanal" width="360" height="240" loading="lazy">
      <span class="journey__n">02</span><h3>Tostado artesanal</h3>
      <p class="ed">Tostamos en lotes pequeños, vigilando cada etapa para lograr el perfil claro, medio u oscuro de cada café.</p>
    </li>
    <li>
      <img src="<?= asset('images/ilustraciones/etapa-preparacion.svg') ?>" alt="Ilustración de una taza de café recién servida junto a una cafetera" title="Preparación de tu café" width="360" height="240" loading="lazy">
      <span class="journey__n">03</span><h3>Preparación de tu café</h3>
      <p class="ed">Te acompañamos con guías para que lo prepares en jarrito, prensa, filtro o espresso y lo disfrutes a tu manera.</p>
    </li>
  </ol>
</section>

<!-- ============ NUESTRA HISTORIA (panorámica) ============ -->
<section class="story" id="nosotros" aria-labelledby="sT">
  <img class="story__bg" src="<?= asset('images/ilustraciones/cafetal-panorama.svg') ?>" alt="Ilustración panorámica de un cafetal en las sierras de la Huasteca hidalguense al atardecer" title="Cafetal de la Huasteca" width="1600" height="700" loading="lazy">
  <div class="story__in">
    <div class="story__card">
      <p class="eyebrow">Nuestra historia</p>
      <h2 id="sT">Desde la Huasteca hasta tu taza</h2>
      <p class="ed">En Café Huasteca buscamos compartir el sabor del café artesanal y la identidad de nuestra región. Cada taza representa una experiencia para disfrutar y compartir.</p>
      <a class="btn" href="<?= url('blog/la-cultura-del-cafe-en-la-huasteca/') ?>">Conoce más</a>
    </div>
    <figure class="story__video">
      <video controls preload="none" poster="<?= asset('images/video-poster-tostado.webp') ?>" width="1200" height="800" title="Tostado de café artesanal en Huejutla" aria-label="Video del tostado de café artesanal en Huejutla">
        <source src="<?= asset('videos/tostado-cafe-huasteca.mp4') ?>" type="video/mp4">Tu navegador no puede reproducir este video.
      </video>
      <figcaption>Tostado artesanal en lotes pequeños · video demostrativo (6 s)</figcaption>
    </figure>
  </div>
</section>

<!-- ============ GUÍA DE PREPARACIÓN (interactiva) ============ -->
<section class="guide" id="guia" aria-labelledby="gT">
  <div class="guide__head">
    <p class="eyebrow">Guía de preparación</p>
    <h2 id="gT">Elige tu método y prepara una gran taza</h2>
  </div>
  <div class="guide__tabs" role="tablist" aria-label="Métodos de preparación">
    <?php $i = 0; foreach ($metodos as $k => $m): ?>
      <button role="tab" id="tab-<?= $k ?>" aria-controls="panel-<?= $k ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i++ === 0 ? '0' : '-1' ?>"><?= e($m['nombre']) ?></button>
    <?php endforeach; ?>
  </div>
  <?php $i = 0; foreach ($metodos as $k => $m): ?>
  <div class="guide__panel" role="tabpanel" id="panel-<?= $k ?>" aria-labelledby="tab-<?= $k ?>" <?= $i++ ? 'hidden' : '' ?> data-ratio="<?= $m['ratio'] ?>" data-cup="<?= $m['taza'] ?>">
    <img src="<?= asset('images/ilustraciones/' . $m['img']) ?>" alt="<?= e($m['alt']) ?>" title="<?= e($m['nombre']) ?>" width="420" height="420" loading="lazy">
    <div>
      <h3><?= e($m['nombre']) ?></h3>
      <p class="ed"><?= e($m['desc']) ?></p>
      <dl class="specs">
        <div><dt>Tiempo</dt><dd><?= e($m['tiempo']) ?></dd></div>
        <div><dt>Molienda</dt><dd><?= e($m['molienda']) ?></dd></div>
        <div><dt>Agua</dt><dd><?= e($m['temp']) ?></dd></div>
        <div><dt>Proporción</dt><dd>1 : <?= e($m['ratio']) ?></dd></div>
      </dl>
      <h4>Recomendaciones</h4>
      <ul class="ticks"><?php foreach ($m['tips'] as $t): ?><li><?= e($t) ?></li><?php endforeach; ?></ul>
      <div class="calc">
        <label for="cups-<?= $k ?>">¿Cuántas tazas?</label>
        <input id="cups-<?= $k ?>" type="number" min="1" max="12" value="2" data-cups>
        <output data-calc-out></output>
      </div>
      <?php $nombres = array_column($productos, 'nombre', 'slug'); $rec = array_values(array_filter($m['cafes'], fn($s) => isset($nombres[$s]))); ?>
      <?php if ($rec): ?><p class="small muted">Te recomendamos: <?php foreach ($rec as $j => $slug): ?><a href="<?= url("cafes/$slug/") ?>"><?= e($nombres[$slug]) ?></a><?= $j < count($rec) - 1 ? ', ' : '' ?><?php endforeach; ?></p><?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</section>

<!-- ============ BLOG (editorial) ============ -->
<?php if ($entradas): $f = array_shift($entradas); ?>
<section class="journal" aria-labelledby="bT">
  <header class="journal__head"><h2 id="bT">Del blog cafetero</h2><a class="arrowlink" href="<?= url('blog/') ?>">Todos los artículos →</a></header>
  <div class="journal__grid">
    <article class="journal__feat">
      <a href="<?= url('blog/' . $f['slug'] . '/') ?>"><img src="<?= asset($f['imagen']) ?>" alt="<?= e($f['imagen_alt']) ?>" title="<?= e($f['titulo']) ?>" width="800" height="520" loading="lazy"></a>
      <p class="meta"><span><?= e($f['categoria']) ?></span> · <time datetime="<?= e($f['fecha']) ?>"><?= fecha_es($f['fecha']) ?></time></p>
      <h3><a href="<?= url('blog/' . $f['slug'] . '/') ?>"><?= e($f['titulo']) ?></a></h3>
      <p class="ed"><?= e($f['extracto']) ?></p>
    </article>
    <ul class="journal__list">
      <?php foreach ($entradas as $b): ?>
      <li><p class="meta"><span><?= e($b['categoria']) ?></span> · <time datetime="<?= e($b['fecha']) ?>"><?= fecha_es($b['fecha']) ?></time></p>
        <h3><a href="<?= url('blog/' . $b['slug'] . '/') ?>"><?= e($b['titulo']) ?></a></h3><p class="ed small"><?= e($b['extracto']) ?></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<!-- ============ TESTIMONIOS (demostrativos) ============ -->
<section class="voices" aria-labelledby="vT">
  <div class="voices__head">
    <h2 id="vT">Lo que dicen de nuestro café</h2>
    <p class="demo-note">Opiniones de ejemplo con fines demostrativos. Las reseñas reales de clientes aparecen en cada producto.</p>
  </div>
  <div class="voices__track" tabindex="0" aria-label="Testimonios, desplázate horizontalmente">
    <?php foreach ([
        ['Cliente de ejemplo A', 'Ciudad de México', 5, 'La Mezcla Huasteca tiene un sabor a chocolate muy rico. Llegó bien empacada y con aroma fresco.'],
        ['Cliente de ejemplo B', 'Pachuca', 5, 'Preparé el café de olla en jarrito como sugiere la guía y me recordó al de mi abuela.'],
        ['Cliente de ejemplo C', 'Huejutla', 4, 'El claro lavado en cafetera de filtro queda muy aromático. Me gustaría una presentación de 1 kg en grano.'],
        ['Cliente de ejemplo D', 'Puebla', 5, 'Regalé el paquete degustación y fue un éxito. Buena atención por WhatsApp.'],
    ] as [$n, $c, $r, $t]): ?>
      <figure class="voice">
        <?= stars($r) ?>
        <blockquote class="ed">“<?= e($t) ?>”</blockquote>
        <figcaption><strong><?= e($n) ?></strong> · <?= e($c) ?> <span class="tag-demo">Demostrativo</span></figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ NEWSLETTER ============ -->
<section class="letter" aria-labelledby="nT">
  <div class="letter__in">
    <div>
      <h2 id="nT">Una buena taza comienza con una buena historia</h2>
      <p class="ed">Recibe novedades, promociones y recomendaciones para disfrutar mejor tu café.</p>
    </div>
    <form class="letter__form" data-newsletter novalidate>
      <label class="sr" for="nlMail">Correo electrónico</label>
      <input id="nlMail" name="correo" type="email" placeholder="tu@correo.com" required autocomplete="email">
      <button class="btn" type="submit">Suscribirme</button>
      <label class="check"><input type="checkbox" name="acepto" required> Acepto recibir correos y el <a href="<?= url('legal/privacidad/') ?>">aviso de privacidad</a>.</label>
      <p class="form-msg" data-msg role="alert"></p>
    </form>
  </div>
</section>

<!-- ============ CONTACTO ============ -->
<section class="contact" id="contacto" aria-labelledby="cT">
  <div class="contact__main">
    <h2 id="cT">Hablemos de café</h2>
    <p class="ed">Enviamos a todo México y entregamos en Huejutla. Escríbenos para pedidos, mayoreo o dudas sobre tu compra.</p>
    <ul class="channels">
      <?php if (wa_link('Hola')): ?><li><a class="btn" href="<?= e(wa_link('Hola, quiero información sobre el café.')) ?>" target="_blank" rel="noopener" data-track="contact_whatsapp">WhatsApp Business</a></li><?php endif; ?>
      <li><a class="btn btn--ghost" href="<?= url('mesa-de-ayuda/') ?>">Mesa de ayuda</a></li>
      <li><a class="btn btn--ghost" href="<?= url('servicios/') ?>">Servicios</a></li>
    </ul>
    <div class="videocall">
      <h3>Asesoría por videollamada</h3>
      <p class="small">¿Tienes una cafetería o quieres ser distribuidor? Agenda una videollamada para conocer nuestros cafés.</p>
      <?php if (cfg('VIDEOCALL_URL')): ?><a class="btn btn--sm" href="<?= e(cfg('VIDEOCALL_URL')) ?>" target="_blank" rel="noopener">Agendar videollamada</a>
      <?php else: ?><p class="small muted">Agenda en línea disponible próximamente. Mientras tanto, solicítala en la <a href="<?= url('mesa-de-ayuda/?tipo=solicitud&categoria=general') ?>">mesa de ayuda</a>.</p><?php endif; ?>
    </div>
  </div>
  <form class="opinion" data-opinion novalidate aria-labelledby="oT">
    <h3 id="oT">Tu opinión sobre la tienda</h3>
    <p class="small muted">Leemos todos los comentarios para planear las siguientes mejoras.</p>
    <fieldset class="rate"><legend class="sr">Calificación</legend>
      <?php for ($s = 5; $s >= 1; $s--): ?><input type="radio" name="r" id="r<?= $s ?>" value="<?= $s ?>" <?= $s === 5 ? 'checked' : '' ?>><label for="r<?= $s ?>" title="<?= $s ?> de 5">★</label><?php endfor; ?>
    </fieldset>
    <label for="opT">Comentario</label>
    <textarea id="opT" name="t" rows="3" maxlength="1000" placeholder="¿Qué te gustó? ¿Qué falta?" required></textarea>
    <button class="btn btn--sm" type="submit">Enviar comentario</button>
    <p class="form-msg" data-msg role="alert"></p>
  </form>
</section>
<?php page_end(['catalogo']);
