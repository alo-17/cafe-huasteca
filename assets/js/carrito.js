/* Carrito y checkout. El servidor recalcula precios, existencias, cupón y envío en cada cambio. */
(function () {
  'use strict';
  const { $, $$, api, toast, money, esc, Cart, track, gaItem, BASE, store } = window.CH;
  const page = document.body.dataset.page;
  let state = { cupon: store.get('ch_coupon', ''), envio: store.get('ch_ship', ''), data: null };

  async function price() {
    if (!Cart.items.length) { render(null); return; }
    try {
      const d = await api('carrito.php', { method: 'POST', body: { items: Cart.items.map(i => ({ pid: i.pid, q: i.q })), cupon: state.cupon, envio: state.envio } });
      state.data = d;
      Cart.sync(d.lineas);
      if (d.cupon && !d.cupon.ok) { state.cupon = ''; store.set('ch_coupon', ''); }
      render(d);
    } catch (e) { toast(e.message, 'err'); }
  }

  function shipping(d) {
    const box = $('#shipOpts'); if (!box) return;
    box.innerHTML = d.envios.map(m => `<label><input type="radio" name="envio" value="${esc(m.clave)}" ${m.clave === d.envio ? 'checked' : ''}>
      <span>${esc(m.nombre)}<small>${esc(m.descripcion)}${m.gratis_desde !== null ? ` · Gratis desde ${money(m.gratis_desde)}` : ''}</small></span>
      <span class="price">${m.costo_final > 0 ? money(m.costo_final) : 'Gratis'}</span></label>`).join('');
  }

  function totals(d) {
    $('#sSub').textContent = money(d ? d.subtotal : 0);
    $('#sDisc').textContent = d && d.descuento ? '−' + money(d.descuento) : '$0';
    $('#sShip').textContent = d ? (d.envio_costo ? money(d.envio_costo) : 'Gratis') : '$0';
    $('#sTotal').textContent = money(d ? d.total : 0);
    const cm = $('#couponMsg');
    if (d && d.cupon) { cm.textContent = d.cupon.msg; cm.className = 'form-msg ' + (d.cupon.ok ? 'ok' : 'err'); }
    if (d && d.cupon && d.cupon.ok) $('#cupon').value = d.cupon.codigo;
  }

  function render(d) {
    const warn = $('#cartWarn');
    if (warn) warn.innerHTML = d && d.avisos.length ? d.avisos.map(a => `<p class="notice">${esc(a)}</p>`).join('') : '';
    if (page === 'carrito') {
      const rows = $('#cartRows');
      if (!d || !d.lineas.length) {
        rows.innerHTML = `<tr><td colspan="5"><p class="empty">Tu carrito está vacío. <a href="${BASE}tienda/">Ver cafés</a></p></td></tr>`;
        $('#goCheckout').setAttribute('aria-disabled', 'true'); $('#goCheckout').style.pointerEvents = 'none'; $('#goCheckout').style.opacity = .45;
      } else {
        rows.innerHTML = d.lineas.map(l => `<tr>
          <td class="prod-cell"><div class="prod"><img src="${esc(BASE + l.img)}" alt="${esc(l.name)}" width="64" height="64"><div><a href="${BASE}cafes/${esc(l.slug)}/">${esc(l.name)}</a><br><span class="muted small">${esc(l.label)}</span></div></div></td>
          <td>${money(l.price)}</td>
          <td><span class="qty"><button type="button" data-dq="${l.pid}" aria-label="Quitar uno">−</button><input aria-label="Cantidad" inputmode="numeric" value="${l.q}" data-qi="${l.pid}"><button type="button" data-iq="${l.pid}" aria-label="Agregar uno" ${l.q >= l.stock ? 'disabled' : ''}>+</button></span></td>
          <td><strong>${money(l.total)}</strong></td>
          <td><button type="button" class="linkbtn" data-rm="${l.pid}">Quitar</button></td></tr>`).join('');
      }
    }
    if (page === 'checkout') {
      $('#sumLines').innerHTML = d && d.lineas.length ? d.lineas.map(l => `<div class="line"><img src="${esc(BASE + l.img)}" alt="" width="64" height="64"><div><h3>${esc(l.name)}</h3><span class="muted">${esc(l.label)} × ${l.q}</span></div><strong>${money(l.total)}</strong></div>`).join('')
        : `<p class="empty">Tu carrito está vacío. <a href="${BASE}tienda/">Ver cafés</a></p>`;
      $('#placeOrder').disabled = !(d && d.lineas.length);
    }
    if (d) shipping(d);
    totals(d);
  }

  // Cantidades en la tabla del carrito
  const rows = $('#cartRows');
  if (rows) {
    rows.addEventListener('click', e => {
      const t = e.target.closest('button'); if (!t) return;
      const pid = +(t.dataset.dq || t.dataset.iq || t.dataset.rm || 0); const it = Cart.items.find(x => x.pid === pid); if (!it) return;
      if (t.dataset.rm) Cart.remove(pid); else if (t.dataset.dq) (it.q > 1 ? Cart.setQty(pid, it.q - 1) : Cart.remove(pid)); else Cart.setQty(pid, it.q + 1);
      price();
    });
    rows.addEventListener('change', e => { const pid = +e.target.dataset.qi; if (pid) { Cart.setQty(pid, parseInt(e.target.value, 10) || 1); price(); } });
  }
  document.addEventListener('change', e => {
    if (e.target.name === 'envio') { state.envio = e.target.value; store.set('ch_ship', state.envio); price(); }
  });
  const applyCoupon = e => { e && e.preventDefault(); state.cupon = $('#cupon').value.trim().toUpperCase(); store.set('ch_coupon', state.cupon); price(); };
  if ($('#couponForm')) $('#couponForm').addEventListener('submit', applyCoupon);
  if ($('#applyCoupon')) $('#applyCoupon').addEventListener('click', applyCoupon);
  if ($('#cupon')) $('#cupon').value = state.cupon;

  // Checkout
  const form = $('#checkoutForm');
  if (form) {
    let started = false;
    form.addEventListener('focusin', () => {
      if (started || !state.data) return; started = true;
      track('begin_checkout', { currency: 'MXN', value: state.data.total, coupon: state.cupon || undefined, items: Cart.items.map(gaItem) });
    });
    form.addEventListener('submit', async e => {
      e.preventDefault();
      const m = $('[data-msg]', form);
      const req = $$('[required]', form);
      let bad = null;
      req.forEach(f => { const ok = f.type === 'checkbox' ? f.checked : f.checkValidity() && f.value.trim() !== ''; f.classList.toggle('invalid', !ok); if (!ok && !bad) bad = f; });
      if (bad) { m.textContent = bad.type === 'checkbox' ? 'Debes aceptar los términos para continuar.' : 'Revisa los campos marcados.'; m.className = 'form-msg err'; bad.focus(); return; }
      const pago = form.pago.value, envio = (form.envio || {}).value || state.envio;
      if (pago === 'contra_entrega' && envio !== 'recoger') { m.textContent = 'El pago contra entrega solo está disponible al recoger en Huejutla.'; m.className = 'form-msg err'; return; }
      const btn = $('#placeOrder'); btn.disabled = true; btn.textContent = 'Procesando…';
      try {
        const r = await api('pedidos.php', { method: 'POST', body: {
          items: Cart.items.map(i => ({ pid: i.pid, q: i.q })), cupon: state.cupon, envio, pago,
          nombre: form.nombre.value, correo: form.correo.value, telefono: form.telefono.value, direccion: form.direccion.value,
          cp: form.cp.value, ciudad: form.ciudad.value, estado: form.estado.value, notas: form.notas.value } });
        store.set('ch_last_purchase', { folio: r.folio, total: r.total, cupon: state.cupon, items: Cart.items.map(gaItem) });
        Cart.clear(); store.set('ch_coupon', '');
        if (r.redirect) { btn.textContent = 'Redirigiendo al pago seguro…'; location.href = r.redirect; return; }
        location.href = BASE + 'pedido/' + encodeURIComponent(r.folio) + '/' + (r.aviso_pago ? '?pago=error' : '');
      } catch (err) {
        m.textContent = err.message; m.className = 'form-msg err'; btn.disabled = false; btn.textContent = 'Confirmar pedido';
        if (err.data && err.data.avisos) price();
      }
    });
  }

  if (page === 'carrito' && Cart.items.length) track('view_cart', { currency: 'MXN', value: Cart.subtotal(), items: Cart.items.map(gaItem) });
  price();
})();
