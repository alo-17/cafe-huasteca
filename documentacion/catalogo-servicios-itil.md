# Catálogo de servicios (ITIL 4) · Café Huasteca

El catálogo público está en `/servicios/`. Describe qué servicios ofrece la empresa, en qué condiciones y por qué canales. Los niveles de servicio son **objetivos internos propuestos** que el negocio debe confirmar.

| Servicio | Descripción | Condiciones | Canales | Objetivo de nivel de servicio |
|---|---|---|---|---|
| Venta de café | Venta en línea de café artesanal en grano o molido, en 250 g, 500 g, 1 kg y paquetes | Sujeto a existencias; se prepara al confirmar el pago | Tienda en línea, WhatsApp Business | Folio inmediato al comprar |
| Atención al cliente | Dudas sobre productos, compras, envíos y pagos | Horario por definir (lunes a sábado) | Mesa de ayuda, WhatsApp, correo | Primera respuesta en 1 día hábil |
| Seguimiento de pedidos | Estado del pedido (pendiente de pago → entregado) y número de guía | Folio + correo, o sesión iniciada | `/seguimiento/`, Mi cuenta | Disponible 24/7 |
| Asesoría sobre productos | Recomendación de café y método de preparación | Sin costo | Guía interactiva, blog, mesa de ayuda (solicitud), videollamada | Respuesta en 1–2 días hábiles |
| Atención a distribuidores | Cotizaciones de mayoreo para cafeterías y tiendas | Volumen y precio por cotización | Mesa de ayuda (solicitud), videollamada | Cotización en 2 días hábiles |
| Gestión de devoluciones | Producto dañado, incorrecto o incompleto | Reporte en 7 días naturales con fotos | Mesa de ayuda (Devoluciones) | Diagnóstico en 2 días hábiles |
| Soporte de compras | Acceso a la cuenta, contraseña, pagos y errores técnicos | Nunca se piden contraseñas ni datos de tarjeta | Mesa de ayuda (Acceso, Pagos, Técnicos) | Prioridad alta: mismo día hábil |

## Matriz de prioridad
El cliente elige una prioridad inicial y el agente la confirma o ajusta (etapa de *priorización*) según impacto × urgencia:

| Impacto \ Urgencia | Alta | Media | Baja |
|---|---|---|---|
| **Alto** (no puede comprar, cobro incorrecto, datos expuestos) | Crítica | Alta | Media |
| **Medio** (afecta un pedido) | Alta | Media | Baja |
| **Bajo** (consulta, sugerencia) | Media | Baja | Baja |

Regla del sistema: una *solicitud* no puede registrarse como *crítica*; se ajusta a *alta*.

## Tiempos objetivo por prioridad (propuesta)

| Prioridad | Primera respuesta | Resolución |
|---|---|---|
| Crítica | 2 h hábiles | 1 día hábil |
| Alta | 4 h hábiles | 2 días hábiles |
| Media | 1 día hábil | 3 días hábiles |
| Baja | 2 días hábiles | 5 días hábiles |

El panel mide el **tiempo promedio de resolución real** (`resuelto_en − creado`) en `/admin/` → Resumen.

## Prácticas ITIL aplicadas
- **Gestión del catálogo de servicios:** página `/servicios/`.
- **Mesa de servicio:** `/mesa-de-ayuda/` como punto único de contacto.
- **Gestión de incidentes y de solicitudes:** tipo *incidente* o *solicitud* con flujo de 7 etapas (ver `mesa-de-ayuda.md`).
- **Gestión de niveles de servicio:** objetivos de esta tabla.
- **Mejora continua:** registro PDCA (ver `mejora-continua.md`).
- **Monitoreo y gestión de eventos:** `/health` y `/metrics` (ver `documentacion-devops.md`).
