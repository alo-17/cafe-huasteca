<?php
// Barra de búsqueda y filtros del catálogo (la lógica está en assets/js/catalogo.js).
$q0 = clean($_GET['q'] ?? '', 80);
$t0 = $tuesteFijo ?? '';
?>
<form class="filters" id="filters" role="search" aria-label="Filtrar catálogo">
  <div class="filters__search">
    <label class="sr" for="fq">Buscar por nombre o sabor</label>
    <input id="fq" type="search" placeholder="Buscar por nombre o sabor (ej. chocolate)" value="<?= e($q0) ?>" data-suggest>
  </div>
  <?php if (!$t0): ?>
  <div class="chips" role="group" aria-label="Tipo de tueste">
    <button type="button" class="chip" data-roast="" aria-pressed="true">Todos</button>
    <button type="button" class="chip" data-roast="Claro" aria-pressed="false">Tueste claro</button>
    <button type="button" class="chip" data-roast="Medio" aria-pressed="false">Tueste medio</button>
    <button type="button" class="chip" data-roast="Oscuro" aria-pressed="false">Tueste oscuro</button>
  </div>
  <?php endif; ?>
  <details class="filters__more" open>
    <summary>Más filtros</summary>
    <div class="filters__row">
      <label>Precio
        <select id="fprice"><option value="">Todos</option><option value="0-150">Hasta $150</option><option value="150-300">$150 a $300</option><option value="300-99999">Más de $300</option></select>
      </label>
      <label>Presentación
        <select id="fsize"><option value="">Todas</option><option value="250">250 g</option><option value="500">500 g</option><option value="1000">1 kg</option><option value="750">Paquete 750 g</option></select>
      </label>
      <label>Disponibilidad
        <select id="fstock"><option value="">Todos</option><option value="1">En existencia</option></select>
      </label>
      <label>Ordenar por
        <select id="fsort"><option value="pop">Popularidad</option><option value="price-asc">Precio: menor a mayor</option><option value="price-desc">Precio: mayor a menor</option><option value="name">Nombre (A-Z)</option></select>
      </label>
    </div>
  </details>
  <p class="filters__count muted small" id="fcount" aria-live="polite"></p>
</form>
