# Configuración de Google Analytics 4

## 1. Estado
La integración está **preparada, pero no activa**: falta el identificador de medición real, que debe proporcionar el administrador. Mientras `GA4_ID` esté vacío no se carga ningún script de Google. En `localhost` los eventos se muestran en la consola del navegador (`[GA4] …`) para poder probarlos.

## 2. Activación
1. En analytics.google.com crea la propiedad "Café Huasteca" y un flujo de datos web con el dominio definitivo.
2. Copia el **ID de medición** (`G-XXXXXXXXXX`).
3. Guárdalo en `config/config.local.php` (`'GA4_ID' => 'G-…'`) o en la variable `CH_GA4_ID`.
4. Recarga el sitio y revisa en GA4 → Informes → Tiempo real.

`assets/js/core.js` carga `gtag.js` solo si el ID tiene el formato correcto y configura `anonymize_ip`. La CSP ya permite `googletagmanager.com` y `google-analytics.com`.

## 3. Eventos de comercio electrónico implementados

| Evento | Cuándo se envía | Archivo |
|---|---|---|
| `view_item_list` | Al cargar el catálogo (inicio, tienda, tuestes) | catalogo.js |
| `search` | Al buscar en el catálogo (más de 2 letras) | catalogo.js |
| `view_item` | Al abrir la página de un producto | producto.js |
| `add_to_cart` | Al agregar desde una tarjeta o desde el detalle | core.js |
| `remove_from_cart` | Al quitar del carrito | core.js |
| `view_cart` | Al abrir `/carrito/` | carrito.js |
| `begin_checkout` | Primera interacción con el formulario de checkout | carrito.js |
| `purchase` | En la confirmación del pedido, una sola vez por folio (`transaction_id` = folio) | pedido.js |
| `sign_up` | Registro de cuenta o suscripción al boletín | cuenta.js, core.js |
| `generate_lead` | Registro de un ticket en la mesa de ayuda | ayuda.js |
| `contact_whatsapp` | Clic en WhatsApp Business (sección Contacto) | core.js |

Los eventos de comercio llevan `currency: MXN`, `value` y `items` (`item_id`, `item_name`, `item_variant` = presentación, `price` y `quantity`).

## 4. Métricas que se analizarán

| Métrica | Informe de GA4 |
|---|---|
| Usuarios, sesiones, visitas (vistas) | Informes → Adquisición / Interacción |
| Fuentes de tráfico | Adquisición de tráfico (canal predeterminado, fuente/medio, campañas UTM) |
| Dispositivos | Tecnología → Plataforma / categoría de dispositivo |
| Tiempo de interacción | Interacción → Tiempo de interacción promedio |
| Productos consultados | Monetización → Compras de comercio electrónico (vistas de artículo) |
| Agregados al carrito, inicio de checkout y compras | Monetización + Exploración de embudo: `view_item → add_to_cart → begin_checkout → purchase` |

## 5. Configuración recomendada en GA4
- Marcar `purchase` y `generate_lead` como **eventos clave** (conversiones).
- Conservación de datos: 14 meses.
- Excluir el tráfico interno (filtro por IP de la oficina).
- Vincular con Google Ads (campaña SEM) y con Search Console.
- Crear una exploración de embudo con los 4 pasos de compra.

## 6. Privacidad
El aviso de privacidad (`/legal/privacidad/`) informa el uso de estadísticas. Si se requiere consentimiento previo, `core.js` puede condicionar la carga de `gtag` a un banner de cookies (pendiente: decisión del responsable del sitio).

> **No se inventaron resultados.** Este documento no incluye cifras de Analytics porque la propiedad aún no existe. Cuando haya datos, regístralos en `mejora-continua.md` y en el panel (Mejora continua).
