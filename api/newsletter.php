<?php
/**
 * Suscripción al boletín. Se guarda en MySQL y, si hay BREVO_API_KEY, se sincroniza con Brevo
 * (plataforma de email marketing). Para Mailchimp u otra, cambia la función sync_provider().
 */
require __DIR__ . '/../includes/bootstrap.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$in = input();
$correo = mb_strtolower(clean($in['correo'] ?? '', 190));
if (!valid_email($correo)) json_err('Escribe un correo electrónico válido', 422);
if (empty($in['acepto'])) json_err('Necesitamos tu autorización para enviarte correos', 422);

$ya = q('SELECT estado FROM suscriptores WHERE correo = ?', [$correo])->fetchColumn();
if ($ya === 'activo') json_out(['mensaje' => 'Este correo ya está suscrito. ¡Gracias!']);
if ($ya) q("UPDATE suscriptores SET estado = 'activo' WHERE correo = ?", [$correo]);
else q('INSERT INTO suscriptores (correo, origen) VALUES (?, ?)', [$correo, 'sitio']);

function sync_provider(string $correo): bool {
    $key = (string)cfg('BREVO_API_KEY');
    if ($key === '' || !function_exists('curl_init')) return false;
    $ch = curl_init('https://api.brevo.com/v3/contacts');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6,
        CURLOPT_HTTPHEADER => ['api-key: ' . $key, 'Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['email' => $correo, 'updateEnabled' => true, 'listIds' => array_filter([(int)cfg('BREVO_LIST_ID')])])]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 300) error_log("[Brevo] Respuesta HTTP $code al sincronizar suscriptor");
    return $code > 0 && $code < 300;
}
if (sync_provider($correo)) q('UPDATE suscriptores SET sincronizado = 1 WHERE correo = ?', [$correo]);
json_out(['mensaje' => '¡Listo! Te suscribiste al boletín de Café Huasteca.'], 201);
