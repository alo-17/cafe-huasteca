<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
$m = api_boot();
$accion = $_GET['accion'] ?? '';
$in = input();

if ($accion === 'yo') json_out(['user' => current_user()]);
if ($m !== 'POST') json_err('Método no permitido', 405);

$strong = fn(string $p) => strlen($p) >= 8 && preg_match('/[a-z]/i', $p) && preg_match('/\d/', $p);

switch ($accion) {
    case 'salir':
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        json_out(['ok' => true]);

    case 'entrar':
        $correo = mb_strtolower(clean($in['email'] ?? '', 190)); $pass = (string)($in['password'] ?? '');
        // Límite de intentos: 5 fallidos en 15 minutos por IP o por correo
        $fallos = (int)q('SELECT COUNT(*) FROM intentos_login WHERE (ip = ? OR correo = ?) AND creado > NOW() - INTERVAL 15 MINUTE', [client_ip(), $correo])->fetchColumn();
        if ($fallos >= 5) json_err('Demasiados intentos. Espera 15 minutos o recupera tu contraseña.', 429);
        $u = q('SELECT * FROM usuarios WHERE correo = ?', [$correo])->fetch();
        if (!$u || !password_verify($pass, $u['contrasena'])) {
            q('INSERT INTO intentos_login (ip, correo) VALUES (?, ?)', [client_ip(), $correo]);
            json_err('Correo o contraseña incorrectos', 401);
        }
        if (password_needs_rehash($u['contrasena'], PASSWORD_DEFAULT)) q('UPDATE usuarios SET contrasena = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        q('DELETE FROM intentos_login WHERE correo = ?', [$correo]);
        login_user($u);
        json_out(['user' => current_user()]);

    case 'registro':
        $nombre = clean($in['name'] ?? '', 120); $correo = mb_strtolower(clean($in['email'] ?? '', 190)); $pass = (string)($in['password'] ?? '');
        if (mb_strlen($nombre) < 2) json_err('Escribe tu nombre');
        if (!valid_email($correo)) json_err('Escribe un correo válido');
        if (!$strong($pass)) json_err('La contraseña debe tener al menos 8 caracteres, con letras y números');
        if (q('SELECT 1 FROM usuarios WHERE correo = ?', [$correo])->fetchColumn()) json_err('Ese correo ya está registrado. ¿Olvidaste tu contraseña?', 409);
        q('INSERT INTO usuarios (nombre, correo, contrasena) VALUES (?, ?, ?)', [$nombre, $correo, password_hash($pass, PASSWORD_DEFAULT)]);
        $id = (int)db()->lastInsertId();
        // Vincula SOLO lo que esta misma sesión creó como invitado. No se vincula por correo:
        // el correo no está verificado y alguien podría registrarse con el de otra persona para ver sus pedidos.
        $mios = array_values(array_unique($_SESSION['pedidos'] ?? []));
        if ($mios) q('UPDATE pedidos SET usuario_id = ? WHERE usuario_id IS NULL AND correo = ? AND folio IN (' . implode(',', array_fill(0, count($mios), '?')) . ')', [$id, $correo, ...$mios]);
        $tks = array_keys($_SESSION['tickets'] ?? []);
        if ($tks) q('UPDATE tickets SET usuario_id = ? WHERE usuario_id IS NULL AND correo = ? AND folio IN (' . implode(',', array_fill(0, count($tks), '?')) . ')', [$id, $correo, ...$tks]);
        login_user(q('SELECT * FROM usuarios WHERE id = ?', [$id])->fetch());
        json_out(['user' => current_user()], 201);

    case 'perfil':
        $u = require_login_api();
        $nombre = clean($in['nombre'] ?? '', 120);
        if (mb_strlen($nombre) < 2) json_err('Escribe tu nombre');
        $cp = clean($in['cp'] ?? '', 5);
        if ($cp !== '' && !preg_match('/^\d{5}$/', $cp)) json_err('El código postal debe tener 5 dígitos');
        q('UPDATE usuarios SET nombre=?, telefono=?, direccion=?, cp=?, ciudad=?, estado=? WHERE id=?', [$nombre, clean($in['telefono'] ?? '', 20),
            clean($in['direccion'] ?? ''), $cp, clean($in['ciudad'] ?? '', 80), clean($in['estado'] ?? '', 60), $u['id']]);
        $_SESSION['user']['nombre'] = $nombre;
        if (!empty($in['nueva'])) {
            $hash = q('SELECT contrasena FROM usuarios WHERE id = ?', [$u['id']])->fetchColumn();
            if (!password_verify((string)($in['actual'] ?? ''), $hash)) json_err('La contraseña actual no es correcta');
            if (!$strong((string)$in['nueva'])) json_err('La nueva contraseña debe tener al menos 8 caracteres, con letras y números');
            q('UPDATE usuarios SET contrasena = ? WHERE id = ?', [password_hash((string)$in['nueva'], PASSWORD_DEFAULT), $u['id']]);
        }
        json_out(['mensaje' => 'Datos guardados']);

    case 'recuperar':
        $correo = mb_strtolower(clean($in['email'] ?? '', 190));
        $resp = ['mensaje' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.'];
        if (!valid_email($correo)) json_err('Escribe un correo válido');
        $u = q('SELECT id, nombre FROM usuarios WHERE correo = ?', [$correo])->fetch();
        if ($u) {
            $token = bin2hex(random_bytes(32));
            q('INSERT INTO password_resets (usuario_id, token_hash, expira) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)', [$u['id'], hash('sha256', $token)]);
            $link = abs_url('recuperar/?token=' . $token);
            $sent = send_mail($correo, 'Restablece tu contraseña · Café Huasteca', "Hola {$u['nombre']}:\n\nPara elegir una nueva contraseña abre este enlace (válido por 1 hora):\n$link\n\nSi no lo solicitaste, ignora este correo.");
            if (!$sent && is_dev()) $resp['dev_link'] = url('recuperar/?token=' . $token);   // solo en desarrollo, sin servidor de correo
        }
        json_out($resp);   // misma respuesta exista o no la cuenta (no revela correos)

    case 'restablecer':
        $token = (string)($in['token'] ?? ''); $pass = (string)($in['password'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) json_err('Enlace no válido');
        if (!$strong($pass)) json_err('La contraseña debe tener al menos 8 caracteres, con letras y números');
        $r = q('SELECT * FROM password_resets WHERE token_hash = ? AND usado = 0 AND expira > NOW()', [hash('sha256', $token)])->fetch();
        if (!$r) json_err('El enlace venció o ya se usó. Solicita uno nuevo.', 410);
        q('UPDATE usuarios SET contrasena = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $r['usuario_id']]);
        q('UPDATE password_resets SET usado = 1 WHERE usuario_id = ?', [$r['usuario_id']]);
        json_out(['mensaje' => 'Contraseña actualizada. Ya puedes iniciar sesión.']);
}
json_err('Acción no válida', 400);
