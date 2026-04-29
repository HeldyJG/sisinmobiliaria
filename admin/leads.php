<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Leads / CRM';
require_once '../includes/sidebar.php';

// Propiedades disponibles para el selector del modal
$propiedades = $pdo->query("SELECT id, titulo FROM propiedades WHERE estado = 'Disponible' ORDER BY titulo")->fetchAll();
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.kanban-wrapper { overflow-x:auto; padding-bottom:16px; }
.kanban-board { display:flex; gap:16px; min-width:max-content; align-items:flex-start; }
.kanban-col { width:260px; flex-shrink:0; }
.kanban-col-header { padding:12px 16px; border-radius:var(--radio-md) var(--radio-md) 0 0; display:flex; align-items:center; justify-content:space-between; }
.kanban-col-header h3 { font-size:13px; font-weight:700; margin:0; color:#fff; }
.kanban-col-header .count { background:rgba(255,255,255,0.25); color:#fff; font-size:11px; padding:2px 8px; border-radius:20px; font-weight:700; }
.kanban-col-body { background:rgba(0,0,0,0.03); border-radius:0 0 var(--radio-md) var(--radio-md); min-height:200px; padding:8px; border:2px dashed transparent; transition:var(--trans); }
.kanban-col-body.drag-over { border-color:var(--verde); background:rgba(46,186,114,0.05); }
.lead-card { background:var(--blanco); border-radius:var(--radio-md); padding:14px; margin-bottom:8px; box-shadow:var(--sombra-sm); cursor:grab; transition:var(--trans); border-left:3px solid transparent; }
.lead-card:hover { box-shadow:var(--sombra-md); transform:translateY(-1px); }
.lead-card.dragging { opacity:0.5; cursor:grabbing; }
.lead-card-name { font-size:14px; font-weight:700; color:var(--gris-oscuro); margin-bottom:4px; }
.lead-card-phone { font-size:12px; color:#888; margin-bottom:6px; }
.lead-card-prop { font-size:12px; color:var(--verde); font-weight:600; margin-bottom:6px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.lead-card-meta { display:flex; align-items:center; justify-content:space-between; }
.lead-card-days { font-size:11px; color:#aaa; }
.lead-card-agent { font-size:11px; background:var(--gris-claro); padding:2px 8px; border-radius:20px; color:#666; }
.col-nuevo    { background:linear-gradient(135deg,#6c757d,#495057); }
.col-contactado { background:linear-gradient(135deg,#3498db,#2980b9); }
.col-negociacion { background:linear-gradient(135deg,#e67e22,#d35400); }
.col-propuesta { background:linear-gradient(135deg,#9b59b6,#8e44ad); }
.col-ganado   { background:linear-gradient(135deg,#27ae60,#1a7a4a); }
.col-perdido  { background:linear-gradient(135deg,#e74c3c,#c0392b); }
.card-nuevo    { border-left-color:#6c757d; }
.card-contactado { border-left-color:#3498db; }
.card-negociacion { border-left-color:#e67e22; }
.card-propuesta { border-left-color:#9b59b6; }
.card-ganado   { border-left-color:#27ae60; }
.card-perdido  { border-left-color:#e74c3c; }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-users" style="color:var(--verde);margin-right:10px;"></i>Pipeline CRM</h1>
  <div style="display:flex;gap:10px;align-items:center;">
    <select id="filtroAgente" onchange="cargarLeads()" style="padding:8px 12px;border:1px solid var(--gris-borde);border-radius:var(--radio-sm);font-size:13px;min-height:38px;">
      <option value="">Todos los agentes</option>
      <?php
      $agentes = $pdo->query("SELECT id, nombre FROM usuarios WHERE activo=1 ORDER BY nombre")->fetchAll();
      foreach ($agentes as $a): ?>
        <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <button onclick="abrirModalNuevoLead()" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:var(--verde);color:#fff;border:none;border-radius:var(--radio-md);cursor:pointer;font-weight:600;font-size:14px;">
      <i class="fa-solid fa-plus"></i> Nuevo Lead
    </button>
  </div>
</div>

<div class="kanban-wrapper">
  <div class="kanban-board" id="kanbanBoard">
    <?php
    $etapas = [
      'Nuevo'            => ['class' => 'col-nuevo',       'card' => 'card-nuevo'],
      'Contactado'       => ['class' => 'col-contactado',  'card' => 'card-contactado'],
      'En Negociación'   => ['class' => 'col-negociacion', 'card' => 'card-negociacion'],
      'Propuesta Enviada'=> ['class' => 'col-propuesta',   'card' => 'card-propuesta'],
      'Cerrado Ganado'   => ['class' => 'col-ganado',      'card' => 'card-ganado'],
      'Cerrado Perdido'  => ['class' => 'col-perdido',     'card' => 'card-perdido'],
    ];
    foreach ($etapas as $etapa => $cls): ?>
    <div class="kanban-col">
      <div class="kanban-col-header <?= $cls['class'] ?>">
        <h3><?= $etapa ?></h3>
        <span class="count" id="count-<?= md5($etapa) ?>">0</span>
      </div>
      <div class="kanban-col-body" id="col-<?= md5($etapa) ?>"
           data-etapa="<?= htmlspecialchars($etapa) ?>"
           ondragover="onDragOver(event)"
           ondragleave="onDragLeave(event)"
           ondrop="onDrop(event)">
        <div class="empty-col" style="text-align:center;padding:20px;color:#ccc;font-size:13px;">Sin leads</div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
let draggedLeadId = null;
let draggedCard   = null;

function cargarLeads() {
  const agente = document.getElementById('filtroAgente').value;
  let url = '<?= BASE_URL ?>/api/leads.php';
  if (agente) url += `?agente_id=${agente}`;

  fetch(url)
    .then(r => r.json())
    .then(d => {
      if (!d.success) return;
      // Limpiar columnas
      document.querySelectorAll('.kanban-col-body').forEach(col => {
        col.innerHTML = '<div class="empty-col" style="text-align:center;padding:20px;color:#ccc;font-size:13px;">Sin leads</div>';
      });
      document.querySelectorAll('.count').forEach(el => el.textContent = '0');

      const counts = {};
      d.data.forEach(lead => {
        const etapaKey = md5Like(lead.etapa);
        const col = document.getElementById('col-' + etapaKey);
        if (!col) return;
        const empty = col.querySelector('.empty-col');
        if (empty) empty.remove();

        counts[etapaKey] = (counts[etapaKey] || 0) + 1;

        const dias = daysSince(lead.fecha_registro);
        const card = document.createElement('div');
        card.className = 'lead-card card-' + slugify(lead.etapa);
        card.draggable = true;
        card.dataset.id = lead.id;
        card.innerHTML = `
          <div class="lead-card-name">${lead.nombre}</div>
          ${lead.telefono ? `<div class="lead-card-phone"><i class="fa-solid fa-phone" style="font-size:10px;"></i> ${lead.telefono}</div>` : ''}
          ${lead.propiedad_titulo ? `<div class="lead-card-prop"><i class="fa-solid fa-building" style="font-size:10px;"></i> ${lead.propiedad_titulo}</div>` : ''}
          <div class="lead-card-meta">
            <span class="lead-card-days">${dias}d</span>
            ${lead.agente_nombre ? `<span class="lead-card-agent">${lead.agente_nombre.split(' ')[0]}</span>` : ''}
          </div>
          <div style="margin-top:8px;">
            <a href="<?= BASE_URL ?>/admin/lead_detalle.php?id=${lead.id}" style="font-size:11px;color:var(--verde);text-decoration:none;font-weight:600;">Ver detalle →</a>
          </div>
        `;
        card.addEventListener('dragstart', e => {
          draggedLeadId = lead.id;
          draggedCard   = card;
          card.classList.add('dragging');
          e.dataTransfer.effectAllowed = 'move';
        });
        card.addEventListener('dragend', () => card.classList.remove('dragging'));
        col.appendChild(card);
      });

      Object.entries(counts).forEach(([key, val]) => {
        const el = document.getElementById('count-' + key);
        if (el) el.textContent = val;
      });
    }).catch(() => {});
}

function onDragOver(e) {
  e.preventDefault();
  e.currentTarget.classList.add('drag-over');
}
function onDragLeave(e) {
  e.currentTarget.classList.remove('drag-over');
}
function onDrop(e) {
  e.preventDefault();
  const col = e.currentTarget;
  col.classList.remove('drag-over');
  const nuevaEtapa = col.dataset.etapa;
  if (!draggedLeadId || !draggedCard) return;

  fetch('<?= BASE_URL ?>/api/leads.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: draggedLeadId, etapa: nuevaEtapa })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      const empty = col.querySelector('.empty-col');
      if (empty) empty.remove();
      col.appendChild(draggedCard);
      draggedCard.className = 'lead-card card-' + slugify(nuevaEtapa);
      cargarLeads(); // Recargar para actualizar contadores
    }
  }).catch(() => {});
}

function slugify(etapa) {
  const map = {
    'Nuevo': 'nuevo', 'Contactado': 'contactado', 'En Negociación': 'negociacion',
    'Propuesta Enviada': 'propuesta', 'Cerrado Ganado': 'ganado', 'Cerrado Perdido': 'perdido'
  };
  return map[etapa] || 'nuevo';
}

function md5Like(str) {
  // Simple hash para coincidir con PHP md5()
  // Usamos un mapa fijo
  const map = {
    'Nuevo': '<?= md5('Nuevo') ?>',
    'Contactado': '<?= md5('Contactado') ?>',
    'En Negociación': '<?= md5('En Negociación') ?>',
    'Propuesta Enviada': '<?= md5('Propuesta Enviada') ?>',
    'Cerrado Ganado': '<?= md5('Cerrado Ganado') ?>',
    'Cerrado Perdido': '<?= md5('Cerrado Perdido') ?>'
  };
  return map[str] || '';
}

function daysSince(dateStr) {
  const then = new Date(dateStr);
  const now  = new Date();
  return Math.floor((now - then) / (1000 * 60 * 60 * 24));
}

cargarLeads();
</script>

<!-- Modal Nuevo Lead -->
<style>
.nl-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:1000; align-items:center; justify-content:center; padding:16px; backdrop-filter:blur(4px); }
.nl-overlay.open { display:flex; }
.nl-modal { background:#fff; border-radius:20px; width:100%; max-width:560px; max-height:90vh; overflow-y:auto; box-shadow:0 40px 80px rgba(0,0,0,0.25); animation:slideModal .3s ease; }
.nl-header { padding:20px 28px; border-bottom:2px solid #f0f2f5; display:flex; align-items:center; gap:14px; position:sticky; top:0; background:#fff; z-index:1; border-radius:20px 20px 0 0; }
.nl-header-icon { width:44px; height:44px; border-radius:12px; background:linear-gradient(135deg,rgba(46,186,114,0.12),rgba(26,122,74,0.08)); display:flex; align-items:center; justify-content:center; font-size:18px; color:var(--verde); flex-shrink:0; }
.nl-header h2 { font-family:var(--font-serif); font-size:20px; margin:0; color:var(--gris-oscuro); }
.nl-header p { font-size:12px; color:#999; margin:2px 0 0; }
.nl-close { width:32px; height:32px; border-radius:50%; border:none; background:#f0f0f5; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:16px; color:#666; margin-left:auto; transition:all .2s; }
.nl-close:hover { background:#e8e8ef; color:#333; }
.nl-body { padding:24px 28px; }
.nl-section { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.2px; color:#aaa; margin:20px 0 12px; padding-bottom:6px; border-bottom:1px solid #f0f2f5; display:flex; align-items:center; gap:6px; }
.nl-section:first-child { margin-top:0; }
.nl-section i { font-size:12px; color:var(--verde); }
.nl-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px 18px; }
.nl-field { display:flex; flex-direction:column; gap:6px; }
.nl-field.full { grid-column:1/-1; }
.nl-field label { font-size:12px; font-weight:700; color:var(--gris-oscuro); }
.nl-field input, .nl-field select, .nl-field textarea { padding:10px 14px; border:2px solid #e8e8ef; border-radius:10px; font-size:14px; font-family:var(--font-sans); min-height:44px; transition:all .2s; background:#fafbfc; color:var(--gris-oscuro); }
.nl-field input:hover, .nl-field select:hover, .nl-field textarea:hover { border-color:#ccc; }
.nl-field input:focus, .nl-field select:focus, .nl-field textarea:focus { outline:none; border-color:var(--verde); box-shadow:0 0 0 4px rgba(46,186,114,0.1); background:#fff; }
.nl-field input::placeholder, .nl-field textarea::placeholder { color:#bbb; }
.nl-field textarea { min-height:80px; resize:vertical; }
.nl-field select { appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23888' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 12px center; padding-right:32px; cursor:pointer; }
.nl-footer { padding:16px 28px; border-top:2px solid #f0f2f5; display:flex; gap:10px; justify-content:flex-end; }
.nl-btn-cancel { padding:10px 22px; background:var(--blanco); color:var(--gris-oscuro); border:2px solid #e8e8ef; border-radius:10px; font-size:14px; font-weight:600; cursor:pointer; transition:all .2s; font-family:var(--font-sans); }
.nl-btn-cancel:hover { border-color:#ccc; background:#f8f9fb; }
.nl-btn-save { padding:10px 24px; background:linear-gradient(135deg,var(--verde),var(--verde-oscuro,#1a7a4a)); color:#fff; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; transition:all .25s; box-shadow:0 4px 14px rgba(46,186,114,0.3); display:flex; align-items:center; gap:8px; font-family:var(--font-sans); }
.nl-btn-save:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(46,186,114,0.4); }
.nl-btn-save:disabled { opacity:0.7; transform:none; cursor:not-allowed; }
@media (max-width:600px) { .nl-grid { grid-template-columns:1fr; } .nl-modal { max-width:100%; } }
</style>

<div class="nl-overlay" id="modalNuevoLead">
  <div class="nl-modal">
    <div class="nl-header">
      <div class="nl-header-icon"><i class="fa-solid fa-user-plus"></i></div>
      <div>
        <h2>Nuevo Lead</h2>
        <p>Registra un nuevo prospecto de cliente</p>
      </div>
      <button class="nl-close" onclick="cerrarModalLead()"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <div class="nl-body">
      <div id="nuevoLeadAlert" style="display:none;padding:10px 14px;border-radius:10px;margin-bottom:16px;font-size:13px;"></div>

      <div class="nl-section"><i class="fa-solid fa-user"></i> Datos del contacto</div>
      <div class="nl-grid">
        <div class="nl-field">
          <label>Nombre *</label>
          <input type="text" id="nlNombre" placeholder="Nombre completo">
        </div>
        <div class="nl-field">
          <label>Email *</label>
          <input type="email" id="nlEmail" placeholder="correo@ejemplo.com">
        </div>
        <div class="nl-field">
          <label>Teléfono</label>
          <input type="text" id="nlTelefono" placeholder="999 999 999">
        </div>
        <div class="nl-field">
          <label>Fuente</label>
          <select id="nlFuente">
            <option value="Manual">Manual</option>
            <option value="Web">Sitio Web</option>
            <option value="Referido">Referido</option>
            <option value="Facebook">Facebook</option>
            <option value="Instagram">Instagram</option>
            <option value="WhatsApp">WhatsApp</option>
            <option value="Otro">Otro</option>
          </select>
        </div>
      </div>

      <div class="nl-section"><i class="fa-solid fa-building"></i> Interés y asignación</div>
      <div class="nl-grid">
        <div class="nl-field">
          <label>Servicio de interés</label>
          <select id="nlServicio">
            <option value="">Seleccionar...</option>
            <option>Compra de propiedad</option>
            <option>Venta de propiedad</option>
            <option>Alquiler</option>
            <option>Tasación</option>
            <option>Asesoría de inversión</option>
            <option>Saneamiento legal</option>
          </select>
        </div>
        <div class="nl-field">
          <label>Propiedad de interés</label>
          <select id="nlPropiedad">
            <option value="">Ninguna</option>
            <?php foreach ($propiedades as $p): ?>
            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['titulo']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="nl-field">
          <label>Asesor asignado</label>
          <select id="nlAgente">
            <option value="">Sin asignar</option>
            <?php foreach ($agentes as $a): ?>
            <option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="nl-section"><i class="fa-solid fa-message"></i> Notas</div>
      <div class="nl-field full">
        <textarea id="nlNotas" rows="3" placeholder="Observaciones, comentarios del lead..."></textarea>
      </div>
    </div>

    <div class="nl-footer">
      <button class="nl-btn-cancel" onclick="cerrarModalLead()">Cancelar</button>
      <button class="nl-btn-save" id="btnGuardarLead" onclick="guardarNuevoLead()">
        <i class="fa-solid fa-plus"></i> Crear Lead
      </button>
    </div>
  </div>
</div>

<script>
function abrirModalNuevoLead() {
  document.getElementById('nlNombre').value = '';
  document.getElementById('nlEmail').value = '';
  document.getElementById('nlTelefono').value = '';
  document.getElementById('nlNotas').value = '';
  document.getElementById('nlFuente').selectedIndex = 0;
  document.getElementById('nlServicio').selectedIndex = 0;
  document.getElementById('nlPropiedad').selectedIndex = 0;
  document.getElementById('nlAgente').selectedIndex = 0;
  document.getElementById('nuevoLeadAlert').style.display = 'none';
  document.getElementById('modalNuevoLead').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function cerrarModalLead() {
  document.getElementById('modalNuevoLead').classList.remove('open');
  document.body.style.overflow = '';
}

function guardarNuevoLead() {
  const nombre = document.getElementById('nlNombre').value.trim();
  const email  = document.getElementById('nlEmail').value.trim();
  if (!nombre || !email) {
    const al = document.getElementById('nuevoLeadAlert');
    al.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;';
    al.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> El nombre y el email son obligatorios.';
    return;
  }
  const btn = document.getElementById('btnGuardarLead');
  btn.disabled = true;
  btn.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.4);border-top-color:white;border-radius:50%;animation:spin .7s linear infinite;"></span> Guardando...';

  const servicio = document.getElementById('nlServicio').value;
  const notas = document.getElementById('nlNotas').value.trim();
  let mensaje = '';
  if (servicio) mensaje += 'Servicio: ' + servicio;
  if (notas) mensaje += (mensaje ? '\n' : '') + notas;

  fetch('<?= BASE_URL ?>/api/leads.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      nombre:       nombre,
      email:        email,
      telefono:     document.getElementById('nlTelefono').value.trim(),
      fuente:       document.getElementById('nlFuente').value,
      mensaje:      mensaje,
      agente_id:    document.getElementById('nlAgente').value || null,
      propiedad_id: document.getElementById('nlPropiedad').value || null,
    })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      cerrarModalLead();
      cargarLeads();
      if (typeof showToast === 'function') showToast('Lead creado correctamente', 'success');
    } else {
      const al = document.getElementById('nuevoLeadAlert');
      al.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:10px 14px;border-radius:10px;font-size:13px;margin-bottom:16px;';
      al.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + (d.error || 'Error al crear lead');
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-plus"></i> Crear Lead';
  })
  .catch(() => {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-plus"></i> Crear Lead';
  });
}

// Cerrar modal con Escape o clic fuera
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') cerrarModalLead();
});
document.getElementById('modalNuevoLead').addEventListener('click', function(e) {
  if (e.target === this) cerrarModalLead();
});
</script>

</main></div></div>
</body></html>

