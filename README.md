# CAFÉ HUASTECA · Tienda en línea de café artesanal

*"El auténtico sabor de nuestra tierra"* · Huejutla, Hidalgo

Proyecto académico de **Gestiones Tecnológicas Empresariales** · Ingeniería en Sistemas Computacionales · Instituto Tecnológico de Huejutla.

Plataforma de comercio electrónico hecha con **HTML5, CSS3 y JavaScript puro** y un backend en **PHP 8 + MySQL**, sin frameworks de frontend. Incluye catálogo, carrito, checkout, cuentas, blog administrable, mesa de ayuda ITIL, panel de administración, SEO/SEM, analítica, CI/CD y monitoreo.

## Instalación rápida (XAMPP)

1. Coloca la carpeta en `C:\xampp\htdocs\cafe-huasteca` y enciende **Apache** y **MySQL**.
2. Importa la base de datos (vuelve a crear las tablas):
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\cafe_huasteca.sql
   ```
3. Abre **http://localhost/cafe-huasteca/**.
4. Panel: **http://localhost/cafe-huasteca/admin/** · `admin@cafehuasteca.mx` / `Huasteca#2026` (cámbiala antes de publicar).
5. Cupones demostrativos: `BIENVENIDA10` (10 %) y `DEGUSTA50` ($50 en compras desde $500).

**Con Docker:** `cp .env.example .env` (define las contraseñas) y `docker compose up -d --build` → http://localhost:8080

## Configuración pendiente (datos externos)
Copia `config/config.local.example.php` como `config/config.local.php` y completa lo que tengas:

| Falta | Clave |
|---|---|
| Dominio público | `SITE_URL` (y la línea `Sitemap:` en `robots.txt`) |
| ID de Google Analytics 4 | `GA4_ID` |
| Verificación de Search Console | `GSC_VERIFICATION` |
| WhatsApp Business y redes oficiales | `WHATSAPP`, `FACEBOOK_URL`, `INSTAGRAM_URL`, `TIKTOK_URL` |
| Enlace de videollamadas | `VIDEOCALL_URL` |
| Email marketing (Brevo) | `BREVO_API_KEY`, `BREVO_LIST_ID` |
| Servidor de correo | `MAIL_ENABLED`, `MAIL_FROM` (mientras tanto, los correos van a `logs/mail.log`) |
| Pasarelas de pago: Mercado Pago, PayPal, tarjeta (Stripe) | `MP_ACCESS_TOKEN`, `PAYPAL_CLIENT_ID`/`PAYPAL_SECRET`, `STRIPE_SECRET_KEY`. Sin llaves funcionan en **modo simulado** (sin cobros). Ver [pasarelas-de-pago.md](documentacion/pasarelas-de-pago.md) |
| Datos bancarios para transferencia | `BANK_INFO` |
| Servidor de despliegue | Secretos `DEPLOY_*` en GitHub |

## Pruebas
```powershell
C:\xampp\php\php.exe tests\unit.php          # 18 pruebas
C:\xampp\php\php.exe tests\integration.php   # 81 pruebas de punta a punta
node tools\check-seo.js                      # SEO de todas las URL del sitemap
```

## Documentación (`documentacion/`)

| Módulo | Documentos |
|---|---|
| General | [manual-tecnico](documentacion/manual-tecnico.md) · [arquitectura-del-sistema](documentacion/arquitectura-del-sistema.md) · [guia-despliegue](documentacion/guia-despliegue.md) · [pasarelas-de-pago](documentacion/pasarelas-de-pago.md) |
| Entregable 3 | [reporte-analitica-sem](documentacion/reporte-analitica-sem.md) (plantilla para llenar con datos reales) |
| 1. Marketing digital SEO/SEM | [estrategia-seo](documentacion/estrategia-seo.md) · [campana-sem](documentacion/campana-sem.md) |
| 2. Productividad y gestión web | [configuracion-analytics](documentacion/configuracion-analytics.md) · [search-console](documentacion/search-console.md) |
| 3. Infraestructura y DevOps | [documentacion-devops](documentacion/documentacion-devops.md) · [pipeline-cicd](documentacion/pipeline-cicd.md) · [CONTRIBUTING](CONTRIBUTING.md) |
| 4. Gestión de servicios (ITIL) | [catalogo-servicios-itil](documentacion/catalogo-servicios-itil.md) · [mesa-de-ayuda](documentacion/mesa-de-ayuda.md) · [mejora-continua](documentacion/mejora-continua.md) |

Gestión ágil (Scrum) de la versión anterior: `docs/PRODUCT_BACKLOG.md`, `docs/SPRINT_1.md`, plantillas en `.github/`.

## WordPress / WooCommerce
El proyecto original no usaba WordPress. Para no hacer una migración destructiva, se implementaron funciones equivalentes en PHP + MySQL. La tabla de equivalencias y los pasos para migrar a un tema de WordPress con WooCommerce están en [arquitectura-del-sistema.md §7](documentacion/arquitectura-del-sistema.md).

## Aviso
Los productos, precios, cupones, costos de envío, testimonios e imágenes son **demostrativos**. Las políticas legales son modelos que deben revisarse con asesoría legal. No se inventaron certificaciones, premios, datos de productores ni métricas.
