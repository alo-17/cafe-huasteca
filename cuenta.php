<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/orders.php';

$u = current_user();
$next = (string)($_GET['next'] ?? '');
if (!preg_match('~^[a-z0-9/_#?=&.-]*$~i', $next) || str_contains($next, '//')) $next = '';   // evita redirecciones abiertas
page_start(['title' => ($u ? 'Mi cuenta' : 'Iniciar sesión o crear cuenta') . ' | Café Huasteca', 'description' => 'Accede a tu cuenta de Café Huasteca.',
    'path' => 'cuenta/', 'robots' => 'noindex,follow', 'page' => 'cuenta']);

if (!$u): ?>
<section class="page narrow" aria-labelledby="h1" id="authBox" data-next="<?= e($next) ?>">
  <h1 id="h1">Tu cuenta</h1>
  <div class="tabs" role="tablist">
    <button role="tab" aria-selected="true" aria-controls="loginForm" id="tLogin">Iniciar sesión</button>
    <button role="tab" aria-selected="false" aria-controls="registerForm" id="tReg">Crear cuenta</button>
  </div>
  <form class="panel" id="loginForm" role="tabpanel" aria-labelledby="tLogin" novalidate>
    <div class="field"><label for="lE">Correo</label><input id="lE" name="email" type="email" required autocomplete="username"></div>
    <div class="field"><label for="lP">Contraseña</label><input id="lP" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn">Entrar</button>
    <p class="small"><a href="<?= url('recuperar/') ?>">¿Olvidaste tu contraseña?</a></p>
    <p class="form-msg" data-msg role="alert"></p>
  </form>
  <form class="panel" id="registerForm" role="tabpanel" aria-labelledby="tReg" hidden novalidate>
    <div class="field"><label for="rN">Nombre completo</label><input id="rN" name="name" required maxlength="120" autocomplete="name"></div>
    <div class="field"><label for="rE">Correo</label><input id="rE" name="email" type="email" required autocomplete="email"></div>
    <div class="field"><label for="rP">Contraseña (mínimo 8 caracteres, con letras y números)</label><input id="rP" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
    <label class="check"><input type="checkbox" name="acepto" required> Acepto el <a href="<?= url('legal/privacidad/') ?>" target="_blank">aviso de privacidad</a>.</label>
    <button class="btn" style="margin-top:1rem">Crear cuenta</button>
    <p class="form-msg" data-msg role="alert"></p>
  </form>
</section>
<?php else:
    $perfil = q('SELECT * FROM usuarios WHERE id = ?', [$u['id']])->fetch();
    $pedidos = q('SELECT folio FROM pedidos WHERE usuario_id = ? ORDER BY id DESC', [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
    $tickets = q('SELECT folio, asunto, estado, prioridad, actualizado FROM tickets WHERE usuario_id = ? ORDER BY id DESC', [$u['id']])->fetchAll();
?>
<section class="page" aria-labelledby="h1">
  <h1 id="h1">Hola, <?= e(explode(' ', $perfil['nombre'])[0]) ?></h1>
  <?php if (is_admin()): ?><p class="notice">Tienes permisos de administrador. <a href="<?= url('admin/') ?>">Ir al panel de administración</a>.</p><?php endif; ?>
  <div class="tabs" role="tablist">
    <a href="#pedidos" role="tab" data-tab="pedidos">Mis pedidos (<?= count($pedidos) ?>)</a>
    <a href="#tickets" role="tab" data-tab="tickets">Mis tickets (<?= count($tickets) ?>)</a>
    <a href="#perfil" role="tab" data-tab="perfil">Perfil</a>
  </div>

  <div id="pedidos" data-panel role="tabpanel">
    <?php if (!$pedidos): ?><p class="empty">Aún no tienes pedidos. <a href="<?= url('tienda/') ?>">Ver cafés</a></p><?php endif; ?>
    <div class="orders">
      <?php foreach ($pedidos as $f): $o = order_load($f); ?>
        <details class="order">
          <summary><header><strong><?= e($o['folio']) ?></strong><span class="muted"><?= e(date('d/m/Y', strtotime($o['creado']))) ?></span>
            <span class="status status--<?= e($o['estado']) ?>"><?= e(ESTADOS_PEDIDO[$o['estado']]) ?></span><strong><?= money2($o['total']) ?></strong></header></summary>
          <?= order_view($o) ?>
        </details>
      <?php endforeach; ?>
    </div>
  </div>

  <div id="tickets" data-panel role="tabpanel" hidden>
    <p><a class="btn btn--sm" href="<?= url('mesa-de-ayuda/') ?>">Nuevo ticket</a></p>
    <?php if (!$tickets): ?><p class="empty">No tienes tickets registrados.</p><?php else: ?>
    <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Folio</th><th>Asunto</th><th>Estado</th><th>Prioridad</th><th>Actualizado</th></tr></thead><tbody>
      <?php foreach ($tickets as $t): ?><tr><td><a href="<?= url('mesa-de-ayuda/?folio=' . rawurlencode($t['folio'])) ?>"><?= e($t['folio']) ?></a></td><td><?= e($t['asunto']) ?></td>
        <td><span class="status status--<?= e($t['estado']) ?>"><?= e(TICKET_ESTADOS[$t['estado']]) ?></span></td><td class="prio--<?= e($t['prioridad']) ?>"><?= e(TICKET_PRIORIDADES[$t['prioridad']]) ?></td><td><?= e(date('d/m/Y H:i', strtotime($t['actualizado']))) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>

  <div id="perfil" data-panel role="tabpanel" hidden>
    <form class="panel" id="profileForm" novalidate>
      <h2>Datos personales y de envío</h2>
      <div class="field--row">
        <div class="field"><label for="pN">Nombre</label><input id="pN" name="nombre" required maxlength="120" value="<?= e($perfil['nombre']) ?>"></div>
        <div class="field"><label for="pE">Correo</label><input id="pE" value="<?= e($perfil['correo']) ?>" disabled></div>
        <div class="field"><label for="pT">Teléfono</label><input id="pT" name="telefono" type="tel" maxlength="20" value="<?= e($perfil['telefono']) ?>"></div>
      </div>
      <div class="field"><label for="pD">Dirección</label><input id="pD" name="direccion" maxlength="255" value="<?= e($perfil['direccion']) ?>"></div>
      <div class="field--row">
        <div class="field"><label for="pC">Código postal</label><input id="pC" name="cp" maxlength="5" pattern="[0-9]{5}" value="<?= e($perfil['cp']) ?>"></div>
        <div class="field"><label for="pCi">Ciudad</label><input id="pCi" name="ciudad" maxlength="80" value="<?= e($perfil['ciudad']) ?>"></div>
        <div class="field"><label for="pS">Estado</label><input id="pS" name="estado" maxlength="60" value="<?= e($perfil['estado']) ?>"></div>
      </div>
      <h3>Cambiar contraseña (opcional)</h3>
      <div class="field--row">
        <div class="field"><label for="pA">Contraseña actual</label><input id="pA" name="actual" type="password" autocomplete="current-password"></div>
        <div class="field"><label for="pNw">Nueva contraseña</label><input id="pNw" name="nueva" type="password" minlength="8" autocomplete="new-password"></div>
      </div>
      <button class="btn">Guardar cambios</button>
      <p class="form-msg" data-msg role="alert"></p>
    </form>
    <p><button class="linkbtn" data-logout>Cerrar sesión</button></p>
  </div>
</section>
<?php endif;
page_end(['cuenta']);
