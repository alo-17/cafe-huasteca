/* Catálogo: búsqueda, filtros y orden en el navegador sobre tarjetas renderizadas por PHP (SEO).
   También controla la guía de preparación (pestañas accesibles y calculadora). */
(function () {
  'use strict';
  const { $, $$, track } = window.CH;
  const grid = $('#pgrid');

  if (grid) {
    const cards = $$('.pcard', grid);
    const st = { q: '', roast: '', price: '', size: '', stock: '', sort: 'pop' };
    const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const p = new URLSearchParams(location.search);
    st.q = p.get('q') || ($('#fq') ? $('#fq').value : '');

    // Altura completa del catálogo: al filtrar se conserva para que la página no "brinque"
    let fullH = 0;
    const lockHeight = active => {
      if (active) { fullH = Math.max(fullH, grid.offsetHeight); grid.style.minHeight = fullH + 'px'; }
      else { grid.style.minHeight = ''; fullH = 0; }
    };
    function apply() {
      const q = norm(st.q.trim());
      lockHeight(!!(st.q.trim() || st.roast || st.price || st.size || st.stock));
      const [lo, hi] = st.price ? st.price.split('-').map(Number) : [0, Infinity];
      let shown = 0;
      cards.forEach(c => {
        const d = c.dataset;
        const ok = (!q || q.split(/\s+/).every(w => norm(d.name).includes(w)))
          && (!st.roast || d.roast === st.roast)
          && (!st.price || (+d.price >= lo && +d.price <= hi))
          && (!st.size || d.sizes.split(' ').includes(st.size))
          && (!st.stock || d.stock === '1');
        c.hidden = !ok; if (ok) shown++;
      });
      const by = {
        pop: (a, b) => b.dataset.pop - a.dataset.pop || a.dataset.order - b.dataset.order,
        'price-asc': (a, b) => a.dataset.price - b.dataset.price,
        'price-desc': (a, b) => b.dataset.price - a.dataset.price,
        name: (a, b) => a.querySelector('h3').textContent.localeCompare(b.querySelector('h3').textContent, 'es')
      }[st.sort];
      cards.slice().sort(by).forEach(c => grid.append(c));
      $('#pempty').hidden = shown > 0;
      const fc = $('#fcount'); if (fc) fc.textContent = `${shown} ${shown === 1 ? 'café' : 'cafés'} encontrados`;
    }

    const f = $('#filters');
    f.addEventListener('submit', e => e.preventDefault());
    $('#fq').addEventListener('input', e => {
      st.q = e.target.value; apply();   // el evento "search" de GA4 lo envía el buscador con sugerencias
    });
    f.addEventListener('submit', () => $('#fq').blur());
    $$('.chip', f).forEach(b => b.addEventListener('click', () => {
      st.roast = b.dataset.roast;
      $$('.chip', f).forEach(c => c.setAttribute('aria-pressed', String(c === b)));
      apply();
    }));
    [['#fprice', 'price'], ['#fsize', 'size'], ['#fstock', 'stock'], ['#fsort', 'sort']].forEach(([s, k]) => $(s).addEventListener('change', e => { st[k] = e.target.value; apply(); }));
    document.addEventListener('click', e => {
      if (!e.target.closest('[data-reset-filters]')) return;
      Object.assign(st, { q: '', roast: '', price: '', size: '', stock: '' });
      f.reset(); $('#fq').value = '';
      $$('.chip', f).forEach((c, i) => c.setAttribute('aria-pressed', String(i === 0)));
      apply();
    });
    // Si llega con ?q= (buscador superior) aplica de inmediato
    if (st.q) $('#fq').value = st.q;
    apply();
    track('view_item_list', { item_list_name: document.body.dataset.page || 'catalogo' });
  }

  /* ---------- Guía de preparación ---------- */
  const tabs = $$('.guide__tabs [role=tab]');
  if (tabs.length) {
    const select = t => {
      tabs.forEach(x => { const on = x === t; x.setAttribute('aria-selected', String(on)); x.tabIndex = on ? 0 : -1; $('#' + x.getAttribute('aria-controls')).hidden = !on; });
      t.focus();
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => select(t));
      t.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') select(tabs[(i + 1) % tabs.length]);
        if (e.key === 'ArrowLeft') select(tabs[(i - 1 + tabs.length) % tabs.length]);
      });
    });
    $$('.guide__panel').forEach(p => {
      const inp = $('[data-cups]', p), out = $('[data-calc-out]', p);
      const calc = () => {
        const cups = Math.max(1, Math.min(12, +inp.value || 1));
        const water = cups * +p.dataset.cup, coffee = water / +p.dataset.ratio;
        out.textContent = +p.dataset.ratio <= 3
          ? `${Math.round(coffee)} g de café → ${Math.round(water)} g de bebida`
          : `${Math.round(coffee)} g de café (≈ ${Math.round(coffee / 7.5)} cucharadas) + ${Math.round(water)} ml de agua`;
      };
      inp.addEventListener('input', calc); calc();
    });
  }
})();
