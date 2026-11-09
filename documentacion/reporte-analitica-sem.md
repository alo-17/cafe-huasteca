# Reporte de Analítica, Search Console y Campaña SEM · Café Huasteca

> **Entregable 3.** Las secciones marcadas con ✏️ se llenan con datos reales después de 1 o 2 semanas con el sitio publicado y Google Analytics activo. **No inventes cifras.** Si un dato aún no existe, escribe "Sin datos suficientes" y explica el motivo.

## 0. Datos generales

| Campo | Valor |
|---|---|
| URL pública | ✏️ https://… |
| Periodo analizado | ✏️ del __/__/2026 al __/__/2026 |
| ID de GA4 | ✏️ G-… |
| Propiedad de Search Console | ✏️ dominio o prefijo de URL |
| Responsable | ✏️ |
| Fecha del reporte | ✏️ |

## 1. Google Analytics 4

**Cómo obtener los datos:** GA4 → Informes → selecciona el periodo (arriba a la derecha). Toma una captura de cada informe y pégala debajo de su tabla.

### 1.1 Tráfico general ✏️
| Métrica | Valor | Dónde está |
|---|---|---|
| Usuarios activos | | Informes → Resumen de informes |
| Usuarios nuevos | | Adquisición → Resumen |
| Sesiones | | Adquisición → Adquisición de tráfico |
| Vistas (páginas vistas) | | Interacción → Páginas y pantallas |
| Tiempo de interacción promedio | | Interacción → Resumen |
| Porcentaje de interacción | | Adquisición de tráfico (columna "Tasa de interacción") |

### 1.2 Fuentes de tráfico ✏️
| Canal (agrupación predeterminada) | Sesiones | % | Conversiones (purchase) |
|---|---|---|---|
| Organic Search | | | |
| Direct | | | |
| Organic Social | | | |
| Paid Search (si hubo campaña) | | | |
| Referral | | | |

### 1.3 Dispositivos ✏️
| Categoría | Usuarios | % |
|---|---|---|
| Móvil | | |
| Escritorio | | |
| Tableta | | |

### 1.4 Páginas y productos más vistos ✏️
| # | Página / producto | Vistas | Agregados al carrito |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

### 1.5 Embudo de compra ✏️
GA4 → Explorar → **Exploración de embudo** con los pasos `view_item → add_to_cart → begin_checkout → purchase` (los eventos ya están programados en el sitio).

| Paso | Usuarios | Tasa respecto al paso anterior | Abandono |
|---|---|---|---|
| view_item (ver producto) | | — | |
| add_to_cart (agregar al carrito) | | % | % |
| begin_checkout (iniciar pago) | | % | % |
| purchase (compra) | | % | % |

**Tasa de conversión global** = compras ÷ sesiones = ✏️ ___ %

### 1.6 Otros eventos ✏️
| Evento | Conteo | Interpretación |
|---|---|---|
| search (búsquedas en el sitio) | | ¿Qué buscan? (Informes → Interacción → Eventos → search → término) |
| sign_up (registro o boletín) | | |
| generate_lead (tickets de la mesa de ayuda) | | |
| contact_whatsapp | | |

## 2. Google Search Console

**Cómo obtener los datos:** Search Console → Rendimiento → Resultados de búsqueda → activa las 4 métricas.

### 2.1 Rendimiento ✏️
| Métrica | Valor |
|---|---|
| Clics totales | |
| Impresiones totales | |
| CTR promedio | |
| Posición promedio | |

### 2.2 Consultas principales ✏️
| Consulta | Clics | Impresiones | CTR | Posición | ¿Era palabra clave objetivo? |
|---|---|---|---|---|---|
| | | | | | |

Palabras clave objetivo (ver `estrategia-seo.md`): café artesanal de Huejutla, café de la Huasteca Hidalguense, comprar café artesanal, café tostado artesanal, café de especialidad, café de tueste medio, café mexicano.

### 2.3 Indexación ✏️
| Concepto | Valor |
|---|---|
| Estado del sitemap (`sitemap.xml`) | ✏️ Correcto / con errores · URLs descubiertas: ___ |
| Páginas indexadas | |
| Páginas no indexadas (motivo principal) | |
| Mejoras detectadas (Productos, Rutas de navegación, Videos) | |

## 3. Métricas DevOps (rendimiento y disponibilidad)

**Cómo obtener los datos:**
- `/metrics` del servidor (o Grafana), con el token.
- Panel → Resumen ("Carga real promedio").
- Monitor externo de `/health`, por ejemplo UptimeRobot.

| Métrica | Línea base local (9/nov/2026) | Producción ✏️ | Meta |
|---|---|---|---|
| Disponibilidad del periodo | — | ___ % | ≥ 99.5 % |
| Respuesta del servidor p50 / p95 | 9.3 / 38.6 ms | ___ / ___ ms | p95 < 500 ms |
| Tiempo de carga real promedio (RUM): móvil / escritorio | — | ___ / ___ ms | < 2,500 ms en móvil |
| Errores HTTP 5xx | 0 | ___ | 0 |
| Errores PHP | 0 | ___ | 0 |
| Latencia de la base de datos | 15.7 ms | ___ ms | < 50 ms |

## 4. Campaña SEM (propuesta)
El detalle completo está en `campana-sem.md`. Resumen:

| Concepto | Propuesta (simulada) |
|---|---|
| Campaña | Café Huasteca – Compra Café Artesanal (Red de Búsqueda) |
| Presupuesto | $3,000 MXN/mes (simulado, sin gasto real) |
| Grupos de anuncios | Café artesanal · Café de Huejutla · Café tostado · Comprar café online |
| Pricing | CPC manual (CPC promedio supuesto $4.17); CPM de referencia $167 |
| Proyección | 719 clics · 17,977 impresiones · CTR 4.0 % · 19.9 conversiones · CPA $151 · ROAS 1.99 |
| Medición | Evento `purchase` de GA4 importado a Google Ads y URLs con UTM |

### 4.1 Orgánico (real) frente a pagado (simulado) ✏️
| Métrica | Orgánico (Search Console / GA4) | SEM (proyección) |
|---|---|---|
| Clics | | 719 |
| CTR | | 4.0 % |
| Conversiones | | 19.9 |
| Costo | $0 | $3,000 |

**Conclusión:** ✏️ ¿Conviene invertir en SEM según el tráfico orgánico real? ¿Qué grupo de anuncios se lanzaría primero?

## 5. Hallazgos y propuestas de mejora (PDCA) ✏️
Regístralas también en `/admin/` → Mejora continua.

| # | Hallazgo (dato real) | Fuente | Propuesta | Responsable | Fecha | Indicador para verificar |
|---|---|---|---|---|---|---|
| 1 | Ej.: 70 % abandona entre `add_to_cart` y `begin_checkout` | GA4 embudo | Mostrar el costo de envío desde la ficha del producto | | | Tasa add_to_cart → begin_checkout |
| 2 | Ej.: "café de olla" tiene muchas impresiones y CTR < 1 % | Search Console | Reescribir el title y la meta description de la página | | | CTR de esa consulta |
| 3 | Ej.: carga móvil promedio de 3.4 s | RUM / métricas | Optimizar imágenes del inicio | | | `cafe_rum_page_load_ms{device="movil"}` |

## 6. Conclusiones ✏️
1. 
2. 
3. 

## Anexos (capturas) ✏️
- [ ] GA4: Resumen de informes
- [ ] GA4: Adquisición de tráfico
- [ ] GA4: Exploración de embudo
- [ ] GA4: Tiempo real con el evento `purchase` (prueba)
- [ ] Search Console: Rendimiento
- [ ] Search Console: Sitemaps (estado "Correcto")
- [ ] Search Console: Inspección de URL de un producto ("La URL está en Google")
- [ ] Grafana o `/metrics`
- [ ] GitHub Actions: ejecución del pipeline en verde
