<?php
/**
 * Pruebas de integración de punta a punta contra el sitio en ejecución (Apache/PHP + MySQL).
 * Uso:  php tests/integration.php [URL_BASE]      (por defecto http://localhost/cafe-huasteca)
 * Crea datos de prueba con correos @prueba.test y los elimina al terminar.
 */
if (PHP_SAPI !== 'cli') exit;
$BASE = rtrim($argv[1] ?? getenv('TEST_BASE_URL') ?: 'http://localhost/cafe-huasteca', '/');
$ADMIN = [getenv('TEST_ADMIN_EMAIL') ?: 'admin@cafehuasteca.mx', getenv('TEST_ADMIN_PASS') ?: 'Huasteca#2026'];
$ok = 0; $fail = 0;
function check(string $n, bool $c, string $extra = '') { global $ok, $fail; $c ? $ok++ : $fail++; echo ($c ? '  ✓ ' : '  ✗ ') . $n . ($c || !$extra ? '' : "  → $extra") . "\n"; }

/** Cliente HTTP con cookies propias (simula un navegador distinto) */
class Client {
    public string $jar; public string $csrf = '';
    function __construct(public string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'ch'); }
    function req(string $method, string $path, $body = null, array $h = []): array {
        $ch = curl_init($this->base . $path);
        $headers = array_merge(['Accept: application/json'], $h);
        if ($body !== null) { $headers[] = 'Content-Type: application/json'; curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body)); }
        if ($method !== 'GET' && $this->csrf && !array_filter($h, fn($x) => stripos($x, 'X-CSRF') === 0)) $headers[] = 'X-CSRF-Token: ' . $this->csrf;
        curl_setopt_array($ch, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 20]);
        $raw = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE); curl_close($ch);
        $bodyTxt = substr((string)$raw, $hs);
        return ['code' => $code, 'headers' => substr((string)$raw, 0, $hs), 'body' => $bodyTxt, 'json' => json_decode($bodyTxt, true)];
    }
    function page(string $path): array { $r = $this->req('GET', $path, null, ['Accept: text/html']); if (preg_match('/data-csrf="([a-f0-9]{64})"/', $r['body'], $m)) $this->csrf = $m[1]; return $r; }
    function api(string $method, string $path, $body = null) { return $this->req($method, '/api/' . $path, $body); }
}

$u = 'test' . bin2hex(random_bytes(3)) . '@prueba.test';
// Bitácora de PHP (solo si el sitio corre en esta misma máquina): al final no debe haber errores nuevos
$phpLog = __DIR__ . '/../logs/php-error.log';
$phpLog0 = is_file($phpLog) ? filesize($phpLog) : 0;
$c = new Client($BASE);

echo "Páginas públicas y SEO\n";
$h = $c->page('/');
check('Inicio responde 200', $h['code'] === 200, (string)$h['code']);
check('Title SEO correcto', str_contains($h['body'], '<title>Café Huasteca | Café Artesanal Tostado de Huejutla, Hidalgo</title>'));
check('Un solo H1', substr_count($h['body'], '<h1') === 1);
check('Canonical y Open Graph', str_contains($h['body'], 'rel="canonical"') && str_contains($h['body'], 'og:image'));
check('Datos estructurados Store', str_contains($h['body'], '"@type":"Store"'));
check('Cabecera CSP presente', stripos($h['headers'], 'content-security-policy') !== false);
check('Cabecera X-Content-Type-Options', stripos($h['headers'], 'x-content-type-options: nosniff') !== false);
preg_match_all('/<img\b[^>]*>/', $h['body'], $imgs);
check('Todas las imágenes tienen alt y title', count(array_filter($imgs[0], fn($i) => !preg_match('/\balt="[^"]+"/', $i) || !preg_match('/\btitle="[^"]+"/', $i))) === 0);
$p = $c->page('/cafes/mezcla-huasteca/');
check('Página de producto con Product schema', $p['code'] === 200 && str_contains($p['body'], '"@type":"Product"'));
check('Producto inexistente → 404', $c->page('/cafes/no-existe/')['code'] === 404);
$sm = $c->req('GET', '/sitemap.xml');
check('Sitemap dinámico incluye productos y blog', str_contains($sm['body'], '/cafes/paquete-degustacion/') && str_contains($sm['body'], '/blog/'));
check('Carpetas internas bloqueadas', $c->req('GET', '/config/config.php')['code'] === 403 && $c->req('GET', '/database/cafe_huasteca.sql')['code'] === 403);
$hl = $c->req('GET', '/health');
check('/health reporta base de datos OK', ($hl['json']['db'] ?? '') === 'ok');

echo "Buscador con sugerencias\n";
$s = $c->api('GET', 'buscar.php?q=choco')['json'];
check('"choco" sugiere Mezcla Huasteca', ($s['productos'][0]['nombre'] ?? '') === 'Mezcla Huasteca');
$s = $c->api('GET', 'buscar.php?q=cafe%20de%20olla')['json'];
check('Ignora acentos ("cafe de olla" → Café de olla)', in_array('Café de olla', array_column($s['productos'] ?? [], 'nombre'), true));
$s = $c->api('GET', 'buscar.php?q=tueste%20medio')['json'];
check('"tueste medio" encuentra los cafés de tueste medio', count($s['productos'] ?? []) >= 2);
$s = $c->api('GET', 'buscar.php?q=preparar')['json'];
check('Sugiere artículos del blog', count($s['articulos'] ?? []) >= 1);
check('Texto sin coincidencias → listas vacías', $c->api('GET', 'buscar.php?q=zzzz')['json'] === ['productos' => [], 'articulos' => []]);
check('Caracteres especiales no rompen la búsqueda', $c->api('GET', 'buscar.php?q=' . rawurlencode("%_'\"<script>"))['code'] === 200);

echo "Protección CSRF\n";
$bad = $c->req('POST', '/api/newsletter.php', ['correo' => $u, 'acepto' => true], ['X-CSRF-Token: invalido']);
check('POST sin token válido → 403', $bad['code'] === 403 && str_contains($bad['body'], 'sesión'), (string)$bad['code']);

echo "Catálogo y carrito (precios del servidor)\n";
$prods = $c->api('GET', 'productos.php')['json'];
check('API de productos devuelve 8', is_array($prods) && count($prods) === 8);
$mezcla = array_values(array_filter($prods, fn($x) => $x['slug'] === 'mezcla-huasteca'))[0];
$pid = $mezcla['presentaciones'][0]['id'];
$cart = $c->api('POST', 'carrito.php', ['items' => [['pid' => $pid, 'q' => 2, 'price' => 1]], 'envio' => 'estandar'])['json'];
check('Ignora el precio enviado por el navegador', ($cart['subtotal'] ?? 0) == 280, json_encode($cart['subtotal'] ?? null));
check('Envío estándar $120 bajo el mínimo', ($cart['envio_costo'] ?? 0) == 120);
$cart = $c->api('POST', 'carrito.php', ['items' => [['pid' => $pid, 'q' => 2]], 'cupon' => 'BIENVENIDA10', 'envio' => 'recoger'])['json'];
check('Cupón 10% aplicado', ($cart['descuento'] ?? 0) == 28 && ($cart['total'] ?? 0) == 252);
$cart = $c->api('POST', 'carrito.php', ['items' => [['pid' => $pid, 'q' => 1]], 'cupon' => 'DEGUSTA50'])['json'];
check('Cupón con mínimo rechazado', ($cart['cupon']['ok'] ?? true) === false);
$cart = $c->api('POST', 'carrito.php', ['items' => [['pid' => $pid, 'q' => 999]]])['json'];
check('Cantidad limitada por existencias', ($cart['lineas'][0]['q'] ?? 0) <= 30 && count($cart['avisos']) > 0);

echo "Cuentas de usuario\n";
check('Registro rechaza contraseña débil', $c->api('POST', 'auth.php?accion=registro', ['name' => 'Prueba', 'email' => $u, 'password' => 'abc'])['code'] === 400);
$r = $c->api('POST', 'auth.php?accion=registro', ['name' => 'Cliente Prueba', 'email' => $u, 'password' => 'Cafe12345']);
check('Registro correcto', $r['code'] === 201, $r['body']);
check('Correo duplicado → 409', $c->api('POST', 'auth.php?accion=registro', ['name' => 'Otro Nombre', 'email' => $u, 'password' => 'Cafe12345'])['code'] === 409);
$c->page('/cuenta/');
check('Sesión activa tras registro', ($c->api('GET', 'auth.php?accion=yo')['json']['user']['correo'] ?? '') === $u);

echo "Checkout y pedido\n";
$stock0 = $mezcla['presentaciones'][0];
$o = $c->api('POST', 'pedidos.php', ['items' => [['pid' => $pid, 'q' => 2]], 'envio' => 'estandar', 'pago' => 'transferencia', 'cupon' => 'BIENVENIDA10',
    'nombre' => 'Cliente Prueba', 'correo' => $u, 'telefono' => '7710000000', 'direccion' => 'Calle Prueba 1, Centro', 'cp' => '43000', 'ciudad' => 'Huejutla', 'estado' => 'Hidalgo']);
check('Pedido creado con folio', $o['code'] === 201 && preg_match('/^CH-\d{2}-\d{5}$/', $o['json']['folio'] ?? ''), $o['body']);
$folio = $o['json']['folio'] ?? '';
check('Total = 280 − 28 + 120 = 372', ($o['json']['total'] ?? 0) == 372);
check('Pago contra entrega con envío rechazado', $c->api('POST', 'pedidos.php', ['items' => [['pid' => $pid, 'q' => 1]], 'envio' => 'estandar', 'pago' => 'contra_entrega',
    'nombre' => 'Cliente Prueba', 'correo' => $u, 'telefono' => '7710000000', 'direccion' => 'Calle 1', 'cp' => '43000', 'ciudad' => 'Huejutla', 'estado' => 'Hidalgo'])['code'] === 422);
check('Datos inválidos → 422', $c->api('POST', 'pedidos.php', ['items' => [['pid' => $pid, 'q' => 1]], 'pago' => 'transferencia', 'nombre' => 'X', 'correo' => 'mal'])['code'] === 422);
$after = array_values(array_filter($c->api('GET', 'productos.php')['json'], fn($x) => $x['slug'] === 'mezcla-huasteca'))[0];
check('Confirmación del pedido visible para su dueño', $c->page("/pedido/$folio/")['code'] === 200);
$guest = new Client($BASE); $guest->page('/');
check('Otro visitante NO ve el pedido', $guest->page("/pedido/$folio/")['code'] === 404);
check('Cuenta muestra el pedido', str_contains($c->page('/cuenta/')['body'], $folio));
$mc = $c->page('/mis-compras/');
check('Mis compras lista el pedido del cliente', $mc['code'] === 200 && str_contains($mc['body'], $folio) && str_contains($mc['body'], 'class="buy '));
check('Mis compras: búsqueda sin resultados', str_contains($c->page('/mis-compras/?buscar=zzzz')['body'], 'No encontramos compras'));
check('Mis compras: filtro de canceladas vacío', !str_contains($c->page('/mis-compras/?f=canceladas')['body'], $folio));
check('Mis compras sin sesión → redirige a iniciar sesión', $guest->req('GET', '/mis-compras/')['code'] === 303);
check('Detalle desde Mis compras', str_contains($c->page("/pedido/$folio/?desde=compras")['body'], 'Detalle de la compra'));

echo "Privacidad de pedidos de invitados\n";
$victima = 'victima' . bin2hex(random_bytes(3)) . '@prueba.test';
$inv = new Client($BASE); $inv->page('/');
$ov = $inv->api('POST', 'pedidos.php', ['items' => [['pid' => $pid, 'q' => 1]], 'envio' => 'recoger', 'pago' => 'contra_entrega',
    'nombre' => 'Víctima Prueba', 'correo' => $victima, 'telefono' => '7710000001', 'direccion' => 'Calle Privada 5', 'cp' => '43000', 'ciudad' => 'Huejutla', 'estado' => 'Hidalgo'])['json'];
$atac = new Client($BASE); $atac->page('/cuenta/');
$atac->api('POST', 'auth.php?accion=registro', ['name' => 'Atacante Prueba', 'email' => $victima, 'password' => 'Cafe12345']);
check('Registrarse con el correo de otro NO muestra sus pedidos', !str_contains($atac->page('/cuenta/')['body'], $ov['folio'] ?? 'X'));
check('Quien compró como invitado y se registra en la misma sesión sí lo ve', (function () use ($BASE, $pid) {
    $g = new Client($BASE); $g->page('/'); $m = 'propio' . bin2hex(random_bytes(3)) . '@prueba.test';
    $f = $g->api('POST', 'pedidos.php', ['items' => [['pid' => $pid, 'q' => 1]], 'envio' => 'recoger', 'pago' => 'contra_entrega', 'nombre' => 'Propio Prueba',
        'correo' => $m, 'telefono' => '7710000002', 'direccion' => 'Calle Propia 7', 'cp' => '43000', 'ciudad' => 'Huejutla', 'estado' => 'Hidalgo'])['json']['folio'] ?? '';
    $g->page('/cuenta/'); $g->api('POST', 'auth.php?accion=registro', ['name' => 'Propio Prueba', 'email' => $m, 'password' => 'Cafe12345']);
    return $f && str_contains($g->page('/cuenta/')['body'], $f);
})());

echo "Pagos en línea (modo simulado: Mercado Pago, PayPal, tarjeta)\n";
$buy = fn(Client $cl, string $metodo) => $cl->api('POST', 'pedidos.php', ['items' => [['pid' => $pid, 'q' => 1]], 'envio' => 'recoger', 'pago' => $metodo,
    'nombre' => 'Cliente Pagos', 'correo' => 'pagos' . bin2hex(random_bytes(2)) . '@prueba.test', 'telefono' => '7710000003', 'direccion' => 'Calle Pago 3', 'cp' => '43000', 'ciudad' => 'Huejutla', 'estado' => 'Hidalgo'])['json'];
$sim = function (Client $cl, string $redirect, string $accion) {
    $q = []; parse_str((string)parse_url($redirect, PHP_URL_QUERY), $q);
    $cl->page(parse_url($redirect, PHP_URL_PATH) === null ? '' : substr($redirect, strpos($redirect, '/pago-simulado/') ?: 0));
    $ch = curl_init($cl->base . '/pago-simulado/');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cl->jar, CURLOPT_COOKIEFILE => $cl->jar,
        CURLOPT_POSTFIELDS => http_build_query(['_csrf' => $cl->csrf, 'folio' => $q['folio'] ?? '', 't' => $q['t'] ?? '', 'accion' => $accion])]);
    $raw = (string)curl_exec($ch); curl_close($ch);
    return preg_match('/^Location:\s*(\S+)/mi', $raw, $m) ? $m[1] : '';
};
foreach (['mercadopago' => 'Mercado Pago', 'paypal' => 'PayPal', 'tarjeta' => 'Tarjeta'] as $met => $nom) {
    $p1 = new Client($BASE); $p1->page('/');
    $r1 = $buy($p1, $met);
    check("$nom: el pedido redirige a la página de pago", str_contains($r1['redirect'] ?? '', '/pago-simulado/'), json_encode($r1));
    $loc = $sim($p1, $r1['redirect'] ?? '', 'aprobar');
    check("$nom: pago aprobado vuelve a la confirmación", str_contains($loc, '/pedido/' . ($r1['folio'] ?? 'x') . '/?pago=aprobado'), $loc);
    $page = $p1->page('/pedido/' . ($r1['folio'] ?? 'x') . '/')['body'];
    check("$nom: el pedido queda Pagado (rastreador en \"Compra confirmada\")", str_contains($page, 'Pago recibido') && preg_match('/class="is-now"[^>]*>\s*<span class="trk__dot">.*?Compra confirmada/s', $page));
}
$p2 = new Client($BASE); $p2->page('/');
$r2 = $buy($p2, 'paypal');
check('Pago rechazado deja el pedido apartado', str_contains($sim($p2, $r2['redirect'] ?? '', 'rechazar'), '?pago=rechazado') && str_contains($p2->page('/pedido/' . $r2['folio'] . '/')['body'], 'Falta completar tu pago'));
$re = $p2->api('POST', 'pagar.php', ['folio' => $r2['folio'], 'metodo' => 'tarjeta']);
check('Reintentar cambiando a tarjeta genera un nuevo pago', $re['code'] === 200 && str_contains($re['json']['redirect'] ?? '', '/pago-simulado/'));
check('Otro visitante no puede pagar ni ver ese pedido', (new Client($BASE))->api('POST', 'pagar.php', ['folio' => $r2['folio']])['code'] !== 200);
check('El simulador rechaza un token inválido', $p2->req('GET', '/pago-simulado/?folio=' . $r2['folio'] . '&t=falso', null, ['Accept: text/html'])['code'] === 404);
$rev = $p2->req('GET', '/pago/mercadopago/?folio=' . $r2['folio'] . '&payment_id=123&status=approved', null, ['Accept: text/html']);
check('URL de regreso falsa no marca el pedido como pagado', $rev['code'] === 404 && str_contains($rev['body'], 'Esta taza está vacía') && str_contains($p2->page('/pedido/' . $r2['folio'] . '/')['body'], 'Falta completar tu pago'));check('Webhook de pasarela sin configurar → 404', $c->req('POST', '/api/webhook.php?proveedor=stripe', ['type' => 'checkout.session.completed'])['code'] === 404);

echo "Opiniones, boletín y RUM\n";
check('Reseña publicada', $c->api('POST', 'resenas.php', ['producto_id' => $mezcla['id'], 'calificacion' => 5, 'comentario' => 'Muy buen café de prueba'])['code'] === 201);
check('Segunda reseña del mismo usuario → 409', $c->api('POST', 'resenas.php', ['producto_id' => $mezcla['id'], 'calificacion' => 4, 'comentario' => 'Otra opinión'])['code'] === 409);
check('Boletín valida correo', $c->api('POST', 'newsletter.php', ['correo' => 'mal', 'acepto' => true])['code'] === 422);
check('Boletín suscribe', $c->api('POST', 'newsletter.php', ['correo' => $u, 'acepto' => true])['code'] === 201);
check('Opinión del sitio', $c->api('POST', 'opiniones.php', ['r' => 4, 't' => 'Prueba automatizada de opinión'])['code'] === 201);
check('Métrica RUM aceptada', $c->api('POST', 'rum.php', ['ruta' => '/prueba', 'ttfb' => 120, 'carga' => 900, 'movil' => false])['code'] === 204);

echo "Mesa de ayuda (ITIL)\n";
$t = $guest->api('POST', 'tickets.php?accion=crear', ['tipo' => 'incidente', 'categoria' => 'pedidos', 'prioridad' => 'alta', 'nombre' => 'Invitado Prueba',
    'correo' => $u, 'asunto' => 'Mi pedido no llega', 'descripcion' => 'Prueba automatizada: el pedido no ha llegado.', 'pedido' => $folio]);
check('Ticket creado con folio y código', $t['code'] === 201 && preg_match('/^TK-/', $t['json']['folio'] ?? '') && strlen($t['json']['codigo'] ?? '') === 8, $t['body']);
$tk = $t['json']['folio'] ?? ''; $code = $t['json']['codigo'] ?? '';
check('Ticket sin descripción suficiente → 422', $guest->api('POST', 'tickets.php?accion=crear', ['tipo' => 'incidente', 'categoria' => 'pedidos', 'prioridad' => 'media', 'nombre' => 'X Y', 'correo' => $u, 'asunto' => 'Corto', 'descripcion' => 'poco'])['code'] === 422);
$intruso = new Client($BASE); $intruso->page('/');
check('Un tercero no ve el ticket sin código', $intruso->api('GET', "tickets.php?accion=ver&folio=$tk")['code'] === 404);
check('Código incorrecto rechazado', $intruso->api('POST', 'tickets.php?accion=consultar', ['folio' => $tk, 'correo' => $u, 'codigo' => 'AAAAAAAA'])['code'] === 404);
$v = $intruso->api('POST', 'tickets.php?accion=consultar', ['folio' => $tk, 'correo' => $u, 'codigo' => $code]);
check('Con folio + correo + código sí se consulta', $v['code'] === 200 && ($v['json']['estado'] ?? '') === 'abierto');
check('Historial con registro, clasificación y priorización', count($v['json']['historial'] ?? []) === 3);
check('Cliente puede responder', $guest->api('POST', 'tickets.php?accion=responder', ['folio' => $tk, 'mensaje' => 'Agrego más datos'])['code'] === 200);

echo "Administración\n";
check('Cliente sin rol admin → 403 en API admin', $c->api('GET', 'admin.php?r=resumen')['code'] === 403);
$a = new Client($BASE); $a->page('/cuenta/');
check('Admin inicia sesión', $a->api('POST', 'auth.php?accion=entrar', ['email' => $ADMIN[0], 'password' => $ADMIN[1]])['code'] === 200);
$a->page('/admin/');
check('Resumen del panel', count($a->api('GET', 'admin.php?r=resumen')['json']['kpis'] ?? []) >= 8);
$tid = array_values(array_filter($a->api('GET', 'admin.php?r=tickets')['json'], fn($x) => $x['folio'] === $tk))[0]['id'] ?? 0;
check('Resolver sin solución → 422', $a->api('POST', "admin.php?r=ticket&id=$tid", ['estado' => 'resuelto'])['code'] === 422);
$upd = $a->api('POST', "admin.php?r=ticket&id=$tid", ['categoria' => 'pedidos', 'prioridad' => 'alta', 'asignado_a' => 'Soporte 1', 'estado' => 'resuelto',
    'diagnostico' => 'Paquetería con retraso', 'solucion' => 'Se reenvió la guía al cliente', 'respuesta' => 'Ya te enviamos la guía.']);
check('Admin asigna, diagnostica y resuelve', $upd['code'] === 200, $upd['body']);
$v = $intruso->api('GET', "tickets.php?accion=ver&folio=$tk")['json'];
check('Cliente ve estado Resuelto y respuesta del agente', ($v['estado'] ?? '') === 'resuelto' && count(array_filter($v['mensajes'] ?? [], fn($m) => $m['autor'] === 'agente')) === 1);
check('Cliente confirma cierre', ($intruso->api('POST', 'tickets.php?accion=cerrar', ['folio' => $tk])['json']['estado'] ?? '') === 'cerrado');
$oid = array_values(array_filter($a->api('GET', 'admin.php?r=pedidos')['json'], fn($x) => $x['folio'] === $folio))[0]['id'] ?? 0;
check('Paquetería inválida se ignora', $a->api('POST', "admin.php?r=pedidos&id=$oid", ['paqueteria' => ['x'], 'estado' => 'preparando'])['code'] === 200);
check('Admin marca pedido como enviado con paquetería y guía', $a->api('POST', "admin.php?r=pedidos&id=$oid", ['estado' => 'enviado', 'paqueteria' => 'jt', 'guia' => 'GUIA123', 'nota' => 'Salió de Huejutla'])['code'] === 200);
$pg = $c->page("/pedido/$folio/")['body'];
check('Rastreador: "En camino", paquetería, guía y nota del admin', str_contains($pg, 'Tu café va en camino') && str_contains($pg, 'Enviado por J&amp;T Express')
    && str_contains($pg, 'GUIA123') && str_contains($pg, 'Salió de Huejutla') && !str_contains($pg, 'Actualizado por'));
$usosAntes = array_values(array_filter($a->api('GET', 'admin.php?r=cupones')['json'], fn($x) => $x['codigo'] === 'BIENVENIDA10'))[0]['usos'] ?? null;
check('Cancelar devuelve existencias', $a->api('POST', "admin.php?r=pedidos&id=$oid", ['estado' => 'cancelado'])['code'] === 200);
$usosDesp = array_values(array_filter($a->api('GET', 'admin.php?r=cupones')['json'], fn($x) => $x['codigo'] === 'BIENVENIDA10'))[0]['usos'] ?? null;
check('Cancelar libera el uso del cupón', $usosAntes !== null && (int)$usosDesp === (int)$usosAntes - 1);
$back = array_values(array_filter($c->api('GET', 'productos.php')['json'], fn($x) => $x['slug'] === 'mezcla-huasteca'))[0];
check('Existencias restauradas', $back['presentaciones'][0]['disponible'] === true);
check('Métricas Prometheus', str_contains($a->req('GET', '/metrics?token=' . urlencode((string)getenv('METRICS_TOKEN')))['body'], 'cafe_db_up 1'));

if (str_contains($BASE, 'localhost') || str_contains($BASE, '127.0.0.1')) {
    clearstatcache();
    $nuevo = is_file($phpLog) ? (string)file_get_contents($phpLog, false, null, $phpLog0) : '';
    preg_match_all('/PHP (Fatal error|Parse error|Warning|Notice|Deprecated):[^\n]*/', $nuevo, $m);
    check('Sin errores ni advertencias de PHP durante las pruebas', !$m[0], implode(' | ', array_slice($m[0], 0, 3)));
}

echo "Limpieza de datos de prueba\n";
$a->api('POST', 'auth.php?accion=salir', []);
try {
    $cfg = require __DIR__ . '/../config/config.php';
    $pdo = new PDO("mysql:host={$cfg['DB_HOST']};port={$cfg['DB_PORT']};dbname={$cfg['DB_NAME']};charset=utf8mb4", $cfg['DB_USER'], $cfg['DB_PASS']);
    $pdo->exec("DELETE FROM pedidos WHERE correo LIKE '%@prueba.test'"); $pdo->exec("DELETE FROM tickets WHERE correo LIKE '%@prueba.test'");
    $pdo->exec("DELETE FROM resenas WHERE usuario_id IN (SELECT id FROM usuarios WHERE correo LIKE '%@prueba.test')");
    $pdo->exec("DELETE FROM usuarios WHERE correo LIKE '%@prueba.test'"); $pdo->exec("DELETE FROM suscriptores WHERE correo LIKE '%@prueba.test'");
    $pdo->exec("DELETE FROM opiniones_sitio WHERE texto = 'Prueba automatizada de opinión'"); $pdo->exec("DELETE FROM metricas_rum WHERE ruta = '/prueba'");
    $pdo->exec("DELETE FROM intentos_login WHERE correo LIKE '#%' OR correo LIKE '%@prueba.test'");
    // Pedidos de prueba no cancelados: devuelve sus piezas al inventario antes de borrarlos
    $pdo->exec("UPDATE presentaciones pr JOIN (SELECT d.presentacion_id, SUM(d.cantidad) n FROM pedido_detalle d JOIN pedidos p ON p.id = d.pedido_id
                WHERE p.correo LIKE '%@prueba.test' AND p.estado <> 'cancelado' GROUP BY d.presentacion_id) x ON x.presentacion_id = pr.id SET pr.stock = pr.stock + x.n");
    $pdo->exec("UPDATE productos pr JOIN (SELECT d.producto_id, SUM(d.cantidad) n FROM pedido_detalle d JOIN pedidos p ON p.id = d.pedido_id
                WHERE p.correo LIKE '%@prueba.test' AND p.estado <> 'cancelado' GROUP BY d.producto_id) x ON x.producto_id = pr.id SET pr.ventas = GREATEST(0, pr.ventas - x.n)");
    echo "  ✓ datos de prueba eliminados\n";
} catch (Throwable $e) { echo "  ! no se pudo limpiar: {$e->getMessage()}\n"; }

echo "\n$ok correctas, $fail con error\n";
exit($fail ? 1 : 0);
