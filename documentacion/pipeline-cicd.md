# Pipeline CI/CD · `.github/workflows/ci.yml`

## Disparadores
- `push` a `main`, `develop` y `feature/**`.
- `pull_request` hacia `main` o `develop`.
- Concurrencia por rama: un push nuevo cancela la ejecución anterior.

## Etapas

```
lint ──► unit ──► integration ──┐
   └──► security ───────────────┴──► build (main/develop) ──► deploy-staging (develop)
                                                         └──► deploy-production (main, con aprobación)
```

| # | Job | Requisito del módulo | Qué hace |
|---|---|---|---|
| 1-2 | `lint` | Validación de PHP y de sintaxis | `php -l` a todos los PHP, `node --check` a todos los JS, PHPCS PSR-12 (informativo) y hadolint al Dockerfile |
| 3 | `unit` | Pruebas básicas | `php tests/unit.php` |
| 4 | `integration` | Pruebas de integración | Levanta Apache + PHP + MariaDB con `docker compose up --wait`, verifica `/health` y ejecuta `tests/integration.php` (82 casos) y `tools/check-seo.js` |
| 5 | `security` | Revisión de código | gitleaks (secretos), Trivy (vulnerabilidades y configuración) y CodeQL (JavaScript) |
| 6 | `build` | Preparación del despliegue | Construye la imagen y la publica en GHCR con etiqueta de rama y SHA |
| 7 | `deploy-staging` / `deploy-production` | Despliegue automatizado | `scripts/deploy.sh` por SSH + rsync, solo si el entorno tiene `DEPLOY_HOST`; si no, termina con un aviso |

## Separación de entornos

| Entorno | Rama | Protección | Configuración |
|---|---|---|---|
| Desarrollo | `feature/*` (local en XAMPP) | — | `config/config.php` |
| Pruebas | `develop` | Entorno GitHub `staging` | Secretos del entorno + `APP_ENV=testing` en el servidor |
| Producción | `main` | Entorno `production` con revisores obligatorios | Secretos del entorno + `config.local.php` en el servidor |

Los secretos nunca están en el repositorio. En CI, las contraseñas de la base de prueba se generan con `github.run_id`.

## Qué falta para activar el despliegue
1. Instalar Git y publicar el repositorio (ver `documentacion-devops.md` §4).
2. Contratar un servidor o hosting con SSH, Apache, PHP 8.2 y MySQL.
3. Crear los secretos `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY` y `DEPLOY_PATH` en cada entorno, y la variable `PUBLIC_URL`.
4. En el servidor: crear `config/config.local.php` e importar `database/cafe_huasteca.sql` una sola vez.

## Estado de verificación
El workflow **no se ha ejecutado en GitHub** porque aún no existe el repositorio. Sus pasos se verificaron localmente:
- Sintaxis: PHP y JS sin errores.
- Unitarias: 29/29.
- Integración: 82/82.
- SEO: 33 URL sin problemas.

Docker no está instalado en el equipo, así que la construcción de la imagen y `docker compose` se validarán en la primera ejecución en GitHub Actions.
