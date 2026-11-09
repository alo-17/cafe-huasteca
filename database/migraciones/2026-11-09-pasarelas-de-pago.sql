-- Migración para bases ya instaladas (no borra datos): agrega Mercado Pago, PayPal y tarjeta.
-- C:\xampp\mysql\bin\mysql.exe -u root cafe_huasteca < database\migraciones\2026-11-09-pasarelas-de-pago.sql
USE cafe_huasteca;
UPDATE pedidos SET metodo_pago = 'transferencia' WHERE metodo_pago = 'pasarela';
ALTER TABLE pedidos
  MODIFY metodo_pago ENUM('mercadopago','paypal','tarjeta','transferencia','contra_entrega') NOT NULL,
  ADD COLUMN pago_proveedor VARCHAR(20) NULL AFTER metodo_pago,
  ADD COLUMN pago_referencia VARCHAR(100) NULL AFTER pago_proveedor,
  ADD COLUMN pagado_en DATETIME NULL AFTER pago_referencia;
CREATE TABLE IF NOT EXISTS pagos (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id   INT NOT NULL,
  proveedor   VARCHAR(20) NOT NULL,
  referencia  VARCHAR(100) NULL,
  estado      VARCHAR(30) NOT NULL DEFAULT 'creado',
  monto       DECIMAL(10,2) NULL,
  moneda      CHAR(3) NOT NULL DEFAULT 'MXN',
  detalle     VARCHAR(255) NOT NULL DEFAULT '',
  creado      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  INDEX (referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
