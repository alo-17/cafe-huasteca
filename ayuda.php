<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$u = current_user();
$pre = fn($k, $max = 160) => e(clean($_GET[$k] ?? '', $max));
$tipo0 = ($_GET['tipo'] ?? '') === 'solicitud' ? 'solicitud' : 'incidente';
$cat0 = isset(TICKET_CATEGORIAS[$_GET['categoria'] ?? '']) ? $_GET['categoria'] : '';
page_start(['title' => 'Mesa de ayuda | Café Huasteca', 'description' => 'Registra un incidente o solicitud y consulta el estado de tu ticket de soporte de Café Huasteca.',
    'path' => 'mesa-de-ayuda/', 'page' => 'ayuda']);
?>
<section class="page" aria-labelledby="h1">
  <?= breadcrumbs([['Inicio', ''], ['Servicios', 'servicios/'], ['Mesa de ayuda', 'mesa-de-ayuda/']]) ?>
  <p class="eyebrow">Soporte · ITIL</p>
  <h1 id="h1">Mesa de ayuda</h1>
  <p class="lead ed">¿Algo salió mal con tu pedido, pago o acceso? ¿Necesitas algo de nosotros? Registra un ticket y recibe un número de seguimiento.</p>
  <ol class="flow" aria-label="Cómo atendemos tu ticket"><li>Registro</li><li>Clasificación</li><li>Priorización</li><li>Asignación</li><li>Diagnóstico</li><li>Resolución</li><li>Cierre</li></ol>

  <div class="tabs" role="tablist">
    <button role="tab" id="tNew" aria-controls="newTicket" aria-selected="true">Nuevo ticket</button>
    <button role="tab" id="tFind" aria-controls="findTicket" aria-selected="false">Consultar mi ticket</button>
  </div>

  <form class="panel" id="newTicket" role="tabpanel" aria-labelledby="tNew" novalidate>
    <fieldset class="field"><legend class="small muted">¿Qué necesitas registrar?</legend>
      <div class="radios" style="grid-template-columns:1fr 1fr">
        <label><input type="radio" name="tipo" value="incidente" <?= $tipo0 === 'incidente' ? 'checked' : '' ?>><span>Incidente<small>Algo no funciona o salió mal.</small></span></label>
        <label><input type="radio" name="tipo" value="solicitud" <?= $tipo0 === 'solicitud' ? 'checked' : '' ?>><span>Solicitud<small>Información, cambios, mayoreo, asesoría.</small></span></label>
      </div>
    </fieldset>
    <div class="field--row">
      <div class="field"><label for="tkN">Nombre *</label><input id="tkN" name="nombre" required maxlength="120" value="<?= e($u['nombre'] ?? '') ?>"></div>
      <div class="field"><label for="tkE">Correo *</label><input id="tkE" name="correo" type="email" required maxlength="190" value="<?= e($u['correo'] ?? '') ?>"></div>
    </div>
    <div class="field--row">
      <div class="field"><label for="tkC">Categoría *</label><select id="tkC" name="categoria" required><option value="">Selecciona</option>
        <?php foreach (TICKET_CATEGORIAS as $k => $v): ?><option value="<?= $k ?>" <?= $cat0 === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="tkP">Prioridad *</label><select id="tkP" name="prioridad" required>
        <option value="baja">Baja · puede esperar</option><option value="media" selected>Media · afecta mi compra</option><option value="alta">Alta · no puedo comprar o recibir</option><option value="critica">Crítica · cobro incorrecto o datos expuestos</option></select></div>
      <div class="field"><label for="tkO">Folio de pedido (si aplica)</label><input id="tkO" name="pedido" maxlength="20" placeholder="CH-26-00001" value="<?= $pre('pedido', 20) ?>"></div>
    </div>
    <div class="field"><label for="tkA">Asunto *</label><input id="tkA" name="asunto" required minlength="5" maxlength="160" value="<?= $pre('asunto') ?>"></div>
    <div class="field"><label for="tkD">Describe el problema o la solicitud *</label><textarea id="tkD" name="descripcion" rows="5" required minlength="15" maxlength="4000" placeholder="¿Qué pasó? ¿Cuándo? ¿Qué esperabas que ocurriera?"></textarea></div>
    <p class="small muted">No escribas contraseñas ni datos de tarjetas en el ticket.</p>
    <button class="btn">Registrar ticket</button>
    <p class="form-msg" data-msg role="alert"></p>
  </form>

  <form class="panel" id="findTicket" role="tabpanel" aria-labelledby="tFind" hidden novalidate>
    <p class="small muted">Usa el folio y el código de acceso que te mostramos al registrar el ticket (también llegan por correo).</p>
    <div class="field--row">
      <div class="field"><label for="fF">Folio</label><input id="fF" name="folio" required placeholder="TK-26-00001" value="<?= $pre('folio', 20) ?>"></div>
      <div class="field"><label for="fE">Correo</label><input id="fE" name="correo" type="email" required></div>
      <div class="field"><label for="fC">Código de acceso</label><input id="fC" name="codigo" required maxlength="20" autocomplete="off"></div>
    </div>
    <button class="btn">Consultar</button>
    <?php if ($u): ?><p class="small">¿Tienes cuenta? Tus tickets también están en <a href="<?= url('cuenta/#tickets') ?>">Mi cuenta</a>.</p><?php endif; ?>
    <p class="form-msg" data-msg role="alert"></p>
  </form>

  <div id="ticketView" aria-live="polite"></div>
</section>
<?php page_end(['ayuda']);
