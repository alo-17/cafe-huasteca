/* Confirmación de pedido: envía el evento purchase de GA4 una sola vez por folio. */
(function () {
  'use strict';
  const { $, track, store } = window.CH;
  const box = $('#orderConfirm'); if (!box) return;
  const last = store.get('ch_last_purchase', null);
  if (last && last.folio === box.dataset.folio) {
    track('purchase', { transaction_id: last.folio, currency: 'MXN', value: +box.dataset.total, shipping: +box.dataset.ship, coupon: last.cupon || undefined, items: last.items });
    store.set('ch_last_purchase', null);
  }
})();
