<?php
/**
 * Configuración de Café Huasteca.
 *
 * Orden de prioridad: variables de entorno  >  config/config.local.php  >  valores por defecto.
 * NUNCA guardes contraseñas ni llaves en este archivo: usa config.local.php (ignorado por Git)
 * o variables de entorno en el servidor / GitHub Actions.
 */
$defaults = [
    // development | testing | production
    'APP_ENV'         => 'development',
    // URL pública sin barra final (se usa en canonical, Open Graph y sitemap)
    'SITE_URL'        => 'http://localhost/cafe-huasteca',
    // Ruta base del sitio. Vacío = se detecta sola (p. ej. /cafe-huasteca/ en XAMPP, / en producción)
    'BASE_PATH'       => '',

    'DB_HOST'         => '127.0.0.1',
    'DB_PORT'         => '3306',
    'DB_NAME'         => 'cafe_huasteca',
    'DB_USER'         => 'root',
    'DB_PASS'         => '',

    // Marketing y analítica (vacío = desactivado)
    'GA4_ID'               => '',   // G-XXXXXXXXXX, lo proporciona el administrador
    'GSC_VERIFICATION'     => '',   // contenido de la meta google-site-verification
    'WHATSAPP'             => '',   // número con lada, solo dígitos: 52771XXXXXXX
    'FACEBOOK_URL'         => '',
    'INSTAGRAM_URL'        => '',
    'TIKTOK_URL'           => '',
    'VIDEOCALL_URL'        => '',   // enlace de agenda de videollamadas (Google Meet, Zoom, Calendly…)
    'CONTACT_EMAIL'        => '',

    // Email marketing (Brevo). Vacío = los suscriptores solo se guardan en MySQL
    'BREVO_API_KEY'        => '',
    'BREVO_LIST_ID'        => '',

    // Correo saliente. false = los correos se escriben en logs/mail.log (modo desarrollo)
    'MAIL_ENABLED'         => false,
    'MAIL_FROM'            => 'no-responder@localhost',

    // Pasarela de pago (Mercado Pago / Stripe / Conekta). Vacío = deshabilitada
    'PAYMENT_GATEWAY'      => '',
    'PAYMENT_PUBLIC_KEY'   => '',
    'PAYMENT_SECRET_KEY'   => '',

    // Datos para transferencia (se muestran en la confirmación). Vacío = "se envían por correo"
    'BANK_INFO'            => '',

    // Protege /metrics fuera de localhost (Prometheus envía ?token=)
    'METRICS_TOKEN'        => '',
];

$local = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
$config = [];
foreach ($defaults as $k => $v) {
    $env = getenv('CH_' . $k);
    $config[$k] = $env !== false ? $env : ($local[$k] ?? $v);
}
$config['MAIL_ENABLED'] = filter_var($config['MAIL_ENABLED'], FILTER_VALIDATE_BOOLEAN);
return $config;
