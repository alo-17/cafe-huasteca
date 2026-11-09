# Arquitectura del sistema · Café Huasteca

## 1. Decisión tecnológica

El proyecto existente estaba construido con **HTML, CSS y JavaScript puro**, sin WordPress. Siguiendo la indicación de *no forzar una migración destructiva*, se conservó esa tecnología y se agregó un **backend propio en PHP 8.2 + MySQL/MariaDB** que implementa las funciones equivalentes a WordPress + WooCommerce (catálogo, carrito, checkout, cuentas, blog administrable, panel de administración). La sección 7 explica qué cambiaría al integrar WordPress/WooCommerce.

No se usa ningún framework de frontend (ni React, Vue, Angular o Next.js) ni de backend.

## 2. Vista general

```
Navegador (HTML5 + CSS3 + JS puro)
   │  páginas renderizadas en el servidor (SEO)   │  fetch() JSON + token CSRF
   ▼                                               ▼
Apache 2.4 + mod_rewrite (.htaccess: URLs amigables, bloqueo de carpetas internas)
   │
   ├── Páginas PHP: index, categoria, producto, carrito, checkout, pedido, seguimiento,
   │                cuenta, recuperar, blog, articulo, servicios, ayuda, legal, admin, 404
   ├── API JSON (api/): auth, carrito, pedidos, resenas, newsletter, opiniones, tickets, rum, productos, admin
   ├── Operación: sitemap.php (/sitemap.xml), health.php (/health), metrics.php (/metrics)
   └── includes/: bootstrap (config, sesión, PDO, CSRF, cabeceras, bitácora), layout, data, shop, orders
   │
   ▼
MySQL / MariaDB  (base cafe_huasteca, 20 tablas)
   │
   └── Integraciones opcionales: Google Analytics 4, Search Console, Brevo, pasarela de pago, SMTP
```

## 3. Capas y responsabilidades

| Capa | Archivos | Responsabilidad |
|---|---|---|
| Presentación | `index.php`, páginas `*.php`, `assets/css/main.css` | HTML semántico renderizado en servidor (indexable), diseño responsive |
| Interacción | `assets/js/*.js` | Filtros del catálogo, carrito (localStorage), checkout, cuenta, mesa de ayuda, panel admin, GA4 |
| API | `api/*.php` | JSON, validación, CSRF, permisos, reglas de negocio |
| Dominio | `includes/shop.php`, `includes/orders.php`, `includes/data.php` | Precios, existencias, cupones, envíos, folios, consultas |
| Infraestructura | `includes/bootstrap.php`, `config/config.php` | Configuración por entorno, sesión segura, PDO, bitácoras, cabeceras de seguridad |
| Datos | `database/cafe_huasteca.sql` | Esquema relacional y datos iniciales |

## 4. Modelo de datos

| Dominio | Tablas |
|---|---|
| Catálogo | `productos`, `presentaciones` (precio y stock por presentación), `resenas` |
| Clientes | `usuarios`, `password_resets`, `intentos_login` |
| Ventas | `pedidos`, `pedido_detalle`, `pedido_historial`, `cupones`, `metodos_envio` |
| Contenido y marketing | `blog_posts`, `suscriptores`, `opiniones_sitio` |
| ITIL | `tickets`, `ticket_mensajes`, `ticket_historial`, `mejoras` |
| Monitoreo | `metricas_rum` |

Relaciones principales: `presentaciones.producto_id → productos`, `pedido_detalle.pedido_id → pedidos`, `pedidos.usuario_id → usuarios` (nulo para invitados), `tickets.usuario_id → usuarios`, `ticket_mensajes/ticket_historial.ticket_id → tickets`.

## 5. Flujos clave

**Compra**
1. Las tarjetas se renderizan en PHP; el JS filtra y ordena sin recargar.
2. El carrito vive en `localStorage` y solo guarda `presentacion_id + cantidad`.
3. En cada cambio, `api/carrito.php` recalcula precios, existencias, cupón y envío. **El servidor es la fuente de verdad.**
4. `api/pedidos.php` abre una transacción, bloquea las existencias (`SELECT … FOR UPDATE`), vuelve a calcular, crea el pedido con folio `CH-AA-00000`, descuenta el stock, suma ventas y registra el historial.
5. La confirmación `/pedido/<folio>/` solo la ve el dueño (por sesión o cuenta). Se envía el evento `purchase` a GA4.

**Mesa de ayuda (ITIL)**: `api/tickets.php` registra el ticket con folio `TK-AA-00000` y un código de acceso, del que solo se guarda el hash SHA-256. El historial registra las etapas de registro, clasificación y priorización; el administrador completa asignación, diagnóstico, resolución y cierre.

## 6. Entornos

| Entorno | Dónde | Configuración |
|---|---|---|
| Desarrollo | XAMPP (`http://localhost/cafe-huasteca/`) | `config/config.php` (valores por defecto, `APP_ENV=development`) |
| Pruebas | Docker Compose en GitHub Actions y rama `develop` → servidor staging | Variables `CH_*`, `APP_ENV=testing` |
| Producción | Servidor con Apache/PHP/MySQL o contenedor | `config/config.local.php` o variables `CH_*`, `APP_ENV=production` |

## 7. Equivalencia con WordPress + WooCommerce

| Requisito | Implementación actual | Con WordPress/WooCommerce |
|---|---|---|
| CMS y blog administrable | Tabla `blog_posts` + pestaña Blog en `/admin/` | Entradas de WordPress + editor de bloques |
| Productos, precios, inventario | `productos` + `presentaciones` | Productos variables de WooCommerce (atributo "Presentación") |
| Carrito, cupones, envíos | `api/carrito.php`, `cupones`, `metodos_envio` | Carrito, cupones y zonas de envío de WooCommerce |
| Checkout y pagos | `checkout.php` + `api/pedidos.php` + `includes/payments.php`: Mercado Pago, PayPal, tarjeta (Stripe), transferencia y contra entrega | Checkout de WooCommerce + plugins oficiales de Mercado Pago, PayPal y Stripe |
| Cuentas e historial | `cuenta.php` | "Mi cuenta" de WooCommerce |
| SEO | Metadatos, schema y sitemap propios | Yoast SEO o Rank Math |
| Mesa de ayuda | Módulo propio (tickets) | Plugin de helpdesk (p. ej., SupportCandy) o este módulo como plugin |
| Seguridad (nonces) | Token CSRF por sesión (`X-CSRF-Token`) | `wp_nonce_field()` / `check_ajax_referer()` |

**Para migrar:** instalar WordPress y WooCommerce, convertir `assets/` y las plantillas de `includes/layout.php` en un tema hijo, importar los productos con el importador CSV de WooCommerce (columnas: nombre, slug, descripción, atributo Presentación, precio, stock) y las entradas del blog. El módulo de tickets puede empaquetarse como plugin con su propia tabla. Nunca se modifican archivos del núcleo de WordPress.
