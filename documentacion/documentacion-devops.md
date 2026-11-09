# Documentación DevOps · Café Huasteca

## 1. Arquitectura y tecnologías

| Componente | Tecnología | Versión probada |
|---|---|---|
| Frontend | HTML5, CSS3, JavaScript puro (sin frameworks) | — |
| Backend | PHP | 8.2.12 |
| Base de datos | MariaDB / MySQL | MariaDB 10.4.32 (XAMPP); 10.11 en Docker |
| Servidor web | Apache 2.4 + mod_rewrite | XAMPP / imagen `php:8.2-apache` |
| Contenedores | Docker + Docker Compose | Dockerfile y `docker-compose.yml` |
| CI/CD | GitHub Actions | `.github/workflows/ci.yml` |
| Monitoreo | `/health`, `/metrics` (Prometheus), RUM propio, Grafana | Prometheus 2.55, Grafana 11.3 |
| Herramientas | Node.js (validador SEO), PHP-GD (imágenes) | Node 24 |

Detalle de capas: ver `arquitectura-del-sistema.md`.

## 2. Instalación
- **XAMPP (desarrollo):** ver `manual-tecnico.md`, sección 2.
- **Docker:**
  ```bash
  cp .env.example .env        # define DB_PASS y DB_ROOT_PASS
  docker compose up -d --build
  # tienda: http://localhost:8080  · admin: /admin/
  ```
  La base se crea sola al primer arranque con `database/cafe_huasteca.sql`.

## 3. Configuración por entorno
Variables `CH_*` (prioridad), luego `config/config.local.php` y al final los valores por defecto de `config/config.php`. `APP_ENV` puede ser `development`, `testing` o `production`. En producción se ocultan los errores, la recuperación de contraseña no muestra el enlace en pantalla y la cookie de sesión se marca `Secure` en https.

## 4. Git y GitHub
- Ramas: `main` (producción), `develop` (pruebas), `feature/*`, `hotfix/*`. Ver `CONTRIBUTING.md`.
- Commits convencionales en español.
- `.gitignore` excluye `.env`, `config/config.local.php`, `logs/`, `respaldos/` y `observability/metrics_token`.
- `.pre-commit-config.yaml` (gitleaks, hadolint) evita subir secretos.
- **Estado actual (9/nov/2026):** repositorio local creado con Git 2.56 y el historial en ramas:
  - `main`: 10 commits iniciales por módulo, más los merges de `develop`.
  - `develop`: recibe las ramas `feature/*` con `merge --no-ff`.
  - `feature/pasarelas-de-pago` y `feature/entregables-y-despliegue`: desarrollo real de funcionalidades, integradas a `develop` y luego a `main`.
- **Falta publicarlo en GitHub** (requiere la cuenta del responsable). Crea un repositorio vacío y ejecuta:
  ```powershell
  git remote add origin https://github.com/USUARIO/cafe-huasteca.git
  git push -u origin main develop feature/pasarelas-de-pago feature/entregables-y-despliegue
  ```
  Con el primer push, GitHub Actions ejecuta el pipeline (`pipeline-cicd.md`).
- En GitHub: proteger `main` y `develop`, crear los entornos `staging` y `production` (con revisores obligatorios en producción) y sus secretos `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY` y `DEPLOY_PATH`, más la variable `PUBLIC_URL`.

## 5. CI/CD
Ver `pipeline-cicd.md`.

## 6. Pruebas

| Tipo | Comando | Qué valida | Resultado local (9/nov/2026) |
|---|---|---|---|
| Unitarias | `php tests/unit.php` | Utilidades, sanitización XSS, rutas, catálogos ITIL, rastreador de envío | 28/28 correctas |
| Integración | `php tests/integration.php [URL]` | SEO, cabeceras de seguridad, CSRF, carrito, cupones, existencias, registro, checkout, privacidad de pedidos y tickets, Mis compras, flujo ITIL completo, panel admin, cancelación con devolución de stock y métricas | 87/87 correctas |
| SEO | `node tools/check-seo.js [URL]` | Las 33 URL del sitemap | 0 problemas |
| Sintaxis | `php -l`, `node --check` | Todos los PHP y JS | Sin errores |

Durante las pruebas se detectaron y corrigieron 2 defectos:
1. Apache convertía el código 419 (CSRF) en 500; se cambió a 403.
2. Un caso de prueba de "correo duplicado" usaba un nombre inválido; se corrigió la prueba.

## 7. Despliegue
- **Automatizado:** `scripts/deploy.sh` (lo invoca GitHub Actions). Respalda la base, sincroniza con `rsync` sin tocar `config.local.php` ni `logs/` y verifica. Se omite con aviso si no hay servidor configurado.
- **Manual en hosting compartido:** subir los archivos por FTP/SFTP excepto `tests/`, `documentacion/` y `.github/`, crear `config/config.local.php`, importar el SQL en phpMyAdmin y verificar `/health`.
- **Contenedor:** la imagen se publica en `ghcr.io/<usuario>/cafe-huasteca:<rama>` y `:<sha>`.

## 8. Monitoreo

| Señal | Fuente | Dónde se ve |
|---|---|---|
| Disponibilidad | `GET /health` (200 o 503, estado de BD, espacio en disco) | Docker HEALTHCHECK, CI, monitor externo (p. ej. UptimeRobot) |
| Tiempo de respuesta del servidor | `logs/requests.log` (una línea JSON por petición) | `/metrics`: `cafe_http_response_ms{quantile="0.5|0.95"}` |
| Errores HTTP | Mismo log, por clase de estado | `cafe_http_requests_last_hour{status=…}` |
| Errores PHP | `logs/php-error.log` | `cafe_php_errors_last_hour` |
| Tiempo de carga real | Navigation Timing desde los navegadores → `api/rum.php` → tabla `metricas_rum` | `cafe_rum_page_load_ms`, `cafe_rum_ttfb_ms` y KPI en `/admin/` |
| Recursos del servidor | Memoria, disco y carga | `cafe_memory_peak_bytes`, `cafe_disk_free_bytes`, `cafe_load_avg_1m` |
| Negocio | Pedidos por estado, tickets por estado, stock bajo | `cafe_orders`, `cafe_tickets`, `cafe_low_stock_variants` |

**Prometheus y Grafana:** guarda el token en `observability/metrics_token` y en `.env` (`METRICS_TOKEN`), luego ejecuta `docker compose --profile observability up -d`. En Grafana agrega la fuente `http://prometheus:9090`.

### Mediciones reales (entorno local XAMPP, 9/nov/2026)

| Medición | Resultado |
|---|---|
| Respuesta del servidor p50 / p95 (última hora, 240 peticiones) | 9.3 ms / 38.6 ms |
| Respuesta medida desde cliente (promedio de 10 peticiones): `/`, `/tienda/`, producto, `/blog/`, `/sitemap.xml` | 125, 64, 61, 50 y 49 ms |
| Latencia de MySQL (`SELECT 1`) | 15.7 ms |
| Errores 5xx y errores PHP en la última hora | 0 y 0 |
| Memoria pico por petición | 0.73 MB |
| Peso del HTML del inicio | 47.6 KB |
| CSS / JS total sin comprimir | 37 KB / 62 KB |

*Son mediciones de un equipo local, no de producción.* Las de producción deben tomarse del servidor real y de RUM.

## 9. Respaldos
- `php scripts/backup.php [carpeta]` genera `cafe_huasteca-AAAA-MM-DD-HHMM.sql.gz` con `mysqldump --single-transaction` y conserva los 14 más recientes. Probado: respaldo de 8.9 KB.
- Programación sugerida: diaria (Programador de tareas de Windows o `cron`: `0 3 * * * php /ruta/scripts/backup.php /ruta/respaldos`).
- `deploy.sh` respalda antes de cada despliegue.
- Restaurar: `gunzip -c respaldo.sql.gz | mysql -u USUARIO -p cafe_huasteca`.
- Guarda una copia fuera del servidor (almacenamiento externo). La carpeta `respaldos/` está bloqueada por web y fuera de Git.
