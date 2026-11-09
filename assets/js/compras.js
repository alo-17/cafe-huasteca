/* Mis compras: "Volver a comprar" agrega al carrito los cafés de una compra anterior (precio y existencias de hoy). */
(function () {
  'use strict';
  const { Cart, toast, openDrawer } = window.CH;
  document.addEventListener('click', e => {
    const b = e.target.closest('[data-rebuy]'); if (!b) return;
    let items = [];
    try { items = JSON.parse(b.dataset.rebuy); } catch (err) { /* datos inválidos */ }
    if (!items.length) { toast('Estos cafés ya no tienen existencias', 'err'); return; }
    items.forEach(({ q, ...it }) => Cart.add(it, q));
    toast(items.length === 1 ? `${items[0].name} agregado al carrito` : `${items.length} cafés agregados al carrito`);
    openDrawer(true);
  });
})();
