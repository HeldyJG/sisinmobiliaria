<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Clientes';
require_once '../includes/sidebar.php';

// Cargar leads para el selector
$leads = $pdo->query("SELECT id, nombre, email FROM leads ORDER BY nombre")->fetchAll();
$propiedades = $pdo->query("SELECT id, titulo FROM propiedades WHERE estado = 'Disponible' ORDER BY titulo")->fetchAll();
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.table-card { background:var(--blanco); border-radius:var(--radio-lg); box-shadow:var(--sombra-sm); overflow:hidden; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { background:#f8f9fa; padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:#888; text-transform:uppercase; border-bottom:1px solid #eee; white-space:nowrap; }
tbody td { padding:14px 16px; font-size:14px; color:var(--gris-oscuro); border-bottom:1px solid #f5f5f8; vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr:hover { background:#fafeff; }
.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.badge-green  { background:rgba(46,186,114,0.12); color:#1a7a4a; }
.badge-blue   { background:rgba(52,152,219,0.12); color:#2980b9; }
.badge-orange { background:rgba(230,126,34,0.1); color:#e67e22; }
.badge-purple { background:rgba(155,89,182,0.1); color:#8e44ad; }
.badge-gold   { background:rgba(201,162,39,0.1); color:#7a5c00; }
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
.modal-box { background:#fff; border-radius:var(--radio-lg); padding:32px; max-width:500px; width:90%; max-height:90vh; overflow-y:auto; }
.modal-title { font-family:var(--font-serif); font-size:20px; margin:0 0 20px; color:var(--gris-oscuro); }
.form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:16px; }
.form-group label { font-size:12px; font-weight:600; color:#888; }
.form-group input, .form-group select { padding:10px 14px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:14px; font-family:var(--font-sans); min-height:44px; }
.btn-primary { padding:11px 24px; background:var(--verde); color:#fff; border:none; border-radius:var(--radio-md); font-size:14px; font-weight:600; cursor:pointer; transition:var(--trans); }
.btn-cancel  { padding:11px 20px; background:var(--gris-claro); color:var(--gris-oscuro); border:1px solid var(--gris-borde); border-radius:var(--radio-md); font-size:14px; cursor:pointer; }
.etapa-steps { display:flex; gap:4px; flex-wrap:wrap; }
.etapa-step { font-size:11px; padding:3px 8px; border-radius:20px; background:var(--gris-claro); color:#888; }
.etapa-step.active { background:rgba(46,186,114,0.15); color:var(--verde); font-weight:700; }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-id-card" style="color:var(--verde);margin-right:10px;"></i>Clientes del Portal</h1>
  <button onclick="abrirModalCrear()" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:var(--verde);color:#fff;border:none;border-radius:var(--radio-md);cursor:pointer;font-weight:600;font-size:14px;">
    <i class="fa-solid fa-plus"></i> Crear Cuenta
  </button>
</div>

<div class="table-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Nombre</th><th>Email</th><th>Etapa del Proceso</th><th>Activo</th><th>Registro</th><th>Acciones</th>
        </tr>
      </thead>
      <tbody id="clientesBody">
        <tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal crear cuenta -->
<div class="modal-overlay" id="modalCrear">
  <div class="modal-box">
    <h2 class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--verde);margin-right:8px;"></i>Crear Cuenta de Portal</h2>
    <div id="crearAlert" style="display:none;padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;"></div>
    <div class="form-group">
      <label>Nombre *</label>
      <input type="text" id="crearNombre" placeholder="Nombre completo">
    </div>
    <div class="form-group">
      <label>Email *</label>
      <input type="email" id="crearEmail" placeholder="correo@ejemplo.com">
    </div>
    <div class="form-group">
      <label>Lead asociado</label>
      <select id="crearLead">
        <option value="">Sin lead</option>
        <?php foreach ($leads as $l): ?>
          <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['nombre']) ?> (<?= htmlspecialchars($l['email']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Propiedad asociada</label>
      <select id="crearPropiedad">
        <option value="">Sin propiedad</option>
        <?php foreach ($propiedades as $p): ?>
          <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['titulo']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <p style="font-size:12px;color:#888;margin-bottom:20px;">Se generará una contraseña temporal y se enviará por correo al cliente.</p>
    <div style="display:flex;gap:12px;">
      <button class="btn-primary" onclick="crearCuenta()"><i class="fa-solid fa-check"></i> Crear y Enviar</button>
      <button class="btn-cancel" onclick="document.getElementById('modalCrear').style.display='none'">Cancelar</button>
    </div>
  </div>
</div>

<!-- Modal actualizar etapa -->
<div class="modal-overlay" id="modalEtapa">
  <div class="modal-box">
    <h2 class="modal-title"><i class="fa-solid fa-arrows-rotate" style="color:var(--verde);margin-right:8px;"></i>Actualizar Etapa</h2>
    <input type="hidden" id="etapaClienteId">
    <div class="form-group">
      <label>Nueva etapa</label>
      <select id="etapaSelect">
        <option>Primer contacto</option>
        <option>Visita realizada</option>
        <option>Propuesta enviada</option>
        <option>Contrato firmado</option>
        <option>Entrega</option>
      </select>
    </div>
    <div id="etapaAlert" style="display:none;padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;"></div>
    <div style="display:flex;gap:12px;">
      <button class="btn-primary" onclick="actualizarEtapa()"><i class="fa-solid fa-check"></i> Actualizar</button>
      <button class="btn-cancel" onclick="document.getElementById('modalEtapa').style.display='none'">Cancelar</button>
    </div>
  </div>
</div>

<!-- Modal subir documento -->
<div class="modal-overlay" id="modalDoc">
  <div class="modal-box">
    <h2 class="modal-title"><i class="fa-solid fa-file-arrow-up" style="color:var(--verde);margin-right:8px;"></i>Subir Documento</h2>
    <input type="hidden" id="docClienteId">
    <div class="form-group">
      <label>Nombre del documento *</label>
      <input type="text" id="docNombre" placeholder="Ej: Contrato de compraventa">
    </div>
    <div class="form-group">
      <label>Archivo PDF *</label>
      <input type="file" id="docArchivo" accept="application/pdf">
    </div>
    <div class="form-group">
      <label>Visible para el cliente</label>
      <select id="docVisible">
        <option value="1">Sí</option>
        <option value="0">No (solo admin)</option>
      </select>
    </div>
    <div id="docAlert" style="display:none;padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;"></div>
    <div style="display:flex;gap:12px;">
      <button class="btn-primary" onclick="subirDocumento()"><i class="fa-solid fa-upload"></i> Subir</button>
      <button class="btn-cancel" onclick="document.getElementById('modalDoc').style.display='none'">Cancelar</button>
    </div>
  </div>
</div>

<script>
const etapas = ['Primer contacto','Visita realizada','Propuesta enviada','Contrato firmado','Entrega'];
const etapaBadges = {
  'Primer contacto': 'badge-blue', 'Visita realizada': 'badge-orange',
  'Propuesta enviada': 'badge-purple', 'Contrato firmado': 'badge-gold', 'Entrega': 'badge-green'
};

function cargarClientes() {
  const tbody = document.getElementById('clientesBody');
  tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>';

  fetch('<?= BASE_URL ?>/api/clientes.php?action=list')
    .then(r => r.json())
    .then(d => {
      if (!d.success || !d.data.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Sin clientes registrados</td></tr>';
        return;
      }
      const etapaBadges = {
        'Primer contacto': 'badge-blue', 'Visita realizada': 'badge-orange',
        'Propuesta enviada': 'badge-purple', 'Contrato firmado': 'badge-gold', 'Entrega': 'badge-green'
      };
      tbody.innerHTML = d.data.map((c, index) => `
        <tr>
          <td style="font-weight:700;color:var(--verde);">#${index + 1}</td>
          <td><strong>${c.nombre}</strong></td>
          <td>${c.email}</td>
          <td><span class="badge ${etapaBadges[c.etapa_proceso] || 'badge-blue'}">${c.etapa_proceso}</span></td>
          <td>${c.activo ? '<span class="badge badge-green">Activo</span>' : '<span class="badge badge-red">Inactivo</span>'}</td>
          <td>${new Date(c.fecha_registro).toLocaleDateString('es-PE')}</td>
          <td>
            <div style="display:flex;gap:6px;">
              <button onclick='abrirModalEtapa(${c.id}, "${c.etapa_proceso}")' style="padding:5px 10px;background:rgba(46,186,114,0.1);border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:11px;color:var(--verde);font-weight:600;">
                <i class="fa-solid fa-arrows-rotate"></i> Etapa
              </button>
              <button onclick="abrirModalDoc(${c.id})" style="padding:5px 10px;background:rgba(52,152,219,0.1);border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:11px;color:#2980b9;font-weight:600;">
                <i class="fa-solid fa-file-arrow-up"></i> Doc
              </button>
              <button onclick="abrirModalMensaje(${c.id}, '${c.nombre}')" style="padding:5px 10px;background:rgba(201,162,39,0.1);border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:11px;color:#c9a227;font-weight:600;">
                <i class="fa-solid fa-envelope"></i> Msg
              </button>
            </div>
          </td>
        </tr>
      `).join('');
    }).catch(() => {
      tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#e74c3c;">Error al cargar datos</td></tr>';
    });
}

function abrirModalCrear() {
  document.getElementById('crearNombre').value = '';
  document.getElementById('crearEmail').value = '';
  document.getElementById('crearLead').value = '';
  document.getElementById('crearPropiedad').value = '';
  document.getElementById('crearAlert').style.display = 'none';
  document.getElementById('modalCrear').style.display = 'flex';
}

function crearCuenta() {
  const nombre     = document.getElementById('crearNombre').value.trim();
  const email      = document.getElementById('crearEmail').value.trim();
  const lead_id    = document.getElementById('crearLead').value || null;
  const prop_id    = document.getElementById('crearPropiedad').value || null;

  if (!nombre || !email) {
    showAlert('crearAlert', 'Nombre y email son requeridos.', 'error');
    return;
  }

  fetch('<?= BASE_URL ?>/api/clientes.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ nombre, email, lead_id, propiedad_id: prop_id })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      showAlert('crearAlert', 'Cuenta creada y credenciales enviadas por correo.', 'success');
      setTimeout(() => { document.getElementById('modalCrear').style.display = 'none'; location.reload(); }, 1500);
    } else {
      showAlert('crearAlert', d.error || 'Error al crear cuenta', 'error');
    }
  });
}

function abrirModalEtapa(id, etapaActual) {
  document.getElementById('etapaClienteId').value = id;
  document.getElementById('etapaSelect').value = etapaActual;
  document.getElementById('etapaAlert').style.display = 'none';
  document.getElementById('modalEtapa').style.display = 'flex';
}

function actualizarEtapa() {
  const id    = document.getElementById('etapaClienteId').value;
  const etapa = document.getElementById('etapaSelect').value;
  fetch('<?= BASE_URL ?>/api/clientes.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: parseInt(id), etapa_proceso: etapa })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      showAlert('etapaAlert', 'Etapa actualizada y correo enviado al cliente.', 'success');
      setTimeout(() => { document.getElementById('modalEtapa').style.display = 'none'; location.reload(); }, 1500);
    } else {
      showAlert('etapaAlert', d.error || 'Error', 'error');
    }
  });
}

function abrirModalDoc(id) {
  document.getElementById('docClienteId').value = id;
  document.getElementById('docNombre').value = '';
  document.getElementById('docArchivo').value = '';
  document.getElementById('docAlert').style.display = 'none';
  document.getElementById('modalDoc').style.display = 'flex';
}

function subirDocumento() {
  const id      = document.getElementById('docClienteId').value;
  const nombre  = document.getElementById('docNombre').value.trim();
  const archivo = document.getElementById('docArchivo').files[0];
  const visible = document.getElementById('docVisible').value;

  if (!nombre || !archivo) { showAlert('docAlert', 'Nombre y archivo son requeridos.', 'error'); return; }

  const fd = new FormData();
  fd.append('action', 'upload_doc');
  fd.append('cliente_id', id);
  fd.append('nombre', nombre);
  fd.append('visible_cliente', visible);
  fd.append('documento', archivo);

  fetch('<?= BASE_URL ?>/api/clientes.php?action=upload_doc', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => {
      if (d.success) {
        showAlert('docAlert', 'Documento subido correctamente.', 'success');
        setTimeout(() => document.getElementById('modalDoc').style.display = 'none', 1500);
      } else {
        showAlert('docAlert', d.error || 'Error al subir', 'error');
      }
    });
}

function showAlert(id, msg, type) {
  const el = document.getElementById(id);
  const colors = {
    success: 'background:rgba(46,186,114,0.1);color:#1a7a4a;border:1px solid rgba(46,186,114,0.3);',
    error:   'background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);'
  };
  el.style.cssText = `display:block;${colors[type]}padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;`;
  el.textContent = msg;
}

// ── Modal de mensajes ──────────────────────────────────────
function abrirModalMensaje(clienteId, clienteNombre) {
  document.getElementById('msgClienteId').value = clienteId;
  document.getElementById('msgClienteNombre').textContent = clienteNombre;
  document.getElementById('msgAsunto').value = '';
  document.getElementById('msgCuerpo').value = '';
  document.getElementById('msgAlert').style.display = 'none';
  quitarArchivoAdmin(); // resetear archivos al abrir
  document.getElementById('modalMensaje').style.display = 'flex';
  cargarHiloMensajes(clienteId);
}

function cargarHiloMensajes(clienteId) {
  const hilo = document.getElementById('hiloMensajes');
  hilo.innerHTML = '<div style="text-align:center;color:#aaa;font-size:13px;padding:16px;">Cargando...</div>';

  fetch(`<?= BASE_URL ?>/api/mensajes.php?cliente_id=${clienteId}`, { credentials: 'same-origin' })
    .then(r => r.json())
    .then(d => {
      if (!d.success || !d.data.length) {
        hilo.innerHTML = '<div style="text-align:center;color:#aaa;font-size:13px;padding:16px;"><i class="fa-regular fa-envelope" style="font-size:24px;display:block;margin-bottom:8px;color:#ddd;"></i>Sin mensajes aún.</div>';
        return;
      }
      hilo.innerHTML = d.data.map(m => {
        const esAsesor = m.remitente === 'asesor';
        const bg    = esAsesor ? '#e8f5ee' : '#e8f0fe';
        const color = esAsesor ? '#1a7a4a' : '#2980b9';
        const align = esAsesor ? 'flex-start' : 'flex-end';
        const nombre = esAsesor ? (m.nombre_asesor || 'Asesor') : 'Cliente';
        const fecha  = m.fecha ? new Date(m.fecha).toLocaleString('es-PE', {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'}) : '';
        return `<div style="display:flex;justify-content:${align};margin-bottom:8px;">
          <div style="max-width:80%;background:${bg};border-radius:10px;padding:10px 14px;border-left:3px solid ${color};">
            <div style="font-size:11px;font-weight:700;color:${color};margin-bottom:3px;">
              <i class="fa-solid ${esAsesor ? 'fa-user-tie' : 'fa-user'}" style="margin-right:4px;"></i>${escHtml(nombre)}
            </div>
            ${m.asunto ? `<div style="font-size:12px;font-weight:700;color:#1c1c1e;margin-bottom:3px;">${escHtml(m.asunto)}</div>` : ''}
            <div style="font-size:13px;color:#1c1c1e;line-height:1.6;white-space:pre-wrap;">${escHtml(m.cuerpo)}</div>
            ${m.archivo_ruta ? renderAdjuntoAdmin(m) : ''}
            <div style="font-size:11px;color:#aaa;margin-top:4px;text-align:right;">${fecha}</div>
          </div>
        </div>`;
      }).join('');
      hilo.scrollTop = hilo.scrollHeight;
    })
    .catch(() => {
      hilo.innerHTML = '<div style="text-align:center;color:#e74c3c;font-size:13px;padding:16px;">Error al cargar mensajes.</div>';
    });
}

let adminFiles = [];

function agregarArchivosAdmin() {
  const input = document.getElementById('msgArchivoAdmin');
  for (const file of input.files) adminFiles.push(file);
  input.value = '';
  renderPreviewAdmin();
}

function renderPreviewAdmin() {
  const preview = document.getElementById('previewAdmin');
  preview.innerHTML = '';
  adminFiles.forEach((file, idx) => {
    const div = document.createElement('div');
    div.style.cssText = 'display:inline-flex;align-items:center;gap:5px;padding:4px 10px;background:#e8f5ee;border-radius:20px;font-size:12px;font-weight:600;color:#1a7a4a;border:1px solid #b8e0c8;';
    const tipo  = file.type.toLowerCase();
    const icono = tipo.startsWith('image/') ? 'fa-image' : (tipo.includes('pdf') ? 'fa-file-pdf' : (tipo.includes('word')||tipo.includes('doc') ? 'fa-file-word' : (tipo.includes('excel')||tipo.includes('sheet') ? 'fa-file-excel' : 'fa-file')));
    const size  = file.size > 1048576 ? (file.size/1048576).toFixed(1)+'MB' : Math.round(file.size/1024)+'KB';
    div.innerHTML = `<i class="fa-solid ${icono}"></i>${escHtml(file.name.length>22?file.name.substring(0,20)+'...':file.name)} <span style="color:#aaa;font-weight:400;">(${size})</span><button onclick="quitarArchivoAdminIdx(${idx})" style="background:none;border:none;color:#e74c3c;cursor:pointer;font-size:11px;padding:0 2px;margin-left:2px;">✕</button>`;
    if (tipo.startsWith('image/')) {
      const reader = new FileReader();
      reader.onload = e => { const img = document.createElement('img'); img.src = e.target.result; img.style.cssText='width:28px;height:28px;object-fit:cover;border-radius:4px;'; div.insertBefore(img, div.firstChild); };
      reader.readAsDataURL(file);
    }
    preview.appendChild(div);
  });
}

function quitarArchivoAdminIdx(idx) { adminFiles.splice(idx,1); renderPreviewAdmin(); }
function quitarArchivoAdmin() { adminFiles=[]; document.getElementById('previewAdmin').innerHTML=''; }

function enviarMensaje() {
  const clienteId = document.getElementById('msgClienteId').value;
  const asunto    = document.getElementById('msgAsunto').value.trim();
  const cuerpo    = document.getElementById('msgCuerpo').value.trim();
  const archivos = adminFiles;
  const btn      = document.getElementById('btnEnviarMensaje');

  if (!cuerpo && archivos.length === 0) { showMsgAlert('Escribe un mensaje o adjunta un archivo.', 'error'); return; }

  btn.disabled = true;
  btn.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.4);border-top-color:white;border-radius:50%;animation:spin .7s linear infinite;"></span> Enviando...';

  const fd = new FormData();
  fd.append('cliente_id', clienteId);
  fd.append('asunto', asunto);
  fd.append('cuerpo', cuerpo);
  for (let i = 0; i < archivos.length; i++) fd.append('archivos[]', archivos[i]);

  fetch('<?= BASE_URL ?>/api/mensajes.php', {
    method: 'POST',
    credentials: 'same-origin',
    body: fd
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      showMsgAlert('Mensaje enviado y correo notificado al cliente.', 'success');
      document.getElementById('msgAsunto').value = '';
      document.getElementById('msgCuerpo').value = '';
      quitarArchivoAdmin();      cargarHiloMensajes(clienteId);
    } else {
      showMsgAlert(d.error || 'Error al enviar.', 'error');
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar';
  })
  .catch(() => {
    showMsgAlert('Error de conexión.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar';
  });
}

function showMsgAlert(msg, type) {
  const el = document.getElementById('msgAlert');
  const colors = {
    success: 'background:rgba(46,186,114,0.1);color:#1a7a4a;border:1px solid rgba(46,186,114,0.3);',
    error:   'background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);'
  };
  el.style.cssText = `display:block;${colors[type]}padding:10px 14px;border-radius:8px;font-size:13px;margin-top:8px;`;
  el.innerHTML = (type === 'success' ? '<i class="fa-solid fa-circle-check"></i> ' : '<i class="fa-solid fa-circle-exclamation"></i> ') + msg;
  setTimeout(() => el.style.display = 'none', 4000);
}

function renderAdjuntoAdmin(m) {
  let rutas   = tryParseJSON(m.archivo_ruta);
  let nombres = tryParseJSON(m.archivo_nombre);
  let tipos   = tryParseJSON(m.archivo_tipo);
  if (!Array.isArray(rutas)) { rutas=[rutas]; nombres=[nombres]; tipos=[tipos]; }
  return rutas.map((ruta, i) => {
    const url    = '<?= BASE_URL ?>/' + ruta;
    const nombre = escHtml(nombres[i] || 'Archivo');
    const tipo   = (tipos[i] || '').toLowerCase();
    if (tipo.startsWith('image/')) {
      return `<div style="margin-top:6px;"><img src="${url}" alt="${nombre}" style="max-width:200px;max-height:160px;border-radius:8px;cursor:pointer;" onclick="window.open(this.src)"></div>`;
    }
    const icono = tipo.includes('pdf')?'fa-file-pdf':(tipo.includes('word')||tipo.includes('doc')?'fa-file-word':(tipo.includes('excel')||tipo.includes('sheet')?'fa-file-excel':'fa-file'));
    return `<a href="${url}" target="_blank" style="display:inline-flex;align-items:center;gap:5px;margin-top:6px;padding:6px 10px;background:rgba(0,0,0,0.06);border-radius:7px;font-size:12px;font-weight:600;color:#333;text-decoration:none;">
      <i class="fa-solid ${icono}" style="color:#1a7a4a;"></i>${nombre} <i class="fa-solid fa-download" style="font-size:10px;color:#aaa;"></i></a>`;
  }).join('');
}

function tryParseJSON(val) {
  try { return JSON.parse(val); } catch(e) { return val; }
}

function escHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

cargarClientes();
</script>
<style>@keyframes spin { to { transform: rotate(360deg); } }</style>

<!-- Modal de mensajes con cliente -->
<div class="modal-overlay" id="modalMensaje" style="display:none;">
  <div class="modal-box" style="max-width:580px;padding:0;overflow:hidden;">
    <!-- Header -->
    <div style="background:linear-gradient(135deg,#0f5233,#1a7a4a);padding:20px 24px;display:flex;align-items:center;justify-content:space-between;">
      <div>
        <h2 style="font-family:Georgia,serif;font-size:18px;color:white;margin:0 0 3px;">
          <i class="fa-solid fa-envelope" style="margin-right:8px;"></i>Mensajes con cliente
        </h2>
        <p id="msgClienteNombre" style="font-size:13px;color:rgba(255,255,255,0.8);margin:0;"></p>
      </div>
      <button onclick="document.getElementById('modalMensaje').style.display='none'"
              style="background:rgba(255,255,255,0.2);border:none;border-radius:50%;width:32px;height:32px;cursor:pointer;color:white;font-size:16px;display:flex;align-items:center;justify-content:center;">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>
    <input type="hidden" id="msgClienteId">

    <!-- Hilo de mensajes -->
    <div id="hiloMensajes"
         style="height:260px;overflow-y:auto;padding:16px;background:#f8f9fb;display:flex;flex-direction:column;gap:8px;">
      <div style="text-align:center;color:#aaa;font-size:13px;padding:20px;">Cargando...</div>
    </div>

    <!-- Formulario de envío -->
    <div style="padding:16px 20px;border-top:1px solid #f0f0f5;background:white;">
      <div style="margin-bottom:10px;">
        <input type="text" id="msgAsunto" placeholder="Asunto (opcional)"
               style="width:100%;padding:9px 12px;border:2px solid #e8e8ef;border-radius:8px;font-size:13px;outline:none;font-family:inherit;transition:all .2s;"
               onfocus="this.style.borderColor='#1a7a4a'" onblur="this.style.borderColor='#e8e8ef'">
      </div>
      <textarea id="msgCuerpo" rows="3" placeholder="Escribe tu mensaje al cliente..."
                style="width:100%;padding:10px 12px;border:2px solid #e8e8ef;border-radius:8px;font-size:13px;outline:none;resize:vertical;font-family:inherit;transition:all .2s;min-height:80px;"
                onfocus="this.style.borderColor='#1a7a4a'" onblur="this.style.borderColor='#e8e8ef'"></textarea>
      <!-- Adjunto admin -->
      <div style="margin-top:8px;">
        <input type="file" id="msgArchivoAdmin" style="display:none;" multiple onchange="agregarArchivosAdmin()">
        <button type="button" onclick="document.getElementById('msgArchivoAdmin').click()"
                style="padding:7px 12px;background:#f0f0f5;border:1px dashed #ccc;border-radius:8px;font-size:12px;font-weight:600;color:#555;cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
          <i class="fa-solid fa-paperclip"></i> Adjuntar archivos
        </button>
        <div id="previewAdmin" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;"></div>
      </div>
      <div id="msgAlert" style="display:none;"></div>
      <div style="display:flex;gap:10px;margin-top:10px;justify-content:flex-end;">
        <button onclick="document.getElementById('modalMensaje').style.display='none'"
                style="padding:9px 18px;background:#f0f0f5;color:#666;border:none;border-radius:8px;font-size:13px;cursor:pointer;font-family:inherit;">
          Cerrar
        </button>
        <button onclick="enviarMensaje()" id="btnEnviarMensaje"
                style="padding:9px 20px;background:linear-gradient(135deg,#1a7a4a,#2eba72);color:white;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:7px;font-family:inherit;">
          <i class="fa-solid fa-paper-plane"></i> Enviar
        </button>
      </div>
    </div>
  </div>
</div>

</main></div></div>
</body></html>

