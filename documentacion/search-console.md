# Google Search Console

## 1. Estado
**Preparado; falta verificar la propiedad**, porque requiere el dominio público definitivo. No hay datos de clics, impresiones, CTR ni posición todavía, y no se inventaron.

## 2. Verificación de propiedad
Hay dos opciones:

- **Dominio (recomendada):** agrega el registro TXT que indica Search Console en el DNS del dominio.
- **Prefijo de URL (etiqueta HTML):** copia el valor de `content` de la meta `google-site-verification` y guárdalo en `GSC_VERIFICATION` (`config/config.local.php` o `CH_GSC_VERIFICATION`). `includes/layout.php` la imprime en todas las páginas.

## 3. Envío del sitemap
1. Search Console → Sitemaps → escribe `sitemap.xml` → Enviar.
2. El sitemap es dinámico (`sitemap.php`): incluye automáticamente cada producto, categoría y artículo nuevo con su `lastmod`, sin regenerar archivos.
3. `robots.txt` también declara el sitemap. Actualiza el dominio al publicar.

## 4. Indexación e inspección de URLs
- Usa **Inspección de URLs** con `/`, `/tienda/`, un producto y un artículo, y luego **Solicitar indexación**.
- En **Páginas**, revisa que las excluidas sean solo las privadas (`noindex` o bloqueadas por robots.txt: cuenta, carrito, checkout, admin, API).
- En **Mejoras**, revisa *Fragmentos de productos*, *Rutas de navegación* y *Videos*: el sitio ya publica `Product`, `BreadcrumbList` y `VideoObject`.

## 5. Métricas a seguir (Rendimiento → Resultados de búsqueda)

| Métrica | Uso |
|---|---|
| Clics | Tráfico orgánico real |
| Impresiones | Visibilidad por consulta |
| CTR | Si una página tiene muchas impresiones y CTR bajo, mejorar su title y description |
| Posición promedio | Seguimiento de las palabras clave de `estrategia-seo.md` |

Revisión sugerida: semanal durante el primer mes y luego mensual. Los hallazgos se registran como mejoras (fuente "Search Console") en el panel.

## 6. Lista de verificación
- [ ] Dominio publicado con https
- [ ] `SITE_URL` actualizado
- [ ] Propiedad verificada
- [ ] Sitemap enviado y en estado "Correcto"
- [ ] Inicio, tienda y productos inspeccionados e indexados
- [ ] Search Console vinculado con GA4
