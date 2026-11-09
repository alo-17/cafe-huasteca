# Estrategia SEO · Café Huasteca

## 1. Objetivo
Posicionar la tienda en búsquedas con intención de compra de café artesanal de la Huasteca hidalguense, y atraer tráfico informativo con el blog.

## 2. Palabras clave

| Palabra clave | Intención | Página objetivo |
|---|---|---|
| café artesanal de Huejutla | Transaccional / local | `/` (H1) |
| café de la Huasteca Hidalguense | Informativa / marca regional | `/`, `/blog/la-cultura-del-cafe-en-la-huasteca/` |
| comprar café artesanal | Transaccional | `/tienda/` |
| café tostado artesanal | Transaccional / informativa | `/tienda/`, `/blog/el-proceso-del-tostado-artesanal/` |
| café de especialidad | Informativa | blog, fichas de producto |
| café de tueste medio | Transaccional | `/tueste/medio/` |
| café mexicano | Amplia | `/`, blog |

*No se inventaron volúmenes de búsqueda.* Antes de priorizar, valídalos con Google Keyword Planner o con los datos de consultas de Search Console.

## 3. SEO on-page implementado

| Elemento | Implementación |
|---|---|
| Title del inicio | `Café Huasteca \| Café Artesanal Tostado de Huejutla, Hidalgo` |
| Meta description | "Descubre Café Huasteca, café artesanal tostado en lotes pequeños. Compra café de la Huasteca hidalguense y disfruta su auténtico sabor." |
| H1 | "Café artesanal del corazón de Huejutla" (un solo H1 por página, validado por CI) |
| H2/H3 | Jerarquía por sección: catálogo, experiencia, historia, guía, blog, testimonios, boletín y contacto |
| URLs amigables | `/cafes/<slug>/`, `/tueste/<tueste>/`, `/blog/<slug>/`, `/blog/categoria/<cat>/`, `/servicios/`, `/mesa-de-ayuda/` |
| Slugs | Se generan desde el nombre, sin acentos (`slugify()`), y se pueden editar en el panel |
| Canonical | Absoluto en todas las páginas (`SITE_URL`) |
| Open Graph / Twitter | `og:title`, `og:description`, `og:image`, `og:type` (`product`/`article`) |
| Enlaces internos | Migas de pan, enlaces a categorías, productos relacionados, cafés recomendados en el blog, artículos relacionados y pie de página |
| Datos estructurados | `Store`, `WebSite` + `SearchAction`, `ItemList`, `VideoObject`, `Product` + `AggregateOffer` + `AggregateRating`, `BreadcrumbList`, `CollectionPage`, `Blog`, `BlogPosting` |
| SEO de productos | `meta_title` y `meta_description` editables por producto; si se dejan vacíos se generan automáticamente |
| SEO de categorías | Páginas por tueste con H1, descripción propia y `CollectionPage` |
| SEO del blog | Meta por artículo, `article:published_time`, autor, categoría y fecha visibles |

## 4. Indexación

- **robots.txt:** permite todo y excluye `/admin/`, `/api/`, `/cuenta/`, `/carrito/`, `/checkout/`, `/pedido/`, `/recuperar/`, `/health`, `/metrics` y las búsquedas internas (`?q=`). Declara el sitemap.
- **Sitemap XML dinámico** (`/sitemap.xml` → `sitemap.php`): se genera desde MySQL en cada petición con el inicio, la tienda, los 3 tuestes, los productos activos (con `image:image`), el blog, las categorías del blog, servicios, mesa de ayuda, seguimiento y páginas legales. Incluye `lastmod` real y la entrada de video.
- **Páginas privadas:** llevan `noindex` (cuenta, carrito, checkout, pedido, recuperar, admin, 404).

## 5. SEO multimedia

- Imágenes WebP de menos de 20 KB, con nombres descriptivos (`cafe-oscuro-de-montana.webp`).
- `alt` descriptivo y `title` en todas las imágenes (validado en CI), `width`/`height` para evitar saltos de diseño y `loading="lazy"` fuera del primer pantallazo.
- Ilustraciones SVG con `<title>` accesible.
- Video con `poster`, `preload="none"`, `title`, JSON-LD `VideoObject` y entrada `video:video` en el sitemap.

## 6. Validación automática
`node tools/check-seo.js [URL]` rastrea todas las URL del sitemap y falla si una página no responde 200 o si le falta title (máx. 70), description (máx. 160), un único H1, canonical absoluto, Open Graph, o `alt`/`title` en imágenes. También falla si hay títulos duplicados o páginas con `noindex` dentro del sitemap. Corre en CI en cada push.

**Resultado local (9/nov/2026):** 33 URL revisadas, 0 problemas, 0 avisos.

## 7. Pendientes que requieren datos externos
1. Definir el dominio y actualizar `SITE_URL` y la línea `Sitemap:` de `robots.txt`.
2. Verificar la propiedad en Search Console y enviar el sitemap (ver `search-console.md`).
3. Reemplazar las ilustraciones de producto por fotografías reales.
4. Dar de alta el Perfil de Empresa en Google (SEO local en Huejutla).
