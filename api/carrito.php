<?php
// Calcula el carrito con precios, existencias, cupón y envío del servidor.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/shop.php';
if (api_boot() !== 'POST') json_err('Método no permitido', 405);
$in = input();
json_out(price_cart(is_array($in['items'] ?? null) ? $in['items'] : [], (string)($in['cupon'] ?? ''), (string)($in['envio'] ?? '')));
