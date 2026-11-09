<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$mail = cfg('CONTACT_EMAIL') ?: 'el correo de contacto publicado en el sitio';
$docs = [
'privacidad' => ['Aviso de privacidad', 'Cómo Café Huasteca recaba, usa y protege tus datos personales.', <<<HTML
<p><strong>Responsable:</strong> Café Huasteca, Huejutla de Reyes, Hidalgo, México.</p>
<h2>Datos que recabamos</h2><ul><li>Identificación y contacto: nombre, correo electrónico y teléfono.</li><li>Entrega: dirección, código postal, ciudad y estado.</li><li>Cuenta: correo y contraseña (guardada cifrada; nadie del equipo puede leerla).</li><li>Uso del sitio: datos estadísticos anónimos (Google Analytics, si está activo) y tiempos de carga.</li></ul>
<p><strong>No almacenamos datos de tarjetas bancarias.</strong> Los pagos en línea se hacen en la página segura de Mercado Pago, PayPal o Stripe; nosotros solo recibimos la confirmación y el número de referencia del pago.</p>
<h2>Finalidades</h2><ul><li>Procesar, enviar y dar seguimiento a tus pedidos.</li><li>Atender solicitudes e incidentes de la mesa de ayuda.</li><li>Enviarte el boletín, solo si lo autorizaste (puedes darte de baja en cualquier momento).</li><li>Mejorar el sitio con base en estadísticas y opiniones.</li></ul>
<h2>Derechos ARCO</h2><p>Puedes solicitar el acceso, rectificación, cancelación u oposición al uso de tus datos registrando una solicitud en la mesa de ayuda (categoría "Consultas generales") o escribiendo a $mail.</p>
<h2>Transferencias</h2><p>Solo compartimos los datos necesarios con la paquetería para entregar tu pedido y, si te suscribes, con la plataforma de envío de correos.</p>
HTML],
'terminos' => ['Términos y condiciones', 'Condiciones de uso del sitio y de compra en Café Huasteca.', <<<HTML
<h2>Uso del sitio</h2><p>Al usar este sitio aceptas estos términos. La información de productos, precios y existencias puede cambiar sin previo aviso.</p>
<h2>Precios y pedidos</h2><p>Los precios están en pesos mexicanos (MXN). El precio válido es el que se confirma en el servidor al registrar el pedido. Un pedido queda confirmado al recibir su folio; se prepara al confirmar el pago.</p>
<h2>Cuentas</h2><p>Eres responsable de mantener la confidencialidad de tu contraseña. Podemos suspender cuentas usadas para fraude o abuso.</p>
<h2>Propiedad intelectual</h2><p>La marca, textos e imágenes de Café Huasteca no pueden usarse sin autorización.</p>
<h2>Contacto</h2><p>Dudas sobre estos términos: mesa de ayuda o $mail.</p>
HTML],
'envios' => ['Política de envíos', 'Tiempos, costos y cobertura de envíos de Café Huasteca.', <<<HTML
<h2>Cobertura</h2><p>Enviamos a todo México y ofrecemos entrega para recoger en Huejutla de Reyes, Hidalgo.</p>
<h2>Costos y tiempos</h2><p>El costo y el tiempo estimado de cada método se muestran en el carrito antes de pagar. Los tiempos cuentan a partir de la confirmación del pago.</p>
<h2>Seguimiento</h2><p>Cuando tu pedido se envíe, verás el número de guía en <a href="../../seguimiento/">Seguimiento de pedido</a> y en Mi cuenta.</p>
<h2>Problemas con la entrega</h2><p>Si tu paquete se retrasa o llega dañado, registra un incidente en la mesa de ayuda con tu folio.</p>
HTML],
'devoluciones' => ['Política de devoluciones', 'Cómo solicitar una devolución o reposición en Café Huasteca.', <<<HTML
<p>Por tratarse de un alimento, no aceptamos devoluciones de café abierto por cambio de opinión.</p>
<h2>Casos que sí atendemos</h2><ul><li>Producto dañado durante el envío.</li><li>Producto diferente al solicitado o pedido incompleto.</li></ul>
<h2>Cómo solicitarla</h2><ol><li>Registra un ticket en la mesa de ayuda, categoría "Devoluciones", dentro de los 7 días naturales posteriores a la entrega.</li><li>Incluye tu folio de pedido y fotos del producto y del empaque.</li><li>Te responderemos con el diagnóstico y la solución: reposición del producto o reembolso.</li></ol>
HTML],
'pagos' => ['Métodos de pago', 'Formas de pago disponibles en Café Huasteca.', <<<HTML
<ul><li><strong>Mercado Pago:</strong> paga con tu cuenta, tarjeta, OXXO o SPEI en la página de Mercado Pago.</li><li><strong>PayPal:</strong> paga con tu cuenta PayPal o con tarjeta a través de PayPal.</li><li><strong>Tarjeta de crédito o débito:</strong> Visa, Mastercard o American Express en la página segura de Stripe.</li><li><strong>Transferencia bancaria:</strong> recibes los datos con tu folio; el pedido se prepara al confirmar el pago.</li><li><strong>Pago contra entrega:</strong> solo para pedidos que se recogen en Huejutla.</li></ul>
<p>Si un pago en línea se rechaza o lo cancelas, tu pedido queda apartado y puedes reintentarlo desde la confirmación del pedido o desde "Mi cuenta".</p>
<p>Nunca te pediremos datos de tu tarjeta por WhatsApp, correo o la mesa de ayuda.</p>
HTML],
];
$p = $_GET['p'] ?? '';
if (!isset($docs[$p])) not_found();
[$t, $d, $html] = $docs[$p];
page_start(['title' => "$t | Café Huasteca", 'description' => $d, 'path' => "legal/$p/", 'page' => 'legal']);
?>
<article class="page narrow legal" aria-labelledby="h1">
  <?= breadcrumbs([['Inicio', ''], [$t, "legal/$p/"]]) ?>
  <h1 id="h1"><?= e($t) ?></h1>
  <p class="notice small">Documento modelo para el proyecto académico. Debe revisarse con asesoría legal antes de operar comercialmente. Última actualización: <?= fecha_es('2026-11-09') ?>.</p>
  <?= $html ?>
</article>
<?php
function fecha_es(string $d): string { $m = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']; $t = strtotime($d); return date('j', $t) . ' de ' . $m[(int)date('n', $t)] . ' de ' . date('Y', $t); }
page_end();
