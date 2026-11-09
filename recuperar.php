<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$token = preg_match('/^[a-f0-9]{64}$/', (string)($_GET['token'] ?? '')) ? $_GET['token'] : '';
page_start(['title' => 'Recuperar contraseña | Café Huasteca', 'description' => 'Restablece la contraseña de tu cuenta.', 'path' => 'recuperar/', 'robots' => 'noindex,nofollow', 'page' => 'recuperar']);
?>
<section class="page narrow" aria-labelledby="h1">
  <h1 id="h1"><?= $token ? 'Elige una nueva contraseña' : 'Recuperar contraseña' ?></h1>
  <?php if (!$token): ?>
  <p class="lead ed">Escribe el correo de tu cuenta. Si está registrado, te enviaremos un enlace válido por 1 hora.</p>
  <form class="panel" id="forgotForm" novalidate>
    <div class="field"><label for="fE">Correo</label><input id="fE" name="email" type="email" required autocomplete="email"></div>
    <button class="btn">Enviar enlace</button>
    <p class="form-msg" data-msg role="alert"></p>
  </form>
  <?php else: ?>
  <form class="panel" id="resetForm" data-token="<?= e($token) ?>" novalidate>
    <div class="field"><label for="nP">Nueva contraseña (mínimo 8 caracteres, con letras y números)</label><input id="nP" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label for="nP2">Confirma la contraseña</label><input id="nP2" name="password2" type="password" required autocomplete="new-password"></div>
    <button class="btn">Guardar contraseña</button>
    <p class="form-msg" data-msg role="alert"></p>
  </form>
  <?php endif; ?>
</section>
<?php page_end(['cuenta']);
