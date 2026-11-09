<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
if (!current_user()) { header('Location: ' . url('cuenta/?next=admin/')); exit; }
if (!is_admin()) { http_response_code(403); page_start(['title' => 'Acceso restringido', 'robots' => 'noindex,nofollow', 'path' => 'admin/']);
    echo '<section class="page narrow"><h1>Acceso restringido</h1><p>Esta sección es solo para administradores.</p></section>'; page_end(); exit; }
page_start(['title' => 'Panel de administración | Café Huasteca', 'robots' => 'noindex,nofollow', 'path' => 'admin/', 'page' => 'admin',
    'head' => '<script type="application/json" id="adminData">' . json_encode(['estadosPedido' => ESTADOS_PEDIDO, 'metodosPago' => METODOS_PAGO, 'paqueterias' => ['' => '— Sin asignar —'] + PAQUETERIAS,
        'ticketEstados' => TICKET_ESTADOS, 'ticketPrioridades' => TICKET_PRIORIDADES, 'ticketCategorias' => TICKET_CATEGORIAS], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>']);
?>
<section class="page admin" aria-labelledby="h1">
  <p class="eyebrow">Administración</p>
  <h1 id="h1">Panel de Café Huasteca</h1>
  <nav class="tabs" role="tablist" aria-label="Secciones del panel" id="adminTabs">
    <button role="tab" data-t="resumen" aria-selected="true">Resumen</button>
    <button role="tab" data-t="pedidos">Pedidos</button>
    <button role="tab" data-t="productos">Productos e inventario</button>
    <button role="tab" data-t="ventas">Cupones y envíos</button>
    <button role="tab" data-t="tickets">Mesa de ayuda</button>
    <button role="tab" data-t="blog">Blog</button>
    <button role="tab" data-t="clientes">Clientes</button>
    <button role="tab" data-t="marketing">Marketing y opiniones</button>
    <button role="tab" data-t="mejoras">Mejora continua</button>
  </nav>
  <div id="adminView" aria-live="polite"><p class="muted">Cargando…</p></div>
</section>
<dialog id="dlg"><form method="dialog" id="dlgForm" novalidate></form></dialog>
<?php page_end(['admin']);
