/* Detalle de producto: galería, presentaciones, cantidad, agregar/comprar ahora y opiniones. */
(function () {
  'use strict';
  const { $, $$, api, toast, money, Cart, track, gaItem, BASE } = window.CH;
  const box = $('#product'); if (!box) return;
  const d = box.dataset;

  $$('.gallery__thumbs button').forEach(b => b.addEventListener('click', () => {
    $('#gMain').src = b.dataset.src;
    $$('.gallery__thumbs button').forEach(x => x.setAttribute('aria-current', String(x === b)));
  }));

  const qty = $('#qty');
  const sel = () => $('#sizes input:checked');
  function update() {
    const s = sel();
    if (!s) { $('#pStock').textContent = 'Agotado'; $('#pStock').className = 'stock no'; return; }
    const st = +s.dataset.stock;
    $('#pPrice').textContent = money(s.dataset.price * Math.max(1, +qty.value || 1));
    $('#pStock').textContent = st > 5 ? 'Disponible' : `¡Quedan ${st} piezas!`;
    $('#pStock').className = 'stock ok';
    if (+qty.value > st) qty.value = st;
  }
  $('#sizes').addEventListener('change', update);
  $('#qMinus').addEventListener('click', () => { qty.value = Math.max(1, (+qty.value || 1) - 1); update(); });
  $('#qPlus').addEventListener('click', () => { qty.value = Math.min(+(sel()?.dataset.stock || 1), (+qty.value || 1) + 1); update(); });
  qty.addEventListener('input', update);
  update();

  function item() {
    const s = sel(); if (!s) return null;
    return { pid: +s.value, productId: +d.id, name: d.name, label: s.dataset.label, price: +s.dataset.price, img: d.img, slug: d.slug };
  }
  $('#addBtn').addEventListener('click', () => {
    const it = item(); if (!it) return;
    Cart.add(it, Math.max(1, +qty.value || 1));
    toast(`${it.name} (${it.label}) agregado al carrito`);
    window.CH.openDrawer(true);
  });
  $('#buyBtn').addEventListener('click', () => {
    const it = item(); if (!it) return;
    Cart.add(it, Math.max(1, +qty.value || 1));
    location.href = BASE + 'checkout/';
  });

  const first = item();
  if (first) track('view_item', { currency: 'MXN', value: first.price, items: [gaItem({ ...first, q: 1 })] });

  const rf = $('#reviewForm');
  if (rf) rf.addEventListener('submit', async e => {
    e.preventDefault();
    const m = $('[data-msg]', rf);
    const comentario = rf.comentario.value.trim();
    if (comentario.length < 5) { m.textContent = 'Escribe un comentario un poco más largo.'; m.className = 'form-msg err'; return; }
    try {
      await api('resenas.php', { method: 'POST', body: { producto_id: +d.id, calificacion: +rf.calificacion.value, comentario } });
      m.textContent = '¡Gracias! Tu opinión ya está publicada.'; m.className = 'form-msg ok';
      setTimeout(() => location.reload(), 900);
    } catch (err) { m.textContent = err.message; m.className = 'form-msg err'; }
  });
})();
