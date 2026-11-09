# Manual técnico · Café Huasteca

## 1. Requisitos

- PHP 8.1 o superior (probado con 8.2.12) con `pdo_mysql`, `mbstring` y `curl`. `gd` solo se necesita para `tools/make_media.php`.
- MySQL 8 o MariaDB 10.4 o superior (probado con MariaDB 10.4.32 de XAMPP).
- Apache 2.4 con `mod_rewrite` y `AllowOverride All` (XAMPP lo trae activado).
- Node.js 18 o superior (solo para `tools/check-seo.js`).

## 2. Instalación en XAMPP (Windows)

1. Copia la carpeta en `C:\xampp\htdocs\cafe-huasteca`.
2. En el XAMPP Control Panel enciende **Apache** y **MySQL**.
3. Importa la base de datos:
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\cafe_huasteca.sql
   ```
   También puedes hacerlo en phpMyAdmin → Importar. **El script vuelve a crear las tablas y borra los datos existentes.**
4. Abre `http://localhost/cafe-huasteca/`.
5. Panel: `http://localhost/cafe-huasteca/admin/` con `admin@cafehuasteca.mx` / `Huasteca#2026`. **Cambia la contraseña** en Mi cuenta → Perfil antes de publicar.

## 3. Configuración

Todo se configura en `config/config.php` (valores por defecto). Hay dos formas de sobrescribirlo:

- `config/config.local.php` (copia de `config.local.example.php`, ignorado por Git), o
- variables de entorno con prefijo `CH_` (p. ej. `CH_DB_PASS`).

| Clave | Para qué | Qué falta proporcionar |
|---|---|---|
| `SITE_URL` | Canonical, Open Graph, sitemap | Dominio definitivo (https) |
| `DB_*` | Conexión MySQL | Usuario y contraseña del servidor |
| `GA4_ID` | Google Analytics 4 | ID `G-XXXXXXXXXX` del administrador |
| `GSC_VERIFICATION` | Search Console (meta de verificación) | Código de verificación |
| `WHATSAPP` | Botón flotante, contacto y compartir | Número de WhatsApp Business con lada |
| `FACEBOOK_URL`, `INSTAGRAM_URL`, `TIKTOK_URL` | Pie de página y `sameAs` en schema | Enlaces oficiales (no se inventaron) |
| `VIDEOCALL_URL` | Botón "Agendar videollamada" | Enlace de Calendly, Google Meet o Zoom |
| `BREVO_API_KEY`, `BREVO_LIST_ID` | Sincronizar suscriptores | Cuenta de Brevo |
| `MAIL_ENABLED`, `MAIL_FROM` | Correos de pedidos, tickets y recuperación | Servidor SMTP/sendmail. Mientras sea `false`, los correos se escriben en `logs/mail.log` |
| `MP_ACCESS_TOKEN` | Pago con Mercado Pago | Credenciales de prueba o de producción de Mercado Pago |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_MODE` | Pago con PayPal | App de PayPal Developer (sandbox o live) |
| `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET` | Pago con tarjeta de crédito o débito | Cuenta de Stripe. Ver `pasarelas-de-pago.md` |
| `PAYMENTS_SIMULATE` | Simulador de pagos para demostraciones sin cobro | Nada (se ignora en producción) |
| `BANK_INFO` | Datos de transferencia en la confirmación | CLABE y banco |
| `METRICS_TOKEN` | Acceso a `/metrics` fuera de localhost | Token largo aleatorio |

**En subcarpeta o en raíz:** la ruta base se detecta sola (`/cafe-huasteca/` en XAMPP, `/` en un dominio). Si el hosting no la detecta bien, define `BASE_PATH`.

## 4. Estructura de carpetas

```
api/            API JSON (auth, carrito, pedidos, tickets, admin, …)
assets/css      main.css (diseño completo)
assets/js       core, catalogo, producto, carrito, cuenta, ayuda, admin, pedido
assets/img      favicon
config/         configuración (config.local.php no se versiona)
database/       cafe_huasteca.sql
documentacion/  entregables académicos
images/         productos WebP e ilustraciones SVG
includes/       bootstrap, layout, data, shop, orders, metodos, catalog-filters
logs/           requests.log, php-error.log, mail.log (no se versiona)
scripts/        deploy.sh, backup.php, git-init.ps1
tests/          unit.php, integration.php
tools/          check-seo.js, make_media.php
```

## 5. Funcionalidades y dónde están

| Función | Página / API |
|---|---|
| Catálogo con buscador, filtros (tueste, precio, presentación, disponibilidad) y orden (popularidad, precio, nombre) | `/`, `/tienda/`, `/tueste/<claro|medio|oscuro>/` · `assets/js/catalogo.js` |
| Detalle con galería, presentaciones, cantidad, disponibilidad, Agregar, Comprar ahora, relacionados y opiniones | `/cafes/<slug>/` |
| Carrito: cantidades, eliminar, subtotal, cupones, envíos, total | `/carrito/` · `api/carrito.php` |
| Checkout con resumen y confirmación | `/checkout/` → `/pedido/<folio>/` |
| Cuentas: registro, inicio de sesión, recuperación, perfil, historial y seguimiento | `/cuenta/`, `/recuperar/`, `/seguimiento/` |
| Mis compras: historial agrupado por fecha, filtros (en curso, entregadas, canceladas), búsqueda por café o folio, estado y llegada estimada, mini progreso, Ver compra, Opinar y Volver a comprar (precio y existencias actuales) | `/mis-compras/` (`mis-compras.php`, `purchase_card()` en `includes/orders.php`, `assets/js/compras.js`); requiere sesión |
| Rastreador de envío: Compra confirmada → En preparación → En camino (o Listo para recoger) → Entregado, con fecha estimada en días hábiles (`ENVIO_DIAS`), aviso "Demorado", panel lateral "Detalle del envío" con fechas y notas, paquetería y guía copiable | `includes/orders.php` (`order_track`, `order_tracker`) · se muestra en `/pedido/`, `/seguimiento/` y `/cuenta/`. El administrador avanza el estado y asigna paquetería y guía en `/admin/` → Pedidos (migración `database/migraciones/2026-11-09-seguimiento-de-envio.sql`) |
| Blog administrable | `/blog/`, `/blog/<slug>/`, `/blog/categoria/<cat>/` |
| Catálogo de servicios y mesa de ayuda ITIL | `/servicios/`, `/mesa-de-ayuda/` |
| Panel de administración | `/admin/` (pedidos, productos e inventario, cupones y envíos, tickets, blog, clientes, marketing, mejora continua) |
| Legales | `/legal/privacidad|terminos|envios|devoluciones|pagos/` |

## 6. Seguridad implementada

- **Consultas seguras:** PDO con sentencias preparadas y `EMULATE_PREPARES=false`.
- **CSRF:** token por sesión en `<body data-csrf>`, enviado en `X-CSRF-Token`. Toda petición distinta de GET sin token válido recibe 403. Es el equivalente a los nonces de WordPress.
- **Sesión:** cookie `HttpOnly`, `SameSite=Lax` y `Secure` en https; se regenera el ID al iniciar sesión.
- **Contraseñas:** `password_hash` (bcrypt) y rehash automático. Mínimo 8 caracteres con letras y números. Máximo 5 intentos fallidos en 15 minutos.
- **Recuperación:** token aleatorio de 256 bits; se guarda solo su SHA-256, expira en 1 hora y es de un solo uso. La respuesta no revela si el correo existe.
- **Permisos:** las API de administración exigen `rol = admin`. Los pedidos y tickets solo los ve su dueño (sesión, cuenta, o folio + correo + código). Las respuestas no revelan si un folio existe.
- **Validación y sanitización:** en el servidor con `clean()`, `valid_email()`, listas blancas de enums y rangos. La salida se escapa con `e()`. El HTML del blog pasa por `safe_html()`, que elimina scripts, `on*=` y `javascript:`.
- **Precios:** el servidor ignora el precio que manda el navegador.
- **Cabeceras:** Content-Security-Policy, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy y HSTS en https.
- **Datos bancarios:** no se almacenan.
- **Archivos internos:** `.htaccess` bloquea `includes/`, `config/`, `database/`, `logs/`, `respaldos/`, `tests/` y extensiones sensibles.

## 7. Imágenes

- Productos: `images/<slug>.webp` y `images/<slug>-detalle.webp` (600×600, menos de 20 KB). Son ilustraciones demostrativas generadas con `php tools/make_media.php`; **reemplázalas por fotografías reales** con el mismo nombre (WebP, menos de 200 KB).
- Ilustraciones de secciones y blog: `images/ilustraciones/*.svg` (vectoriales, ligeras).
- Todas las `<img>` llevan `alt`, `title`, `width/height` y `loading="lazy"` cuando no están en el primer pantallazo.

## 8. Pruebas

```powershell
C:\xampp\php\php.exe tests\unit.php              # 28 pruebas sin BD
C:\xampp\php\php.exe tests\integration.php       # 87 pruebas de punta a punta (requiere Apache+MySQL)
node tools\check-seo.js                          # rastrea las 33 URL del sitemap
```

## 9. Versión estática anterior

La versión estática anterior (`index.html`, `app.js`, `styles.css`, `build.js`, `data/`, páginas estáticas en `cafes/` y `tueste/`, `sitemap.xml` estático, `nginx.conf` y `tools/make_media.py`) se eliminó con autorización del responsable el 9/nov/2026. Las URL antiguas siguen funcionando: `/index.html` redirige a `/`, y `/cafes/<slug>/` y `/tueste/<tueste>/` las genera PHP.
