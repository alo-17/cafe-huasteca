/* Cuenta: inicio de sesión, registro, perfil, recuperación de contraseña. */
(function () {
  'use strict';
  const { $, $$, api, BASE } = window.CH;
  const say = (f, t, ok) => { const m = $('[data-msg]', f); m.textContent = t; m.className = 'form-msg ' + (ok ? 'ok' : 'err'); };
  const strong = p => p.length >= 8 && /[a-z]/i.test(p) && /\d/.test(p);
  const valid = f => { let ok = true; $$('[required]', f).forEach(i => { const v = i.type === 'checkbox' ? i.checked : i.checkValidity() && i.value.trim(); i.classList.toggle('invalid', !v); if (!v) ok = false; }); return ok; };

  // Pestañas de login/registro
  const tl = $('#tLogin'), tr = $('#tReg');
  if (tl) {
    const sw = reg => { tl.setAttribute('aria-selected', String(!reg)); tr.setAttribute('aria-selected', String(reg)); $('#loginForm').hidden = reg; $('#registerForm').hidden = !reg; };
    tl.addEventListener('click', () => sw(false)); tr.addEventListener('click', () => sw(true));
    if (location.hash === '#registro') sw(true);
    const next = $('#authBox').dataset.next;
    const go = () => { location.href = BASE + (next || 'cuenta/'); };
    $('#loginForm').addEventListener('submit', async e => {
      e.preventDefault(); const f = e.target;
      if (!valid(f)) return say(f, 'Escribe tu correo y contraseña.');
      try { await api('auth.php?accion=entrar', { method: 'POST', body: { email: f.email.value, password: f.password.value } }); go(); }
      catch (err) { say(f, err.message); }
    });
    $('#registerForm').addEventListener('submit', async e => {
      e.preventDefault(); const f = e.target;
      if (!valid(f)) return say(f, 'Completa todos los campos y acepta el aviso de privacidad.');
      if (!strong(f.password.value)) return say(f, 'La contraseña debe tener al menos 8 caracteres, con letras y números.');
      try { await api('auth.php?accion=registro', { method: 'POST', body: { name: f.name.value, email: f.email.value, password: f.password.value } }); window.CH.track('sign_up', { method: 'email' }); go(); }
      catch (err) { say(f, err.message); }
    });
  }

  // Pestañas de la cuenta
  const tabs = $$('[data-tab]');
  if (tabs.length) {
    const show = id => { tabs.forEach(t => t.setAttribute('aria-selected', String(t.dataset.tab === id))); $$('[data-panel]').forEach(p => p.hidden = p.id !== id); };
    tabs.forEach(t => t.addEventListener('click', e => { e.preventDefault(); history.replaceState(null, '', '#' + t.dataset.tab); show(t.dataset.tab); }));
    show((location.hash || '#pedidos').slice(1).replace(/[^a-z]/g, '') || 'pedidos');
  }
  const pf = $('#profileForm');
  if (pf) pf.addEventListener('submit', async e => {
    e.preventDefault();
    if (pf.nueva.value && !strong(pf.nueva.value)) return say(pf, 'La nueva contraseña debe tener al menos 8 caracteres, con letras y números.');
    const body = Object.fromEntries(new FormData(pf));
    try { const r = await api('auth.php?accion=perfil', { method: 'POST', body }); say(pf, r.mensaje, true); pf.actual.value = ''; pf.nueva.value = ''; }
    catch (err) { say(pf, err.message); }
  });

  // Recuperación
  const ff = $('#forgotForm');
  if (ff) ff.addEventListener('submit', async e => {
    e.preventDefault();
    if (!valid(ff)) return say(ff, 'Escribe un correo válido.');
    try { const r = await api('auth.php?accion=recuperar', { method: 'POST', body: { email: ff.email.value } }); say(ff, r.mensaje, true);
      if (r.dev_link) { const a = document.createElement('p'); a.className = 'notice small'; a.innerHTML = 'Modo desarrollo (sin correo configurado): <a></a>'; a.querySelector('a').href = r.dev_link; a.querySelector('a').textContent = 'abrir enlace de recuperación'; ff.append(a); } }
    catch (err) { say(ff, err.message); }
  });
  const rf = $('#resetForm');
  if (rf) rf.addEventListener('submit', async e => {
    e.preventDefault();
    if (!strong(rf.password.value)) return say(rf, 'La contraseña debe tener al menos 8 caracteres, con letras y números.');
    if (rf.password.value !== rf.password2.value) return say(rf, 'Las contraseñas no coinciden.');
    try { const r = await api('auth.php?accion=restablecer', { method: 'POST', body: { token: rf.dataset.token, password: rf.password.value } }); say(rf, r.mensaje, true); setTimeout(() => location.href = BASE + 'cuenta/', 1200); }
    catch (err) { say(rf, err.message); }
  });
})();
