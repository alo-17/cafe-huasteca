# Mesa de ayuda (sistema de tickets)

## 1. Para el cliente (`/mesa-de-ayuda/`)
- **Registrar** un *incidente* (algo falló) o una *solicitud* (información, mayoreo, asesoría).
- **Campos:** nombre, correo, categoría, prioridad, folio de pedido (opcional), asunto (mínimo 5 caracteres) y descripción (mínimo 15).
- **Al registrar** recibe un **número de seguimiento** (`TK-26-00001`) y un **código de acceso** de 8 caracteres, que se muestra una sola vez y también llega por correo.
- **Consultar** el estado con folio + correo + código, o desde *Mi cuenta → Mis tickets* si tiene sesión.
- **Responder** con más información (si el ticket estaba *Pendiente* o *Resuelto*, vuelve a *En proceso*).
- **Confirmar el cierre** cuando el ticket está *Resuelto*.

**Categorías:** Problemas con pedidos · Problemas con pagos · Problemas con productos · Problemas de acceso · Devoluciones · Consultas generales · Problemas técnicos.

**Estados:** Abierto · En proceso · Pendiente (esperando al cliente) · Resuelto · Cerrado.

**Prioridades:** Baja · Media · Alta · Crítica.

## 2. Para el administrador (`/admin/` → Mesa de ayuda)
- Lista ordenada por estado y prioridad, con filtros por estado, prioridad y categoría.
- Al atender un ticket puede reclasificar la categoría, cambiar la prioridad, asignarlo a un agente, cambiar el estado, registrar el diagnóstico (interno) y la solución (visible para el cliente), y responder.
- Ve toda la conversación y el **historial** (quién hizo qué y cuándo).
- Cada cambio de estado o respuesta envía un correo al cliente (o se guarda en `logs/mail.log` si el correo no está configurado).

## 3. Flujo ITIL implementado

| Etapa | Cómo ocurre en el sistema | Registro en `ticket_historial` |
|---|---|---|
| 1. Registro | El cliente envía el formulario; se crean el folio y el código | `registro` |
| 2. Clasificación | Categoría elegida por el cliente; el agente puede reclasificar | `clasificacion` |
| 3. Priorización | Prioridad inicial del cliente; el agente la confirma o ajusta (matriz impacto × urgencia) | `priorizacion` |
| 4. Asignación | El agente escribe "Asignado a" | `asignacion` |
| 5. Diagnóstico | Diagnóstico interno; estados *En proceso* / *Pendiente* | `diagnostico` |
| 6. Resolución | Estado *Resuelto*; **la solución es obligatoria** (validado en el servidor) | `resolucion` |
| 7. Cierre | El cliente confirma, o el agente cierra | `cierre` |

En la vista del cliente, el flujo se muestra como una línea de 7 pasos que se marcan conforme avanza el ticket.

## 4. Protección de la información
- Un ticket solo se muestra a: (a) su dueño con sesión, (b) quien presenta folio + correo + código correctos, (c) un administrador.
- El código de acceso se guarda como hash SHA-256; nadie puede leerlo en la base de datos.
- Las respuestas de "no encontrado" son idénticas exista o no el folio, para no revelar información.
- Límites anti-abuso: 5 tickets por hora y 20 intentos de consulta por sesión.
- Se recuerda al cliente que no escriba contraseñas ni datos de tarjeta.
- El diagnóstico interno y el agente asignado no se muestran al cliente; solo ve "Asignado a un agente".

## 5. Pruebas automatizadas que lo validan (`tests/integration.php`)
- Creación con folio y código, y validación de campos.
- Un tercero sin código no puede ver el ticket; un código incorrecto se rechaza.
- Con folio + correo + código sí puede consultarlo.
- Historial inicial con registro, clasificación y priorización.
- El administrador no puede marcarlo *Resuelto* sin solución; asigna, diagnostica, resuelve y responde.
- El cliente ve el estado y la respuesta y confirma el cierre.

## 6. Métricas
- Tickets por estado: `/metrics` (`cafe_tickets{estado=…}`) y panel.
- Tiempo promedio de resolución: panel → Resumen.
- Las categorías más frecuentes alimentan el registro de mejora continua.
