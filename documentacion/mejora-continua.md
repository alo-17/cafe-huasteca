# Mejora continua (ciclo PDCA)

El registro de mejoras vive en la base de datos (tabla `mejoras`) y se administra en `/admin/` → **Mejora continua**. Cada mejora tiene: **problema, fuente, propuesta, responsable, fecha, acción, resultado** y **fase PDCA**.

## 1. Ciclo

| Fase | Qué se hace | Fuentes de información en este proyecto |
|---|---|---|
| **Planificar** | Detectar un problema con datos y proponer una mejora con una meta medible | GA4 (embudo de compra, fuentes), Search Console (CTR, posición), `/metrics` (rendimiento, disponibilidad, errores 5xx y PHP), RUM (tiempo de carga real), tickets (categorías frecuentes, tiempo de resolución), opiniones del sitio y reseñas, conversiones (pedidos) |
| **Hacer** | Implementar en una rama `feature/*`, con PR y CI en verde | GitHub (PR, Actions) |
| **Verificar** | Comparar el indicador antes y después (mismo periodo de tiempo) | Las mismas fuentes de Planificar |
| **Actuar** | Si funcionó, estandarizar (documentar y conservar); si no, ajustar o revertir y volver a Planificar | Este registro |

## 2. Indicadores sugeridos

| Indicador | Fuente | Meta inicial (propuesta) |
|---|---|---|
| Tasa de conversión (pedidos ÷ sesiones) | GA4 | Establecer línea base el primer mes |
| Abandono del checkout (`begin_checkout` sin `purchase`) | GA4 (embudo) | Reducir respecto a la línea base |
| CTR orgánico | Search Console | ≥ 3 % en páginas de producto |
| Tiempo de carga real en móvil (p. promedio) | RUM / `cafe_rum_page_load_ms` | < 2.5 s |
| Disponibilidad mensual | Monitor externo de `/health` | ≥ 99.5 % |
| Errores 5xx por hora | `/metrics` | 0 |
| Tiempo promedio de resolución de tickets | Panel | Dentro del objetivo por prioridad |
| Calificación promedio del sitio | Opiniones | ≥ 4.5 / 5 |

## 3. Registro de mejoras (estado al 9 de noviembre de 2026)

| # | Problema | Fuente | Propuesta | Responsable | Fecha | Acción | Resultado | Fase |
|---|---|---|---|---|---|---|---|---|
| 1 | El catálogo, las cuentas y los pedidos solo se guardaban en el navegador de cada visitante | Revisión técnica | Migrar los datos a MySQL con una API en PHP | Equipo de desarrollo | 2026-11-09 | Base `cafe_huasteca` y API (productos, cuentas, pedidos, tickets) | Datos centralizados; pendiente medir conversiones con GA4 | Verificar |
| 2 | Los pedidos por WhatsApp no dejaban folio ni historial | Revisión del proceso de venta | Checkout con folio, historial de estados y seguimiento | Equipo de desarrollo | 2026-11-09 | Checkout y página de seguimiento implementados | Pendiente medir la tasa de pedidos completados | Hacer |
| 3 | No había un canal formal para reportar problemas | Gestión de servicios (ITIL) | Mesa de ayuda con tickets, prioridad, estados e historial | Atención al cliente | 2026-11-09 | Mesa de ayuda publicada | Pendiente medir el tiempo promedio de resolución | Hacer |
| 4 | El código CSRF 419 se convertía en error 500 en Apache | Pruebas de integración | Usar 403 | Equipo de desarrollo | 2026-11-09 | Corregido en `includes/bootstrap.php` | 56/56 pruebas correctas | Actuar |

Las cuatro filas vienen precargadas en la base de datos y se editan desde el panel.

## 4. Revisión periódica
- **Semanal:** tickets abiertos, errores 5xx/PHP, stock bajo (panel → Resumen).
- **Mensual:** indicadores de la sección 2, actualización del registro y priorización de la siguiente mejora (Product Backlog en `docs/PRODUCT_BACKLOG.md`).

> No se registraron resultados de Analytics ni de Search Console porque esas propiedades aún no están activas. Cuando haya datos reales, regístralos en la columna Resultado.
