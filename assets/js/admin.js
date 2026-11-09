/* Panel de administración (JavaScript puro). Todas las escrituras van a api/admin.php con token CSRF. */
(function () {
  'use strict';
  const { $, $$, api, toast, money, esc, BASE } = window.CH;
  const D = JSON.parse($('#adminData').textContent);
  const view = $('#adminView'), dlg = $('#dlg'), dform = $('#dlgForm');
  const A = (r, q = '') => 'admin.php?r=' + r + q;
  const fdate = s => s ? new Date(String(s).replace(' ', 'T')).toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' }) : '—';
  const opts = (obj, sel) => Object.entries(obj).map(([k, v]) => `<option value="${esc(k)}" ${k === sel ? 'selected' : ''}>${esc(v)}</option>`).join('');
  const status = (k, txt) => `<span class="status status--${esc(k)}">${esc(txt || k)}</span>`;
  const table = (cols, rows, empty = 'Sin registros.') => rows.length
    ? `<div class="tbl-wrap"><table class="tbl"><thead><tr>${cols.map(c => `<th>${c[0]}</th>`).join('')}</tr></thead><tbody>${rows.map(r => `<tr>${cols.map(c => `<td>${c[1](r)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`
    : `<p class="empty">${empty}</p>`;

  /** Diálogo de formulario genérico. fields: [name, label, type, value, extra] */
  function openForm(title, fields, onSave, extraHtml = '', onDelete) {
    dform.innerHTML = `<h2>${esc(title)}</h2>` + fields.map(([n, l, t = 'text', v = '', x = {}]) => {
      const id = 'f_' + n, val = v ?? '';
      if (t === 'textarea') return `<div class="field"><label for="${id}">${l}</label><textarea id="${id}" name="${n}" rows="${x.rows || 3}">${esc(val)}</textarea>${x.help ? `<small class="muted">${x.help}</small>` : ''}</div>`;
      if (t === 'select') return `<div class="field"><label for="${id}">${l}</label><select id="${id}" name="${n}">${opts(x.options, String(val))}</select></div>`;
      if (t === 'checkbox') return `<label class="check" style="margin-bottom:.8rem"><input type="checkbox" name="${n}" ${val ? 'checked' : ''}> ${l}</label>`;
      return `<div class="field"><label for="${id}">${l}</label><input id="${id}" name="${n}" type="${t}" value="${esc(val)}" ${x.attrs || ''}>${x.help ? `<small class="muted">${x.help}</small>` : ''}</div>`;
    }).join('') + extraHtml + `<p class="form-msg" data-msg role="alert"></p><div class="acts">${onDelete ? '<button type="button" class="btn btn--sm btn--danger" data-del>Eliminar</button>' : ''}<button type="button" class="btn btn--sm btn--ghost" data-cancel>Cancelar</button><button class="btn btn--sm" value="ok">Guardar</button></div>`;
    dlg.showModal();
    $('[data-cancel]', dform).onclick = () => dlg.close();
    if (onDelete) $('[data-del]', dform).onclick = async () => { if (confirm('¿Eliminar definitivamente?')) { try { const r = await onDelete(); dlg.close(); toast(r && r.mensaje || 'Eliminado'); render(); } catch (e) { toast(e.message, 'err'); } } };
    dform.onsubmit = async e => {
      e.preventDefault();
      const data = {};
      fields.forEach(([n, , t]) => { const el = dform.elements[n]; data[n] = t === 'checkbox' ? el.checked : el.value; });
      try { await onSave(data, dform); dlg.close(); toast('Guardado'); render(); }
      catch (err) { const m = $('[data-msg]', dform); m.textContent = err.message; m.className = 'form-msg err'; }
    };
  }

  /* ================= Secciones ================= */
  const S = {
    async resumen() {
      const d = await api(A('resumen'));
      return `<div class="kpis">${d.kpis.map(([l, v]) => `<div class="kpi"><strong>${esc(v)}</strong><span>${esc(l)}</span></div>`).join('')}</div>
        <div class="two"><div><h2>Últimos pedidos</h2>${table([['Folio', r => esc(r.folio)], ['Cliente', r => esc(r.nombre)], ['Total', r => money(r.total)], ['Estado', r => status(r.estado, D.estadosPedido[r.estado])], ['Fecha', r => fdate(r.creado)]], d.ultimos, 'Aún no hay pedidos.')}</div>
        <div><h2>Stock bajo (≤ 3)</h2>${table([['Producto', r => esc(r.nombre)], ['Presentación', r => esc(r.etiqueta)], ['Stock', r => `<strong class="${r.stock == 0 ? 'prio--alta' : ''}">${r.stock}</strong>`]], d.stock_bajo, 'Todo con existencias suficientes.')}</div></div>
        <p class="small muted" style="margin-top:1rem">Métricas técnicas en <a href="${BASE}health">/health</a> y <a href="${BASE}metrics">/metrics</a> (formato Prometheus). Los datos de Analytics y Search Console se consultan en sus consolas.</p>`;
    },

    async pedidos(f = {}) {
      const rows = await api(A('pedidos', f.estado ? '&estado=' + f.estado : ''));
      setTimeout(() => {
        $('#fEst').onchange = e => render({ estado: e.target.value });
        $$('[data-ped]').forEach(b => b.onclick = () => {
          const o = rows.find(x => x.id == b.dataset.ped);
          openForm('Pedido ' + o.folio, [
            ['estado', 'Estado', 'select', o.estado, { options: D.estadosPedido }],
            ['paqueteria', 'Paquetería', 'select', o.paqueteria || '', { options: D.paqueterias }],
            ['guia', 'Número de guía de paquetería', 'text', o.guia || ''],
            ['nota', 'Nota para el historial (visible para el cliente)', 'text', ''],
          ], data => api(A('pedidos', '&id=' + o.id), { method: 'POST', body: data }),
          `<div class="notice small"><strong>${esc(o.nombre)}</strong> · ${esc(o.correo)} · ${esc(o.telefono)}<br>${esc(o.direccion)}, CP ${esc(o.cp)}, ${esc(o.ciudad)}, ${esc(o.estado_dir)}<br>
            ${esc(o.items || '')}<br>Envío: ${esc(o.envio_nombre)} (${money(o.envio_costo)}) · Pago: ${esc(D.metodosPago[o.metodo_pago])}${o.cupon_codigo ? ' · Cupón ' + esc(o.cupon_codigo) : ''}<br><strong>Total ${money(o.total)}</strong>${o.notas ? '<br>Notas: ' + esc(o.notas) : ''}</div>
            <p class="small muted">Al cancelar, las piezas regresan al inventario. El cliente recibe un aviso por correo al cambiar el estado y lo ve en su rastreador (Pagado → En preparación → Enviado → Entregado).${o.envio_clave === 'recoger' ? ' <strong>Recoger en Huejutla:</strong> usa "Enviado" para indicar que el pedido está listo para recoger.' : ''}</p>`);
        });
      });
      return `<div class="toolbar"><label>Estado <select id="fEst"><option value="">Todos</option>${opts(D.estadosPedido, f.estado || '')}</select></label><span class="muted small">${rows.length} pedidos</span></div>` +
        table([['Folio', r => `<strong>${esc(r.folio)}</strong>`], ['Fecha', r => fdate(r.creado)], ['Cliente', r => `${esc(r.nombre)}<br><span class="muted small">${esc(r.correo)}</span>`],
          ['Productos', r => `<span class="small">${esc(r.items || '')}</span>`],
          ['Pago', r => esc(D.metodosPago[r.metodo_pago] || r.metodo_pago) + (r.pago_referencia ? `<br><span class="small muted">${esc(r.pago_proveedor)} · ${esc(r.pago_referencia)}</span>` : '')], ['Total', r => money(r.total)],
          ['Estado', r => status(r.estado, D.estadosPedido[r.estado]) + (r.guia ? `<br><span class="small muted">Guía ${esc(r.guia)}</span>` : '')], ['', r => `<button class="btn btn--sm btn--ghost" data-ped="${r.id}">Gestionar</button>`]], rows, 'No hay pedidos con ese filtro.');
    },

    async productos() {
      const rows = await api(A('productos'));
      const presRows = list => (list.length ? list : [{ etiqueta: '250 g', gramos: 250, precio: 0, stock: 0 }]).map(x => `<tr data-pres>
        <td><input type="hidden" name="pid" value="${x.id || ''}"><input name="etiqueta" value="${esc(x.etiqueta)}" style="width:120px"></td><td><input name="gramos" type="number" min="1" value="${x.gramos}" style="width:80px"></td>
        <td><input name="precio" type="number" min="0" step="0.01" value="${x.precio}" style="width:90px"></td><td><input name="stock" type="number" min="0" value="${x.stock}" style="width:70px"></td><td><button type="button" class="linkbtn" data-rmpres>Quitar</button></td></tr>`).join('');
      const edit = p => {
        p = p || { activo: 1, tueste: 'Medio', categoria: 'Café en grano o molido', presentaciones: [] };
        openForm(p.id ? 'Editar ' + p.nombre : 'Nuevo producto', [
          ['nombre', 'Nombre', 'text', p.nombre], ['slug', 'URL amigable (slug)', 'text', p.slug, { help: 'Se genera del nombre si lo dejas vacío. Ej: mezcla-huasteca' }],
          ['descripcion', 'Descripción corta (tarjeta)', 'textarea', p.descripcion, { rows: 2 }], ['descripcion_larga', 'Descripción completa (página del producto)', 'textarea', p.descripcion_larga],
          ['notas', 'Notas de sabor', 'text', p.notas], ['tueste', 'Tueste', 'select', p.tueste, { options: { Claro: 'Claro', Medio: 'Medio', Oscuro: 'Oscuro', Variado: 'Variado / selección' } }],
          ['categoria', 'Categoría', 'text', p.categoria], ['imagen', 'Imagen principal', 'text', p.imagen, { help: 'Ruta dentro de images/, formato WebP. Ej: images/mi-cafe.webp' }],
          ['galeria', 'Galería (rutas separadas por coma)', 'text', (JSON.parse(p.galeria || '[]') || []).join(', ')],
          ['meta_title', 'SEO: título (máx. 70)', 'text', p.meta_title || '', { attrs: 'maxlength="70"' }], ['meta_description', 'SEO: meta descripción (máx. 160)', 'textarea', p.meta_description || '', { rows: 2 }],
          ['orden', 'Orden en catálogo', 'number', p.orden || 0], ['destacado', 'Destacado (Favorito)', 'checkbox', +p.destacado], ['activo', 'Visible en la tienda', 'checkbox', +p.activo],
        ], data => {
          data.presentaciones = $$('[data-pres]', dform).map(tr => ({ id: tr.querySelector('[name=pid]').value, etiqueta: tr.querySelector('[name=etiqueta]').value, gramos: tr.querySelector('[name=gramos]').value, precio: tr.querySelector('[name=precio]').value, stock: tr.querySelector('[name=stock]').value }));
          return api(A('productos', p.id ? '&id=' + p.id : ''), { method: 'POST', body: data });
        }, `<h3>Presentaciones, precios e inventario</h3><div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>Etiqueta</th><th>Gramos</th><th>Precio MXN</th><th>Stock</th><th></th></tr></thead><tbody id="presBody">${presRows(p.presentaciones)}</tbody></table></div>
           <p><button type="button" class="linkbtn" id="addPres">+ Agregar presentación</button></p>`, p.id ? () => api(A('productos', '&id=' + p.id), { method: 'DELETE' }) : null);
        $('#addPres').onclick = () => $('#presBody').insertAdjacentHTML('beforeend', presRows([{ etiqueta: '', gramos: 250, precio: 0, stock: 0 }]));
        $('#presBody').onclick = e => { if (e.target.closest('[data-rmpres]')) e.target.closest('tr').remove(); };
      };
      setTimeout(() => { $('#newProd').onclick = () => edit(null); $$('[data-prod]').forEach(b => b.onclick = () => edit(rows.find(x => x.id == b.dataset.prod))); });
      return `<div class="toolbar"><button class="btn btn--sm" id="newProd">+ Nuevo producto</button><span class="muted small">Los cambios se reflejan de inmediato en la tienda, el sitemap y los datos estructurados.</span></div>` +
        table([['', r => `<img src="${esc(BASE + r.imagen)}" alt="" width="48" height="48" style="border-radius:8px">`], ['Producto', r => `<strong>${esc(r.nombre)}</strong><br><span class="muted small">/cafes/${esc(r.slug)}/</span>`],
          ['Tueste', r => esc(r.tueste)], ['Presentaciones (precio · stock)', r => r.presentaciones.map(x => `${esc(x.etiqueta)}: ${money(x.precio)} · <span class="${x.stock <= 3 ? 'prio--alta' : ''}">${x.stock}</span>`).join('<br>')],
          ['Vendidos', r => r.ventas], ['Estado', r => +r.activo ? status('entregado', 'Visible') : status('cancelado', 'Oculto')], ['', r => `<button class="btn btn--sm btn--ghost" data-prod="${r.id}">Editar</button>`]], rows);
    },

    async ventas() {
      const [cup, env] = await Promise.all([api(A('cupones')), api(A('envios'))]);
      const editC = c => {
        c = c || { tipo: 'porcentaje', activo: 1 };
        openForm(c.id ? 'Editar cupón' : 'Nuevo cupón', [['codigo', 'Código', 'text', c.codigo], ['descripcion', 'Descripción', 'text', c.descripcion],
          ['tipo', 'Tipo', 'select', c.tipo, { options: { porcentaje: 'Porcentaje (%)', monto: 'Monto fijo ($)' } }], ['valor', 'Valor', 'number', c.valor, { attrs: 'step="0.01" min="0"' }],
          ['minimo', 'Compra mínima', 'number', c.minimo || 0], ['usos_max', 'Usos máximos (vacío = ilimitado)', 'number', c.usos_max ?? ''], ['vigente_hasta', 'Vigente hasta', 'date', c.vigente_hasta || ''], ['activo', 'Activo', 'checkbox', +c.activo]],
          data => api(A('cupones', c.id ? '&id=' + c.id : ''), { method: 'POST', body: data }), '', c.id ? () => api(A('cupones', '&id=' + c.id), { method: 'DELETE' }) : null);
      };
      setTimeout(() => {
        $('#newCup').onclick = () => editC(null);
        $$('[data-cup]').forEach(b => b.onclick = () => editC(cup.find(x => x.id == b.dataset.cup)));
        $$('[data-env]').forEach(b => b.onclick = () => { const m = env.find(x => x.id == b.dataset.env);
          openForm('Método de envío', [['nombre', 'Nombre', 'text', m.nombre], ['descripcion', 'Descripción', 'text', m.descripcion], ['costo', 'Costo', 'number', m.costo, { attrs: 'step="0.01" min="0"' }],
            ['gratis_desde', 'Gratis desde (vacío = nunca)', 'number', m.gratis_desde ?? ''], ['activo', 'Activo', 'checkbox', +m.activo]], data => api(A('envios', '&id=' + m.id), { method: 'POST', body: data })); });
      });
      return `<h2>Cupones y descuentos</h2><div class="toolbar"><button class="btn btn--sm" id="newCup">+ Nuevo cupón</button></div>` +
        table([['Código', r => `<strong>${esc(r.codigo)}</strong><br><span class="small muted">${esc(r.descripcion)}</span>`], ['Descuento', r => r.tipo === 'porcentaje' ? (+r.valor) + ' %' : money(r.valor)], ['Mínimo', r => money(r.minimo)],
          ['Usos', r => r.usos + (r.usos_max ? ' / ' + r.usos_max : '')], ['Vigencia', r => r.vigente_hasta || 'Sin fecha'], ['Estado', r => +r.activo ? status('entregado', 'Activo') : status('cancelado', 'Inactivo')], ['', r => `<button class="btn btn--sm btn--ghost" data-cup="${r.id}">Editar</button>`]], cup) +
        `<h2 style="margin-top:2rem">Métodos de envío</h2>` +
        table([['Método', r => `<strong>${esc(r.nombre)}</strong><br><span class="small muted">${esc(r.descripcion)}</span>`], ['Costo', r => money(r.costo)], ['Gratis desde', r => r.gratis_desde !== null ? money(r.gratis_desde) : '—'], ['Estado', r => +r.activo ? 'Activo' : 'Inactivo'], ['', r => `<button class="btn btn--sm btn--ghost" data-env="${r.id}">Editar</button>`]], env) +
        `<p class="notice small" style="margin-top:1.5rem"><strong>Pasarelas de pago (Mercado Pago, PayPal, tarjeta con Stripe):</strong> se activan con sus llaves en config/config.local.php (ver documentacion/pasarelas-de-pago.md). Sin llaves, en desarrollo funcionan en modo simulado y no cobran dinero.</p>`;
    },

    async tickets(f = {}) {
      const q = Object.entries(f).filter(([, v]) => v).map(([k, v]) => `&${k}=${encodeURIComponent(v)}`).join('');
      const rows = await api(A('tickets', q));
      setTimeout(() => {
        ['estado', 'prioridad', 'categoria'].forEach(k => $('#tf_' + k).onchange = e => render({ ...f, [k]: e.target.value }));
        $$('[data-tk]').forEach(b => b.onclick = () => openTicket(b.dataset.tk));
      });
      return `<p class="small muted">Flujo ITIL: registro → clasificación → priorización → asignación → diagnóstico → resolución → cierre. Cada cambio queda en el historial.</p>
        <div class="toolbar"><label>Estado <select id="tf_estado"><option value="">Todos</option>${opts(D.ticketEstados, f.estado)}</select></label>
        <label>Prioridad <select id="tf_prioridad"><option value="">Todas</option>${opts(D.ticketPrioridades, f.prioridad)}</select></label>
        <label>Categoría <select id="tf_categoria"><option value="">Todas</option>${opts(D.ticketCategorias, f.categoria)}</select></label></div>` +
        table([['Folio', r => `<strong>${esc(r.folio)}</strong>`], ['Asunto', r => `${esc(r.asunto)}<br><span class="muted small">${esc(r.tipo)} · ${esc(D.ticketCategorias[r.categoria])}</span>`],
          ['Cliente', r => `${esc(r.nombre)}<br><span class="muted small">${esc(r.correo)}</span>`], ['Prioridad', r => `<span class="prio--${r.prioridad}">${esc(D.ticketPrioridades[r.prioridad])}</span>`],
          ['Estado', r => status(r.estado, D.ticketEstados[r.estado])], ['Asignado', r => esc(r.asignado_a || '—')], ['Actualizado', r => fdate(r.actualizado)], ['', r => `<button class="btn btn--sm btn--ghost" data-tk="${r.id}">Atender</button>`]], rows, 'No hay tickets con esos filtros.');
    },

    async blog() {
      const rows = await api(A('blog'));
      const edit = b => {
        b = b || { publicado: 1, autor: 'Equipo Café Huasteca', fecha: new Date().toISOString().slice(0, 10), categoria: 'Preparación', imagen: 'images/ilustraciones/metodo-filtro.svg' };
        openForm(b.id ? 'Editar artículo' : 'Nuevo artículo', [['titulo', 'Título', 'text', b.titulo], ['slug', 'URL (slug)', 'text', b.slug, { help: 'Vacío = se genera del título' }],
          ['extracto', 'Extracto', 'textarea', b.extracto, { rows: 2 }], ['contenido', 'Contenido (HTML básico: h2, h3, p, ul, li, strong, em, a)', 'textarea', b.contenido, { rows: 12 }],
          ['categoria', 'Categoría', 'text', b.categoria], ['autor', 'Autor', 'text', b.autor], ['fecha', 'Fecha', 'date', b.fecha],
          ['imagen', 'Imagen (ruta en images/)', 'text', b.imagen], ['imagen_alt', 'Texto alternativo de la imagen (ALT)', 'text', b.imagen_alt],
          ['meta_title', 'SEO: título (máx. 70)', 'text', b.meta_title || '', { attrs: 'maxlength="70"' }], ['meta_description', 'SEO: meta descripción (máx. 160)', 'textarea', b.meta_description || '', { rows: 2 }],
          ['productos_rel', 'Productos relacionados (IDs separados por coma)', 'text', b.productos_rel], ['publicado', 'Publicado', 'checkbox', +b.publicado]],
          data => api(A('blog', b.id ? '&id=' + b.id : ''), { method: 'POST', body: data }), '', b.id ? () => api(A('blog', '&id=' + b.id), { method: 'DELETE' }) : null);
      };
      setTimeout(() => { $('#newPost').onclick = () => edit(null); $$('[data-post]').forEach(x => x.onclick = () => edit(rows.find(r => r.id == x.dataset.post))); });
      return `<div class="toolbar"><button class="btn btn--sm" id="newPost">+ Nuevo artículo</button></div>` +
        table([['Título', r => `<strong>${esc(r.titulo)}</strong><br><a class="small" href="${BASE}blog/${esc(r.slug)}/" target="_blank">/blog/${esc(r.slug)}/</a>`], ['Categoría', r => esc(r.categoria)], ['Fecha', r => esc(r.fecha)],
          ['Estado', r => +r.publicado ? status('entregado', 'Publicado') : status('pendiente', 'Borrador')], ['', r => `<button class="btn btn--sm btn--ghost" data-post="${r.id}">Editar</button>`]], rows);
    },

    async clientes() {
      const rows = await api(A('clientes'));
      return `<p class="small muted">${rows.length} cuentas. Por privacidad, las contraseñas se guardan cifradas y nunca se muestran.</p>` +
        table([['Nombre', r => `${esc(r.nombre)}${r.rol === 'admin' ? ' ' + status('pagado', 'admin') : ''}`], ['Correo', r => esc(r.correo)], ['Teléfono', r => esc(r.telefono || '—')], ['Ciudad', r => esc(r.ciudad || '—')],
          ['Pedidos', r => r.pedidos], ['Comprado', r => money(r.comprado)], ['Alta', r => fdate(r.creado)], ['Último acceso', r => fdate(r.ultimo_acceso)]], rows);
    },

    async marketing() {
      const [sus, op, res] = await Promise.all([api(A('suscriptores')), api(A('opiniones')), api(A('resenas'))]);
      setTimeout(() => {
        $$('[data-res]').forEach(c => c.onchange = async () => { try { await api(A('resenas', '&id=' + c.dataset.res), { method: 'POST', body: { aprobada: c.checked } }); toast('Reseña actualizada'); } catch (e) { toast(e.message, 'err'); } });
        $$('[data-unsub]').forEach(b => b.onclick = async () => { await api(A('suscriptores'), { method: 'POST', body: { correo: b.dataset.unsub, estado: 'baja' } }); render(); });
      });
      return `<h2>Suscriptores del boletín</h2><div class="toolbar"><a class="btn btn--sm btn--ghost" href="${BASE}api/admin.php?r=suscriptores&formato=csv">Exportar CSV</a><span class="small muted">Sincronizados con Brevo solo si BREVO_API_KEY está configurada.</span></div>` +
        table([['Correo', r => esc(r.correo)], ['Estado', r => esc(r.estado)], ['Sincronizado', r => +r.sincronizado ? 'Sí' : 'No'], ['Alta', r => fdate(r.creado)], ['', r => r.estado === 'activo' ? `<button class="linkbtn" data-unsub="${esc(r.correo)}">Dar de baja</button>` : '']], sus, 'Aún no hay suscriptores.') +
        `<h2 style="margin-top:2rem">Opiniones sobre la tienda</h2>` +
        table([['Calificación', r => '★'.repeat(r.calificacion)], ['Comentario', r => esc(r.texto)], ['Página', r => esc(r.pagina)], ['Fecha', r => fdate(r.creado)]], op, 'Aún no hay opiniones.') +
        `<h2 style="margin-top:2rem">Reseñas de productos</h2>` +
        table([['Producto', r => esc(r.producto)], ['Cliente', r => esc(r.nombre)], ['Calificación', r => '★'.repeat(r.calificacion)], ['Comentario', r => esc(r.comentario)], ['Visible', r => `<input type="checkbox" data-res="${r.id}" ${+r.aprobada ? 'checked' : ''} aria-label="Visible">`]], res, 'Aún no hay reseñas.');
    },

    async mejoras() {
      const rows = await api(A('mejoras'));
      const fases = { planificar: 'Planificar', hacer: 'Hacer', verificar: 'Verificar', actuar: 'Actuar' };
      const edit = m => {
        m = m || { fase: 'planificar', fecha: new Date().toISOString().slice(0, 10) };
        openForm(m.id ? 'Editar mejora' : 'Registrar mejora', [['problema', 'Problema detectado', 'textarea', m.problema, { rows: 2 }],
          ['fuente', 'Fuente', 'select', m.fuente || 'Tickets', { options: Object.fromEntries(['Google Analytics', 'Search Console', 'Rendimiento', 'Disponibilidad', 'Errores', 'Tickets', 'Opiniones', 'Conversiones', 'Revisión técnica', 'Otra'].map(x => [x, x])) }],
          ['propuesta', 'Propuesta', 'textarea', m.propuesta, { rows: 2 }], ['responsable', 'Responsable', 'text', m.responsable], ['fecha', 'Fecha', 'date', m.fecha],
          ['accion', 'Acción realizada', 'textarea', m.accion, { rows: 2 }], ['resultado', 'Resultado medido', 'textarea', m.resultado, { rows: 2 }], ['fase', 'Fase PDCA', 'select', m.fase, { options: fases }]],
          data => api(A('mejoras', m.id ? '&id=' + m.id : ''), { method: 'POST', body: data }), '', m.id ? () => api(A('mejoras', '&id=' + m.id), { method: 'DELETE' }) : null);
      };
      setTimeout(() => { $('#newMej').onclick = () => edit(null); $$('[data-mej]').forEach(b => b.onclick = () => edit(rows.find(r => r.id == b.dataset.mej))); });
      return `<p class="small muted">Registro de mejoras basado en el ciclo PDCA (Planificar · Hacer · Verificar · Actuar). Usa datos reales de Analytics, Search Console, /metrics, tickets y opiniones.</p>
        <div class="toolbar"><button class="btn btn--sm" id="newMej">+ Registrar mejora</button></div>` +
        table([['Fase', r => status(r.fase === 'actuar' ? 'entregado' : r.fase === 'verificar' ? 'en_proceso' : 'abierto', fases[r.fase])], ['Problema', r => esc(r.problema) + `<br><span class="muted small">Fuente: ${esc(r.fuente)}</span>`], ['Propuesta', r => esc(r.propuesta)],
          ['Responsable', r => esc(r.responsable)], ['Fecha', r => esc(r.fecha)], ['Acción', r => esc(r.accion)], ['Resultado', r => esc(r.resultado)], ['', r => `<button class="btn btn--sm btn--ghost" data-mej="${r.id}">Editar</button>`]], rows);
    },
  };

  async function openTicket(id) {
    const t = await api(A('ticket', '&id=' + id));
    openForm(t.folio + ' · ' + t.asunto, [
      ['categoria', 'Clasificación (categoría)', 'select', t.categoria, { options: D.ticketCategorias }],
      ['prioridad', 'Priorización', 'select', t.prioridad, { options: D.ticketPrioridades }],
      ['asignado_a', 'Asignado a', 'text', t.asignado_a || ''],
      ['estado', 'Estado', 'select', t.estado, { options: D.ticketEstados }],
      ['diagnostico', 'Diagnóstico (interno)', 'textarea', t.diagnostico || ''],
      ['solucion', 'Solución (visible para el cliente; obligatoria para Resuelto)', 'textarea', t.solucion || ''],
      ['respuesta', 'Responder al cliente', 'textarea', ''],
    ], data => api(A('ticket', '&id=' + id), { method: 'POST', body: data }),
    `<div class="notice small"><strong>${esc(t.nombre)}</strong> · ${esc(t.correo)} · ${esc(t.tipo)}${t.pedido_folio ? ' · Pedido ' + esc(t.pedido_folio) : ''}<br>${esc(t.descripcion)}</div>
     <h3>Conversación</h3><div class="msgs">${t.mensajes.map(m => `<div class="msg msg--${esc(m.autor)}"><header>${esc(m.nombre)} · ${fdate(m.creado)}</header>${esc(m.mensaje)}</div>`).join('') || '<p class="muted small">Sin mensajes.</p>'}</div>
     <h3>Historial</h3><ol class="timeline">${t.historial.map(h => `<li class="done"><strong>${esc(h.etapa)}</strong> · ${esc(h.detalle)} <span class="muted small">(${esc(h.por)}, ${fdate(h.creado)})</span></li>`).join('')}</ol>`);
    // Mover campos arriba del historial no es necesario; el formulario se guarda con "Guardar".
  }

  let current = 'resumen', filters = {};
  async function render(f) {
    if (f) filters = f;
    view.innerHTML = '<p class="muted">Cargando…</p>';
    try { view.innerHTML = await S[current](filters); }
    catch (e) { view.innerHTML = `<p class="notice">${esc(e.message)}</p>`; if (e.status === 401 || e.status === 403) location.href = BASE + 'cuenta/?next=admin/'; }
  }
  $$('#adminTabs [data-t]').forEach(b => b.addEventListener('click', () => {
    current = b.dataset.t; filters = {};
    $$('#adminTabs [data-t]').forEach(x => x.setAttribute('aria-selected', String(x === b)));
    history.replaceState(null, '', '#' + current);
    render();
  }));
  const h = location.hash.slice(1);
  if (S[h]) $(`#adminTabs [data-t="${h}"]`).click(); else render();
})();
