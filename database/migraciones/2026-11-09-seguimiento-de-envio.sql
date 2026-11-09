-- Seguimiento de envío: paquetería que lleva el pedido (se muestra al cliente junto con la guía).
-- Uso en una instalación existente:  mysql -u root cafe_huasteca < database/migraciones/2026-11-09-seguimiento-de-envio.sql
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS paqueteria VARCHAR(30) NULL AFTER guia;
