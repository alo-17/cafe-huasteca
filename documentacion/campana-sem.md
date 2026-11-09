# Campaña SEM simulada · "Café Huasteca – Compra Café Artesanal"

> **Simulación académica.** No se creó ninguna campaña real ni se generaron gastos. Las cifras de CPC, CTR, tasa de conversión y ticket promedio son **supuestos** para practicar los cálculos, no resultados medidos.

## 1. Configuración de la campaña

| Parámetro | Valor |
|---|---|
| Nombre | Café Huasteca – Compra Café Artesanal |
| Tipo | Red de Búsqueda de Google Ads (sin Display) |
| Objetivo | Ventas (conversión = evento `purchase` de GA4 importado a Google Ads) |
| Presupuesto simulado | $3,000 MXN al mes (≈ $100 diarios) |
| Estrategia de puja | CPC manual al inicio. Cambio a "Maximizar conversiones" al acumular 30 conversiones |
| Ubicación | Hidalgo (prioridad: Huejutla y Pachuca), CDMX, Estado de México, Puebla, Veracruz, Querétaro |
| Idioma | Español |
| Dispositivos | Todos; ajuste de +15 % en celular (se revisa con datos reales) |
| Horario | Todo el día; revisar a las 2 semanas con el informe de horas |

## 2. Grupos de anuncios y palabras clave

| Grupo | Palabras clave (concordancia) | Página de destino |
|---|---|---|
| 1. Café artesanal | [comprar café artesanal] exacta · "café artesanal" frase · "café artesanal 250 gramos" frase | `/tienda/` |
| 2. Café de Huejutla | [café de huejutla] exacta · "café de la huasteca" frase · "café huasteco" frase | `/` |
| 3. Café tostado | "café tostado mexicano" frase · "café tostado artesanal" frase · [café de tueste medio] exacta | `/tueste/medio/` |
| 4. Comprar café online | "comprar café en línea" frase · "café a domicilio" frase · [comprar café molido] exacta | `/tienda/` |

**Palabras clave negativas (nivel campaña):** gratis, empleo, maquinaria industrial, curso gratuito. Se recomienda agregar también: vacante, receta, franquicia, soluble, instantáneo.

## 3. Anuncios de ejemplo (anuncio de búsqueda responsivo)

| Elemento | Texto | Caracteres (máx.) |
|---|---|---|
| Título 1 | Café Artesanal de Huejutla | 26 (30) |
| Título 2 | El Sabor de la Huasteca | 23 (30) |
| Título 3 | Compra Café Huasteca | 20 (30) |
| Descripción 1 | Descubre nuestro café artesanal tostado en lotes pequeños. | 58 (90) |
| Descripción 2 | Elige tu tueste favorito y disfruta una experiencia diferente. | 62 (90) |

La descripción solicitada tiene 119 caracteres y Google Ads admite 90 por descripción, por eso se dividió en dos sin cambiar el mensaje.

**Ruta visible:** `cafehuasteca.mx/cafes/artesanal`
**Recursos:** enlaces de sitio (Tueste claro, Tueste medio, Tueste oscuro, Paquete degustación), textos destacados (Tostado en lotes pequeños, Envíos a todo México) y recurso de mensaje para WhatsApp Business.
**URL final con UTM:** `https://www.cafehuasteca.mx/tienda/?utm_source=google&utm_medium=cpc&utm_campaign=compra-cafe-artesanal&utm_content={adgroupid}&utm_term={keyword}`

## 4. Segmentación y audiencias

| Tipo | Configuración |
|---|---|
| Afinidad | Amantes del café, gastronomía y cocina, compradores de productos locales |
| En el mercado | Café y té, alimentos gourmet, regalos |
| Datos propios (remarketing) | Visitantes de páginas de producto sin compra (7–30 días) y suscriptores del boletín (lista exportada desde `/admin/` → Marketing) |
| Exclusiones | Compradores de los últimos 30 días |

Las audiencias se agregan en modo **observación** para medir sin restringir el alcance.

## 5. Proyección simulada por grupo

Fórmulas: Clics = Costo ÷ CPC · Impresiones = Clics ÷ CTR · CPM = Costo ÷ Impresiones × 1,000 · Conversiones = Clics × Tasa · CPA = Costo ÷ Conversiones · Ingresos = Conversiones × Ticket · ROAS = Ingresos ÷ Costo.

Ticket promedio supuesto: **$300 MXN**.

| Grupo | Presupuesto | CPC sup. | Clics | CTR sup. | Impresiones | CPM | Conv. sup. | Conversiones | CPA | Ingresos | ROAS |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Café artesanal | $1,050 | $4.50 | 233 | 4.0 % | 5,825 | $180 | 2.5 % | 5.8 | $181 | $1,740 | 1.66 |
| Café de Huejutla | $600 | $3.00 | 200 | 6.0 % | 3,333 | $180 | 3.5 % | 7.0 | $86 | $2,100 | 3.50 |
| Café tostado | $600 | $4.00 | 150 | 3.5 % | 4,286 | $140 | 2.0 % | 3.0 | $200 | $900 | 1.50 |
| Comprar café online | $750 | $5.50 | 136 | 3.0 % | 4,533 | $165 | 3.0 % | 4.1 | $183 | $1,230 | 1.64 |
| **Total** | **$3,000** | **$4.17** | **719** | **4.0 %** | **17,977** | **$167** | **2.8 %** | **19.9** | **$151** | **$5,970** | **1.99** |

**Lectura:** con estos supuestos, el grupo de marca regional ("Café de Huejutla") tiene el mejor ROAS porque la búsqueda es muy específica y la competencia es menor. "Café tostado" sería el primero en optimizarse o pausarse si los datos reales lo confirman.

## 6. Medición
- Conversión principal: `purchase` (GA4 → Google Ads). Secundarias: `begin_checkout`, `add_to_cart`, `generate_lead` (ticket), `sign_up` (boletín).
- KPIs semanales: CTR, CPC, CPM, tasa de conversión, CPA, ROAS y nivel de calidad.
- Optimización semanal: revisar el informe de términos de búsqueda, agregar negativas, pausar palabras con CPA mayor a $250 y probar variantes de títulos.
- Los resultados reales se registran en `/admin/` → Mejora continua (fuente "Conversiones").
