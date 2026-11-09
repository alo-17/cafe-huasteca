<?php
// Copia este archivo como config.local.php y llena solo lo que necesites.
// config.local.php está en .gitignore: aquí sí van contraseñas y llaves.
return [
    'APP_ENV'          => 'production',
    'SITE_URL'         => 'https://www.tu-dominio.mx',
    'DB_USER'          => 'cafe_app',
    'DB_PASS'          => 'cambia-esta-contraseña',
    'GA4_ID'           => 'G-XXXXXXXXXX',
    'GSC_VERIFICATION' => '',
    'WHATSAPP'         => '52771XXXXXXX',
    'FACEBOOK_URL'     => '',
    'INSTAGRAM_URL'    => '',
    'TIKTOK_URL'       => '',
    'VIDEOCALL_URL'    => '',
    'CONTACT_EMAIL'    => '',
    'BREVO_API_KEY'    => '',
    'BREVO_LIST_ID'    => '',
    'MAIL_ENABLED'     => true,
    'MAIL_FROM'        => 'pedidos@tu-dominio.mx',
    'METRICS_TOKEN'    => 'token-largo-aleatorio',
    // Pasarelas de pago: empieza con llaves de PRUEBA (sandbox / test). Deja vacía la que no uses.
    'MP_ACCESS_TOKEN'       => 'TEST-0000000000000000-000000-xxxxxxxxxxxxxxxxxxxxxxxx-000000000',
    'PAYPAL_CLIENT_ID'      => '',
    'PAYPAL_SECRET'         => '',
    'PAYPAL_MODE'           => 'sandbox',
    'STRIPE_SECRET_KEY'     => 'sk_test_...',
    'STRIPE_WEBHOOK_SECRET' => 'whsec_...',
    'PAYMENTS_SIMULATE'     => false,
];
