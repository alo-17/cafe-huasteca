/* Confirmación de pedido: evento purchase de GA4 (solo con venta firme) y reintento de pago en línea. */
(function () {
  'use strict';
  const { $, $$, api, track, store } = window.CH;
  const box = $('#orderConfirm'); if (!box) return;

  const last = store.get('ch_last_purchase', null);
  if (box.dataset.purchase === '1' && last && last.folio === box.dataset.folio) {
    track('purchase', { transaction_id: last.folio, currency: 'MXN', value: +box.dataset.total, shipping: +box.dataset.ship, coupon: last.cupon || undefined, items: last.items });
    store.set('ch_last_purchase', null);
  }

  $$('[data-pay]').forEach(b => b.addEventListener('click', async () => {
    const m = $('#payAgain [data-msg]');
    $$('[data-pay]').forEach(x => x.disabled = true);
    b.textContent = 'Abriendo pago seguro…';
    try {
      const r = await api('pagar.php', { method: 'POST', body: { folio: box.dataset.folio, metodo: b.dataset.pay } });
      track('add_payment_info', { currency: 'MXN', value: +box.dataset.total, payment_type: b.dataset.pay });
      location.href = r.redirect;
    } catch (e) {
      m.textContent = e.message; m.className = 'form-msg err';
      $$('[data-pay]').forEach(x => x.disabled = false); b.textContent = 'Intentar de nuevo';
    }
  }));
})();
