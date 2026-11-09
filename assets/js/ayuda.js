/* Mesa de ayuda (cliente): registrar, consultar, responder y confirmar cierre de tickets. */
(function () {
  'use strict';
  const { $, $$, api, esc, toast } = window.CH;
  const view = $('#ticketView');
  const say = (f, t, ok) => { const m = $('[data-msg]', f); m.textContent = t; m.className = 'form-msg ' + (ok ? 'ok' : 'err'); };
  const fdate = s => new Date(s.replace(' ', 'T')).toLocaleString('es-MX', { dateStyle: 'medium', timeStyle: 'short' });
  const STAGES = ['registro', 'clasificacion', 'priorizacion', 'asignacion', 'diagnostico', 'resolucion', 'cierre'];
  const STAGE_TXT = { registro: 'Registro', clasificacion: 'Clasificación', priorizacion: 'Priorización', asignacion: 'Asignación', diagnostico: 'Diagnóstico', resolucion: 'Resolución', cierre: 'Cierre' };

  const tabs = [$('#tNew'), $('#tFind')];
  const show = i => tabs.forEach((t, j) => { t.setAttribute('aria-selected', String(i === j)); $('#' + t.getAttribute('aria-controls')).hidden = i !== j; });
  tabs.forEach((t, i) => t.addEventListener('click', () => show(i)));

  function render(t) {
    const done = new Set(t.historial.map(h => h.etapa));
    view.innerHTML = `<div class="panel" style="margin-top:1.5rem">
      <header style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap"><div><p class="eyebrow">${esc(t.tipo)} · ${esc(t.categoria)}</p><h2>${esc(t.folio)} · ${esc(t.asunto)}</h2></div>
        <div><span class="status status--${esc(t.estado)}">${esc(t.estado_txt)}</span> <span class="small prio--${esc(t.prioridad_clave)}">Prioridad ${esc(t.prioridad)}</span></div></header>
      <ol class="flow">${STAGES.map(s => `<li class="${done.has(s) ? 'done' : ''}">${STAGE_TXT[s]}</li>`).join('')}</ol>
      <p class="small muted">Registrado: ${fdate(t.creado)} · Última actualización: ${fdate(t.actualizado)} · ${esc(t.asignado)}${t.pedido ? ' · Pedido ' + esc(t.pedido) : ''}</p>
      <p>${esc(t.descripcion)}</p>
      ${t.solucion ? `<div class="notice notice--ok"><strong>Solución:</strong> ${esc(t.solucion)}</div>` : ''}
      <h3>Conversación</h3>
      <div class="msgs">${t.mensajes.length ? t.mensajes.map(m => `<div class="msg msg--${esc(m.autor)}"><header>${m.autor === 'agente' ? 'Equipo Café Huasteca' : esc(m.nombre)} · ${fdate(m.creado)}</header>${esc(m.mensaje)}</div>`).join('') : '<p class="muted small">Aún no hay mensajes.</p>'}</div>
      ${t.estado !== 'cerrado' ? `<form id="replyForm" novalidate><div class="field"><label for="rpM">Agregar información</label><textarea id="rpM" name="mensaje" rows="3" maxlength="4000" required></textarea></div>
        <button class="btn btn--sm">Enviar mensaje</button> ${t.estado === 'resuelto' ? '<button type="button" class="btn btn--sm btn--ghost" id="closeTk">Confirmar que se resolvió</button>' : ''}<p class="form-msg" data-msg role="alert"></p></form>` : '<p class="muted">Este ticket está cerrado.</p>'}
      <h3>Historial</h3><ol class="timeline">${t.historial.map(h => `<li class="done"><strong>${STAGE_TXT[h.etapa] || esc(h.etapa)}</strong> · <span class="muted small">${fdate(h.creado)}</span><br>${esc(h.detalle)}</li>`).join('')}</ol>
    </div>`;
    const rf = $('#replyForm');
    if (rf) rf.addEventListener('submit', async e => {
      e.preventDefault();
      if (rf.mensaje.value.trim().length < 2) return say(rf, 'Escribe un mensaje.');
      try { render(await api('tickets.php?accion=responder', { method: 'POST', body: { folio: t.folio, mensaje: rf.mensaje.value } })); toast('Mensaje enviado'); }
      catch (err) { say(rf, err.message); }
    });
    const ct = $('#closeTk');
    if (ct) ct.addEventListener('click', async () => { try { render(await api('tickets.php?accion=cerrar', { method: 'POST', body: { folio: t.folio } })); toast('Ticket cerrado. ¡Gracias!'); } catch (err) { toast(err.message, 'err'); } });
    view.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  const nf = $('#newTicket');
  nf.addEventListener('submit', async e => {
    e.preventDefault();
    let bad = null;
    $$('[required]', nf).forEach(i => { const ok = i.checkValidity() && i.value.trim(); i.classList.toggle('invalid', !ok); if (!ok && !bad) bad = i; });
    if (bad) { bad.focus(); return say(nf, 'Revisa los campos marcados (asunto de 5+ caracteres y descripción de 15+).'); }
    const body = Object.fromEntries(new FormData(nf));
    const btn = $('button.btn', nf); btn.disabled = true;
    try {
      const r = await api('tickets.php?accion=crear', { method: 'POST', body });
      nf.reset();
      view.innerHTML = `<div class="panel notice--ok" style="margin-top:1.5rem"><p class="eyebrow">Ticket registrado</p><p>Tu número de seguimiento es</p><p class="folio">${esc(r.folio)}</p>
        <p>Código de acceso: <strong style="font-size:1.3rem;letter-spacing:.1em">${esc(r.codigo)}</strong></p>
        <p class="small muted">Guarda el folio y el código: los necesitas para consultar tu ticket si no tienes sesión iniciada. También los enviamos a tu correo.</p>
        <button class="btn btn--sm" id="seeTk">Ver mi ticket</button></div>`;
      $('#seeTk').addEventListener('click', async () => render(await api('tickets.php?accion=ver&folio=' + encodeURIComponent(r.folio))));
      window.CH.track('generate_lead', { lead_source: 'mesa_de_ayuda' });
    } catch (err) { say(nf, err.message); }
    btn.disabled = false;
  });

  const ff = $('#findTicket');
  ff.addEventListener('submit', async e => {
    e.preventDefault();
    if (!$$('[required]', ff).every(i => i.value.trim())) return say(ff, 'Escribe folio, correo y código.');
    try { render(await api('tickets.php?accion=consultar', { method: 'POST', body: Object.fromEntries(new FormData(ff)) })); say(ff, '', true); }
    catch (err) { say(ff, err.message); }
  });

  // Si llega con ?folio= y es dueño (sesión), lo abre directo
  const f0 = new URLSearchParams(location.search).get('folio');
  if (f0) { show(1); api('tickets.php?accion=ver&folio=' + encodeURIComponent(f0)).then(render).catch(() => {}); }
})();
