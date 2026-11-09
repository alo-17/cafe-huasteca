# Guía de despliegue (publicar Café Huasteca en internet)

Requisitos del servidor:
- PHP 8.1 o superior con `pdo_mysql`, `mbstring` y `curl`.
- MySQL 8 o MariaDB 10.4 o superior.
- Apache con `mod_rewrite` (lectura de `.htaccess`).
- **https** (los hostings actuales lo incluyen gratis con Let's Encrypt).

## Opción A · Hosting compartido con cPanel o hPanel (recomendada para el proyecto)
Funciona en hostings de pago (p. ej. Hostinger) y en gratuitos con PHP + MySQL (p. ej. InfinityFree). En los gratuitos algunas funciones pueden estar limitadas, como el envío de correo o las conexiones salientes que usan las pasarelas.

1. **Arma el paquete** en tu computadora:
   ```powershell
   powershell -ExecutionPolicy Bypass -File scripts\package.ps1
   ```
   Se crea `dist\cafe-huasteca-AAAA-MM-DD.zip`, sin pruebas, documentación, credenciales ni bitácoras.
2. **Crea la base de datos** en el panel (MySQL Databases): una base, un usuario con contraseña segura y todos los privilegios sobre esa base.
3. **Importa** `database/cafe_huasteca.sql` con phpMyAdmin del hosting → Importar. *(El script incluye `CREATE DATABASE cafe_huasteca` y `USE`: si tu hosting asigna otro nombre de base, como `u123_cafe`, borra esas dos líneas antes de importar.)*
4. **Sube el ZIP** con el Administrador de archivos a `public_html/` (o a una subcarpeta) y descomprímelo ahí.
5. **Crea `config/config.local.php`** (copia de `config.local.example.php`):
   ```php
   return [
     'APP_ENV' => 'production',
     'SITE_URL' => 'https://tu-dominio.com',       // sin barra final
     'DB_HOST' => 'localhost', 'DB_NAME' => 'u123_cafe', 'DB_USER' => 'u123_app', 'DB_PASS' => '••••',
     'PAYMENTS_SIMULATE' => false,
     // GA4_ID, WHATSAPP, redes, llaves de pago… cuando las tengas
   ];
   ```
6. **Edita `robots.txt`** y cambia el dominio de la línea `Sitemap:`.
7. **Verifica:**
   - `https://tu-dominio.com/health` → `"status":"ok"`
   - `https://tu-dominio.com/sitemap.xml` → lista de URL con tu dominio
   - Haz una compra de prueba (transferencia) y abre `/admin/`.
8. **Cambia la contraseña del administrador** en `/cuenta/` → Perfil.
9. **Programa el respaldo diario** en el panel (Cron Jobs): `php /home/USUARIO/public_html/scripts/backup.php /home/USUARIO/respaldos`

## Opción B · VPS o nube con Docker
```bash
git clone https://github.com/USUARIO/cafe-huasteca.git && cd cafe-huasteca
cp .env.example .env    # define DB_PASS, DB_ROOT_PASS, SITE_URL=https://…, APP_ENV=production
docker compose up -d --build
```
Coloca un proxy con https delante (Caddy o Nginx con Let's Encrypt) apuntando al puerto 8080.

## Despliegue automático desde GitHub (CI/CD)
En GitHub → Settings → Environments → `production` (y `staging`), agrega:
- Secretos: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY` y `DEPLOY_PATH`.
- Variable: `PUBLIC_URL`.

Cada push a `main` ejecuta las pruebas y, si pasan, publica con `scripts/deploy.sh`, que respalda la base, sincroniza con rsync y verifica. Requiere un hosting con acceso SSH.

## Después de publicar
1. **Google Search Console:** verifica la propiedad (`GSC_VERIFICATION`) y envía `sitemap.xml`.
2. **Google Analytics 4:** pon `GA4_ID` y revisa "Tiempo real".
3. **Monitor de disponibilidad:** crea un monitor HTTP gratuito (p. ej. UptimeRobot) a `https://tu-dominio.com/health` cada 5 minutos.
4. **Pasarelas de pago:** pon las llaves de prueba, haz un pago con tarjeta de prueba y después cambia a las de producción (`pasarelas-de-pago.md`).
5. Llena el reporte `reporte-analitica-sem.md` después de 1 o 2 semanas.

## ¿Por qué no usar un túnel (ngrok o Cloudflare Tunnel) desde XAMPP?
Un túnel hacia `localhost:80` publica **todo** XAMPP: tus otros proyectos y **phpMyAdmin con el usuario root sin contraseña**. XAMPP solo permite phpMyAdmin a "local", y el túnel hace que las visitas externas parezcan locales. Si necesitas una demostración rápida, usa un hosting real (opción A) o un contenedor aislado (opción B).
