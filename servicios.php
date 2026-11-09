<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
$wa = wa_link('Hola') ? 'WhatsApp Business' : 'WhatsApp Business (al configurarse)';
$servicios = [
    ['Venta de café', 'Venta en línea de café artesanal tostado en grano o molido, en presentaciones de 250 g, 500 g, 1 kg y paquetes.',
        'Pedido sujeto a existencias. El pedido se prepara al confirmar el pago.', 'Tienda en línea, ' . $wa, 'Pedido confirmado con folio al momento de comprar.', 'tienda/', 'Ir a la tienda'],
    ['Atención al cliente', 'Resolución de dudas sobre productos, compras, envíos y pagos.',
        'Horario de atención de lunes a sábado (definir horario oficial).', 'Mesa de ayuda, ' . $wa . ', correo', 'Primera respuesta en 1 día hábil (objetivo de servicio).', 'mesa-de-ayuda/', 'Abrir ticket'],
    ['Seguimiento de pedidos', 'Consulta del estado del pedido: pendiente de pago, pagado, en preparación, enviado y entregado.',
        'Requiere folio y correo del pedido, o iniciar sesión.', 'Página de seguimiento, Mi cuenta', 'Disponible 24/7 en línea.', 'seguimiento/', 'Consultar pedido'],
    ['Asesoría sobre productos', 'Recomendación del café y método de preparación según tus gustos; incluye guía interactiva y blog.',
        'Sin costo.', 'Guía de preparación, blog, mesa de ayuda (solicitud), videollamada', 'Respuesta en 1 a 2 días hábiles (objetivo).', '#guia', 'Ver guía'],
    ['Atención a distribuidores', 'Atención a cafeterías, tiendas y revendedores interesados en compras al mayoreo.',
        'Precios y volúmenes mínimos se acuerdan por cotización.', 'Mesa de ayuda (solicitud · consultas generales), videollamada', 'Cotización en 2 días hábiles (objetivo).', 'mesa-de-ayuda/?tipo=solicitud&categoria=general&asunto=Cotizaci%C3%B3n%20para%20distribuidor', 'Solicitar cotización'],
    ['Gestión de devoluciones', 'Atención a productos dañados, incorrectos o incompletos.',
        'Reportar en los 7 días naturales posteriores a la entrega con fotos del producto. Ver política de devoluciones.', 'Mesa de ayuda (categoría Devoluciones)', 'Diagnóstico en 2 días hábiles (objetivo).', 'mesa-de-ayuda/?categoria=devoluciones', 'Iniciar devolución'],
    ['Soporte de compras', 'Ayuda con problemas de acceso a la cuenta, recuperación de contraseña, pagos y errores técnicos del sitio.',
        'No solicitamos contraseñas ni datos de tarjetas por ningún medio.', 'Mesa de ayuda (Acceso, Pagos, Técnicos)', 'Incidentes de prioridad alta: atención el mismo día hábil (objetivo).', 'mesa-de-ayuda/?categoria=tecnico', 'Reportar problema'],
];
page_start(['title' => 'Catálogo de servicios | Café Huasteca', 'description' => 'Servicios de Café Huasteca: venta de café, atención al cliente, seguimiento de pedidos, asesoría, distribuidores, devoluciones y soporte.',
    'path' => 'servicios/', 'page' => 'servicios']);
?>
<section class="page" aria-labelledby="h1">
  <?= breadcrumbs([['Inicio', ''], ['Servicios', 'servicios/']]) ?>
  <p class="eyebrow">Gestión de servicios · ITIL</p>
  <h1 id="h1">Catálogo de servicios</h1>
  <p class="lead ed">Esto es lo que puedes esperar de nosotros: qué ofrecemos, en qué condiciones y por qué canales. Los tiempos son objetivos de servicio internos.</p>
  <div class="services">
    <?php foreach ($servicios as [$t, $d, $c, $can, $sla, $href, $cta]): ?>
    <article class="service">
      <h2 class="h3" style="font-size:1.25rem"><?= e($t) ?></h2>
      <p class="ed"><?= e($d) ?></p>
      <dl>
        <div><dt>Condiciones</dt><dd><?= e($c) ?></dd></div>
        <div><dt>Canales de atención</dt><dd><?= e($can) ?></dd></div>
        <div><dt>Nivel de servicio</dt><dd><?= e($sla) ?></dd></div>
      </dl>
      <p style="margin-top:1rem"><a class="btn btn--sm btn--ghost" href="<?= str_starts_with($href, '#') ? url($href) : url($href) ?>"><?= e($cta) ?></a></p>
    </article>
    <?php endforeach; ?>
  </div>
  <div class="notice" style="margin-top:2rem"><strong>¿Algo no funciona?</strong> Registra un incidente en la <a href="<?= url('mesa-de-ayuda/') ?>">mesa de ayuda</a>: recibirás un folio y podrás consultar su estado en cualquier momento.</div>
</section>
<?php page_end();
