# Pasarelas de pago · Mercado Pago, PayPal y tarjeta de crédito/débito

## 1. Métodos disponibles en el checkout

| Método | Proveedor | Cómo paga el cliente | Estado sin llaves |
|---|---|---|---|
| Mercado Pago | Mercado Pago Checkout Pro | Cuenta de Mercado Pago, tarjeta, OXXO o SPEI en la página de Mercado Pago | Simulado (solo en desarrollo) |
| PayPal | PayPal Orders v2 | Cuenta PayPal o tarjeta a través de PayPal | Simulado (solo en desarrollo) |
| Tarjeta de crédito o débito | Stripe Checkout | Visa, Mastercard o American Express en la página segura de Stripe | Simulado (solo en desarrollo) |
| Transferencia bancaria | — | Datos bancarios con el folio | Siempre disponible |
| Pago contra entrega | — | Al recoger en Huejutla | Siempre disponible |

**Los datos de tarjeta nunca pasan por el servidor de Café Huasteca.** El cliente paga en la página del proveedor; el sitio solo recibe el resultado y el número de referencia (PCI DSS: SAQ A).

## 2. Flujo

```
Checkout ─► api/pedidos.php: crea el pedido (pendiente de pago) y aparta existencias
        ─► includes/payments.php pay_create(): crea preferencia / orden / sesión en el proveedor
        ─► el navegador va a la página segura del proveedor
        ─► el cliente regresa a /pago/<metodo>/?folio=…  (pago.php)
        ─► pay_verify(): CONSULTA la API del proveedor y compara folio, monto y moneda (MXN)
        ─► pedido "Pagado" + historial + correo  →  /pedido/<folio>/?pago=aprobado
Webhooks (api/webhook.php): Mercado Pago y Stripe confirman el pago aunque el cliente cierre el navegador.
```

Si el pago se **rechaza o se cancela**, el pedido queda apartado. En la confirmación aparecen botones para reintentar o cambiar a otro método (`api/pagar.php`). Si nunca se paga, el administrador puede cancelar el pedido y las piezas vuelven al inventario.

## 3. Configuración (en `config/config.local.php` o variables `CH_*`)

| Clave | Dónde se obtiene |
|---|---|
| `MP_ACCESS_TOKEN` | Mercado Pago Developers → Tus integraciones → Credenciales de prueba → *Access Token* (`TEST-…`) |
| `PAYPAL_CLIENT_ID`, `PAYPAL_SECRET`, `PAYPAL_MODE=sandbox` | developer.paypal.com → Apps & Credentials → Sandbox |
| `STRIPE_SECRET_KEY` | dashboard.stripe.com → modo de prueba → Developers → API keys (`sk_test_…`) |
| `STRIPE_WEBHOOK_SECRET` | Stripe → Developers → Webhooks → endpoint `https://TU-DOMINIO/api/webhook.php?proveedor=stripe`, evento `checkout.session.completed` |
| `PAYMENTS_SIMULATE` | `true` = muestra un simulador para los métodos sin llaves. **Se ignora en producción.** |

Mercado Pago configura su webhook automáticamente (`notification_url`) cuando `SITE_URL` usa https.

## 4. Pruebas sin cobrar dinero
- **Modo simulado** (sin cuentas): elige cualquier método en línea y aparece "Simulador de pago" con los botones Aprobar y Rechazar.
- **Sandbox real:**
  - Mercado Pago: usa las tarjetas y usuarios de prueba del panel de desarrolladores.
  - PayPal: usa las cuentas *Personal (buyer)* que crea el sandbox.
  - Stripe: usa la tarjeta de prueba `4242 4242 4242 4242`, cualquier fecha futura y cualquier CVC.
- Pasar a producción: cambia a las llaves de producción, `PAYPAL_MODE=live`, `APP_ENV=production` y usa https.

## 5. Seguridad aplicada
- El monto se toma de la base de datos, nunca del navegador.
- Un pago solo se aprueba después de consultarlo en la API del proveedor (o, en Stripe, de validar la firma HMAC del webhook), comparando folio, monto y moneda.
- Aprobar es idempotente: un webhook y el regreso del cliente no duplican el pago.
- Cada intento queda en la tabla `pagos` (proveedor, referencia, estado, monto), sin datos sensibles.
- Claves de idempotencia en las peticiones a las pasarelas.
- Las URL de regreso no revelan pedidos ajenos: sin sesión válida, envían al seguimiento por folio + correo.
- El simulador exige un token de un solo uso ligado a la sesión y no existe en producción.

## 6. Verificación realizada (9/nov/2026)
- **Pruebas de integración:** 15 casos de pago (los 3 métodos aprobados, rechazo, reintento con cambio de método, acceso ajeno, token inválido, URL de regreso falsa y webhook sin configurar).
- **Conexión real con las 3 APIs usando llaves inválidas:**
  - Mercado Pago respondió HTTP 403.
  - Stripe respondió HTTP 401.
  - PayPal rechazó el token OAuth.
  - En los tres casos el sistema mostró un mensaje amable al cliente y registró el detalle técnico.
- **Navegador:** checkout → simulador de Mercado Pago → aprobación → "Pago recibido", sin errores de JavaScript.
- **Pendiente:** un cobro de prueba en el sandbox real requiere las llaves de prueba de cada cuenta.
