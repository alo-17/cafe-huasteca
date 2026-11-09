/* Café Huasteca · núcleo en JavaScript puro (sin frameworks)
   Navegación, carrito (localStorage + precios validados en servidor), API con CSRF,
   Google Analytics 4 (si hay ID), métricas de carga reales (RUM) y formularios comunes. */
(function () {
  'use strict';
  const B = document.body.dataset;
  const BASE = B.base || '/';
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];
  // Muestra centavos solo cuando existen ($140 · $70.90), igual que los montos del servidor
  const money = n => { const v = Math.round((Number(n) || 0) * 100) / 100;
    return '$' + v.toLocaleString('es-MX', { minimumFractionDigits: v % 1 ? 2 : 0, maximumFractionDigits: 2 }); };
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const store = {
    get(k, d) { try { const v = JSON.parse(localStorage.getItem(k)); return v ?? d; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* modo privado */ } }
  };

  /* ---------- API ---------- */
  async function api(path, opt = {}) {
    const init = { method: opt.method || 'GET', credentials: 'same-origin', headers: { 'Accept': 'application/json' } };
    if (opt.body !== undefined) { init.headers['Content-Type'] = 'application/json'; init.body = JSON.stringify(opt.body); }
    if (init.method !== 'GET') init.headers['X-CSRF-Token'] = B.csrf;
    const r = await fetch(BASE + 'api/' + path, init);
    let j = {};
    try { j = await r.json(); } catch (e) { /* respuesta vacía */ }
    if (!r.ok) { const err = new Error(j.error || 'No se pudo completar la operación'); err.status = r.status; err.data = j; throw err; }
    return j;
  }

  /* ---------- Toasts ---------- */
  function toast(msg, type) {
    const t = document.createElement('div');
    t.className = 'toast' + (type === 'err' ? ' err' : '');
    t.textContent = msg;
    $('#toasts').append(t);
    setTimeout(() => t.remove(), 3200);
  }

  /* ---------- Google Analytics 4 ---------- */
  const GA = B.ga;
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  if (GA && /^G-[A-Z0-9]+$/.test(GA)) {
    const s = document.createElement('script');
    s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + GA;
    document.head.append(s);
    gtag('js', new Date());
    gtag('config', GA, { anonymize_ip: true });
  }
  function track(name, params) {
    if (GA) gtag('event', name, params || {});
    if (location.hostname === 'localhost' && window.console) console.debug('[GA4]', name, params || {});
  }
  const gaItem = (i) => ({ item_id: String(i.productId || i.pid), item_name: i.name, item_variant: i.label, price: Number(i.price), quantity: i.q });

  /* ---------- Carrito ---------- */
  const Cart = {
    items: store.get('ch_cart', []),
    save() { store.set('ch_cart', this.items); renderCart(); document.dispatchEvent(new CustomEvent('cart:change')); },
    add(item, q = 1) {
      const f = this.items.find(x => x.pid === item.pid);
      if (f) f.q = Math.min(99, f.q + q); else this.items.push({ ...item, q: Math.min(99, q) });
      this.save();
      track('add_to_cart', { currency: 'MXN', value: item.price * q, items: [gaItem({ ...item, q })] });
      const c = $('#cartCount'); c.classList.remove('bump'); void c.offsetWidth; c.classList.add('bump');
    },
    setQty(pid, q) { const f = this.items.find(x => x.pid === pid); if (!f) return; f.q = Math.max(1, Math.min(99, q | 0)); this.save(); },
    remove(pid) { const f = this.items.find(x => x.pid === pid); this.items = this.items.filter(x => x.pid !== pid); this.save(); if (f) track('remove_from_cart', { currency: 'MXN', items: [gaItem(f)] }); },
    clear() { this.items = []; this.save(); },
    count() { return this.items.reduce((a, i) => a + i.q, 0); },
    subtotal() { return this.items.reduce((a, i) => a + i.q * i.price, 0); },
    /** Reemplaza precios/datos con los del servidor (fuente de verdad) */
    sync(lines) {
      const map = new Map(lines.map(l => [l.pid, l]));
      this.items = this.items.filter(i => map.has(i.pid)).map(i => { const l = map.get(i.pid); return { ...i, price: l.price, name: l.name, label: l.label, img: l.img, slug: l.slug, productId: l.productId, q: l.q }; });
      store.set('ch_cart', this.items); renderCart();
    }
  };

  function renderCart() {
    $('#cartCount').textContent = Cart.count();
    const box = $('#drawerItems');
    if (!box) return;
    box.innerHTML = Cart.items.length ? Cart.items.map(i => `
      <div class="line">
        <img src="${esc(BASE + i.img)}" alt="" width="64" height="64">
        <div><h3>${esc(i.name)}</h3><span class="muted">${esc(i.label)} · ${money(i.price)}</span><br>
          <span class="qty"><button type="button" data-dq="${i.pid}" aria-label="Quitar uno">−</button><input aria-label="Cantidad" inputmode="numeric" value="${i.q}" data-qi="${i.pid}"><button type="button" data-iq="${i.pid}" aria-label="Agregar uno">+</button></span></div>
        <div style="text-align:right"><strong>${money(i.price * i.q)}</strong><br><button type="button" class="linkbtn small" data-rm="${i.pid}">Quitar</button></div>
      </div>`).join('') : '<p class="muted">Tu carrito está vacío. Agrega un café para empezar.</p>';
    $('#drawerTotal').textContent = money(Cart.subtotal());
  }
  function onQtyClick(e) {
    const t = e.target.closest('button,input'); if (!t) return;
    const pid = +(t.dataset.dq || t.dataset.iq || t.dataset.rm || 0);
    if (!pid) return;
    const it = Cart.items.find(x => x.pid === pid);
    if (t.dataset.rm) Cart.remove(pid);
    else if (t.dataset.dq) it.q > 1 ? Cart.setQty(pid, it.q - 1) : Cart.remove(pid);
    else if (t.dataset.iq) Cart.setQty(pid, it.q + 1);
  }
  function onQtyInput(e) { const pid = +e.target.dataset.qi; if (pid) Cart.setQty(pid, parseInt(e.target.value, 10) || 1); }

  /* ---------- Drawer ---------- */
  const drawer = $('#drawer'), scrim = $('#scrim');
  function openDrawer(open) {
    drawer.classList.toggle('open', open);
    drawer.setAttribute('aria-hidden', String(!open));
    drawer.inert = !open;
    scrim.hidden = !open;
    document.body.style.overflow = open ? 'hidden' : '';
    if (open) $('[data-close-drawer]', drawer).focus();
  }

  /* ---------- Navegación ---------- */
  function initNav() {
    const burger = $('#burger'), nav = $('#mainnav');
    burger.addEventListener('click', () => { const o = !nav.classList.contains('open'); nav.classList.toggle('open', o); burger.setAttribute('aria-expanded', String(o)); });
    nav.addEventListener('click', e => { if (e.target.closest('a')) { nav.classList.remove('open'); burger.setAttribute('aria-expanded', 'false'); } });
    const ab = $('#acctBtn'), am = $('#acctMenu');
    if (ab) {
      ab.addEventListener('click', e => { e.stopPropagation(); am.hidden = !am.hidden; ab.setAttribute('aria-expanded', String(!am.hidden)); });
      document.addEventListener('click', e => { if (!e.target.closest('.acct')) { am.hidden = true; ab.setAttribute('aria-expanded', 'false'); } });
    }
    $$('[data-logout]').forEach(b => b.addEventListener('click', async () => {
      try { await api('auth.php?accion=salir', { method: 'POST', body: {} }); } catch (e) { /* ignorar */ }
      location.href = BASE;
    }));
    $('#cartBtn').addEventListener('click', () => openDrawer(true));
    $$('[data-close-drawer]').forEach(b => b.addEventListener('click', () => openDrawer(false)));
    scrim.addEventListener('click', () => openDrawer(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') openDrawer(false); });
    drawer.addEventListener('click', onQtyClick);
    drawer.addEventListener('change', onQtyInput);
  }

  /* ---------- Botones "Agregar" genéricos (tarjetas) ---------- */
  function initAddButtons() {
    document.addEventListener('change', e => {
      const sel = e.target.closest('[data-size-select]'); if (!sel) return;
      const card = sel.closest('.pcard'), o = sel.selectedOptions[0];
      $('[data-price-out]', card).textContent = money(o.dataset.price);
      $('[data-size-out]', card).textContent = o.dataset.label;
    });
    document.addEventListener('click', e => {
      const b = e.target.closest('[data-add]'); if (!b) return;
      const card = b.closest('.pcard'); if (!card) return;
      const o = $('[data-size-select]', card).selectedOptions[0];
      if (!o || +o.dataset.stock <= 0) { toast('Esta presentación está agotada', 'err'); return; }
      Cart.add({ pid: +o.value, productId: +card.dataset.id, name: b.dataset.name, label: o.dataset.label, price: +o.dataset.price, img: b.dataset.img, slug: b.dataset.slug });
      toast(`${b.dataset.name} (${o.dataset.label}) agregado al carrito`);
      openDrawer(true);
    });
  }

  /* ---------- Formularios comunes ---------- */
  function msg(form, text, ok) { const m = $('[data-msg]', form); if (m) { m.textContent = text; m.className = 'form-msg ' + (ok ? 'ok' : 'err'); } }
  function initForms() {
    $$('[data-newsletter]').forEach(f => f.addEventListener('submit', async e => {
      e.preventDefault();
      const mail = f.correo.value.trim();
      f.correo.classList.toggle('invalid', !f.correo.checkValidity());
      if (!f.correo.checkValidity()) return msg(f, 'Escribe un correo electrónico válido.');
      if (!f.acepto.checked) return msg(f, 'Necesitamos tu autorización para enviarte correos.');
      try { const r = await api('newsletter.php', { method: 'POST', body: { correo: mail, acepto: true } }); msg(f, r.mensaje, true); f.reset(); track('sign_up', { method: 'newsletter' }); }
      catch (err) { msg(f, err.message); }
    }));
    $$('[data-opinion]').forEach(f => f.addEventListener('submit', async e => {
      e.preventDefault();
      const t = f.t.value.trim();
      if (t.length < 5) return msg(f, 'Escribe un comentario un poco más largo.');
      try { await api('opiniones.php', { method: 'POST', body: { r: +f.r.value, t, pagina: location.pathname } }); msg(f, '¡Gracias! Tu comentario nos ayuda a mejorar.', true); f.t.value = ''; }
      catch (err) { msg(f, err.message); }
    }));
    document.addEventListener('click', async e => {
      const b = e.target.closest('[data-copy]'); if (!b) return;
      try { await navigator.clipboard.writeText(b.dataset.copy); toast('Enlace copiado'); } catch (err) { prompt('Copia el enlace:', b.dataset.copy); }
    });
    $$('[data-track]').forEach(a => a.addEventListener('click', () => track(a.dataset.track)));
  }

  /* ---------- Buscador con sugerencias en vivo ---------- */
  function initSuggest(input) {
    const box = document.createElement('div');
    box.className = 'suggest'; box.id = input.id + '-sug'; box.setAttribute('role', 'listbox'); box.hidden = true;
    input.parentElement.append(box);
    input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', box.id); input.setAttribute('aria-expanded', 'false'); input.autocomplete = 'off';
    let tmr, ctrl, active = -1, last = '';
    const items = () => $$('[role=option]', box);
    const close = () => { box.hidden = true; input.setAttribute('aria-expanded', 'false'); active = -1; input.removeAttribute('aria-activedescendant'); };
    const mark = i => {
      const it = items(); if (!it.length) return;
      active = (i + it.length) % it.length;
      it.forEach((el, k) => el.setAttribute('aria-selected', String(k === active)));
      input.setAttribute('aria-activedescendant', it[active].id);
      it[active].scrollIntoView({ block: 'nearest' });
    };
    // Resalta coincidencias ignorando acentos: compara carácter por carácter en versión normalizada
    const base = s => [...s].map(c => c.normalize('NFD')[0].toLowerCase()).join('');
    const hi = (txt, q) => {
      const chars = [...txt], flat = base(txt), on = new Array(chars.length).fill(false);
      base(q).split(/\s+/).filter(w => w.length > 1).forEach(w => {
        for (let i = flat.indexOf(w); i !== -1; i = flat.indexOf(w, i + 1)) for (let k = i; k < i + w.length; k++) on[k] = true;
      });
      return chars.map((c, i) => (on[i] && !on[i - 1] ? '<mark>' : '') + esc(c) + (on[i] && !on[i + 1] ? '</mark>' : '')).join('');
    };
    async function fetchSug(q) {
      if (ctrl) ctrl.abort(); ctrl = new AbortController();
      try {
        const r = await fetch(BASE + 'api/buscar.php?q=' + encodeURIComponent(q), { signal: ctrl.signal, credentials: 'same-origin' });
        const d = await r.json();
        if (input.value.trim() !== q) return;
        let n = 0;
        const opt = (url, html) => `<a role="option" id="${box.id}-${n++}" aria-selected="false" href="${esc(url)}">${html}</a>`;
        box.innerHTML = (d.productos.length ? '<p class="suggest__h">Cafés</p>' + d.productos.map(p => opt(p.url,
            `<img src="${esc(p.img)}" alt="" width="44" height="44"><span><strong>${hi(p.nombre, q)}</strong><small>${hi(p.detalle, q)}</small></span><em>${p.agotado ? 'Agotado' : 'Desde ' + esc(p.precio)}</em>`)).join('') : '')
          + (d.articulos.length ? '<p class="suggest__h">Blog</p>' + d.articulos.map(a => opt(a.url, `<span class="suggest__doc" aria-hidden="true">✎</span><span><strong>${hi(a.titulo, q)}</strong><small>${esc(a.categoria)}</small></span>`)).join('') : '')
          + (d.productos.length || d.articulos.length
            ? opt(BASE + 'tienda/?q=' + encodeURIComponent(q), `<span class="suggest__all">Ver todos los resultados de “${esc(q)}” →</span>`)
            : `<p class="suggest__empty">Sin resultados para “${esc(q)}”. Prueba con “chocolate”, “oscuro” u “olla”.</p>`);
        box.hidden = false; input.setAttribute('aria-expanded', 'true'); active = -1;
        if (q.length > 2) track('search', { search_term: q });
      } catch (e) { /* petición cancelada o sin red */ }
    }
    input.addEventListener('input', () => {
      const q = input.value.trim();
      clearTimeout(tmr);
      if (q.length < 2) { close(); return; }
      if (q === last && !box.hidden) return;
      last = q; tmr = setTimeout(() => fetchSug(q), 160);
    });
    input.addEventListener('keydown', e => {
      if (e.key === 'ArrowDown') { e.preventDefault(); if (box.hidden && input.value.trim().length > 1) fetchSug(input.value.trim()); else mark(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active - 1); }
      else if (e.key === 'Escape') { close(); }
      else if (e.key === 'Enter' && active >= 0 && !box.hidden) { e.preventDefault(); location.href = items()[active].href; }
    });
    input.addEventListener('focus', () => { if (box.innerHTML && input.value.trim().length > 1) { box.hidden = false; input.setAttribute('aria-expanded', 'true'); } });
    document.addEventListener('click', e => { if (!e.target.closest('#' + box.id) && e.target !== input) close(); });
    box.addEventListener('mousedown', e => e.preventDefault());   // evita perder el foco antes del clic
  }

  /* ---------- Métricas reales de carga (RUM) ---------- */
  function rum() {
    addEventListener('load', () => setTimeout(() => {
      const n = performance.getEntriesByType('navigation')[0]; if (!n) return;
      const data = { ruta: location.pathname, ttfb: Math.round(n.responseStart), carga: Math.round(n.loadEventEnd || n.duration), movil: matchMedia('(max-width: 760px)').matches };
      if (Math.random() > 0.5 && location.hostname !== 'localhost') return; // muestreo 50 % en producción
      const blob = new Blob([JSON.stringify({ ...data, _csrf: B.csrf })], { type: 'application/json' });
      navigator.sendBeacon && navigator.sendBeacon(BASE + 'api/rum.php', blob);
    }, 0));
  }

  /* ---------- Paneles laterales (<dialog class="sheet">) y botón de copiar ---------- */
  function initSheets() {
    document.addEventListener('click', e => {
      const open = e.target.closest('[data-sheet]');
      if (open) { const d = document.getElementById(open.dataset.sheet); if (d && d.showModal) { d.showModal(); track('view_shipping', { folio: open.dataset.sheet }); } return; }
      if (e.target.closest('dialog.sheet [data-close]')) { e.target.closest('dialog').close(); return; }
      if (e.target.matches('dialog.sheet')) {   // clic en el fondo oscuro (fuera del contenido)
        const r = e.target.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
      }
      const cp = e.target.closest('[data-copy]');
      if (cp) {
        const txt = cp.dataset.copy;
        (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject())
          .then(() => toast('Guía copiada: ' + txt), () => toast('Tu número de guía es ' + txt));
      }
    });
  }

  window.CH = { $, $$, api, toast, money, esc, Cart, track, gaItem, openDrawer, BASE, store };
  initSheets();
  initNav(); initAddButtons(); initForms(); renderCart(); rum();
  $$('[data-suggest]').forEach(initSuggest);
})();
