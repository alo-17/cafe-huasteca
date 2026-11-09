# Convenciones de trabajo · Café Huasteca

## Ramas (Git Flow simplificado)

| Rama | Uso | Despliegue |
|---|---|---|
| `main` | Código en producción. Solo recibe merges desde `develop` o `hotfix/*` mediante Pull Request aprobado. | Producción (con aprobación del entorno `production`) |
| `develop` | Integración de lo terminado en el sprint. | Pruebas (`staging`) |
| `feature/<ticket>-<descripcion>` | Una funcionalidad. Sale de `develop` y vuelve por PR. Ej.: `feature/12-mesa-de-ayuda` | — (solo CI) |
| `hotfix/<descripcion>` | Corrección urgente. Sale de `main` y se fusiona en `main` y `develop`. | Producción |

Protege `main` y `develop` en GitHub: *Settings → Branches → Require a pull request* + *Require status checks (CI-CD)*.

## Commits (Conventional Commits, en español)

```
<tipo>(<alcance>): <descripción en imperativo>
```

Tipos: `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `ci`, `chore`, `perf`, `security`.

Ejemplos:

- `feat(checkout): agregar cupones de descuento`
- `fix(tickets): impedir consulta sin código de acceso`
- `docs(seo): documentar campaña SEM simulada`

## Pull Requests

1. Un PR por funcionalidad, enlazado a su issue (`Closes #12`).
2. CI en verde: sintaxis, pruebas unitarias, integración, SEO y seguridad.
3. Al menos una revisión aprobada.
4. Sin credenciales: usa `config/config.local.php` o variables de entorno. `gitleaks` bloquea el PR si detecta secretos.

## Antes de cada commit

```bash
php tests/unit.php
php tests/integration.php        # con XAMPP encendido
node tools/check-seo.js
```
