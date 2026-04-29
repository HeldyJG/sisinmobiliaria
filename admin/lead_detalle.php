<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: ' . BASE_URL . '/admin/leads.php'); exit; }

$stmt = $pdo->prepare("SELECT l.*, u.nombre AS agente_nombre, p.titulo AS propiedad_titulo FROM leads l LEFT JOIN usuarios u ON u.id = l.agente_id LEFT JOIN propiedades p ON p.id = l.propiedad_id WHERE l.id = ?");
$stmt->execute([$id]);
$lead = $stmt->fetch();
if (!$lead) { header('Location: ' . BASE_URL . '/admin/leads.php'); exit; }

$historial_stmt = $pdo->prepare("SELECT h.*, u.nombre AS autor FROM lead_historial h LEFT JOIN usuarios u ON u.id = h.usuario_id WHERE h.lead_id = ? ORDER BY h.fecha DESC");
$historial_stmt->execute([$id]);
$historial = $historial_stmt->fetchAll();

$agentes = $pdo->query("SELECT id, nombre FROM usuarios WHERE activo=1 ORDER BY nombre")->fetchAll();

$page_title = 'Lead: ' . htmlspecialchars($lead['nombre']);
require_once '../includes/sidebar.php';
?>
<style>
.lead-layout { display:grid; grid-template-columns:1fr 340px; gap:24px; }
@media (max-width:1023px) { .lead-layout { grid-template-columns:1fr; } }
.card { background:var(--blanco); border-radius:var(--radio-lg); padding:24px; box-shadow:var(--sombra-sm); }
.card-title { font-size:15px; font-weight:700; color:var(--gris-oscuro); margin-bottom:20px; display:flex; align-items:center; gap:8px; }
.info-row { display:flex; gap:8px; margin-bottom:10px; align-items:flex-start; }
.info-label { font-size:12px; font-weight:700; color:#888; min-width:100px; }
.info-value { font-size:14px; color:var(--gris-oscuro); }
.etapa-badge { display:inline-flex; align-items:center; padding:4px 12px; border-radius:20px; font-size:13px; font-weight:700; }
.historial-item { display:flex; gap:14px; padding:14px 0; border-bottom:1px solid #f0f0f5; }
.historial-item:last-child { border-bottom:none; }
.historial-icon { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0; }
.historial-icon.nota { background:rgba(52,152,219,0.12); color:#3498db; }
.historial-icon.cambio_etapa { background:rgba(46,186,114,0.12); color:var(--verde); }
.historial-icon.cita { background:rgba(201,162,39,0.12); color:var(--dorado); }
.historial-icon.documento { background:rgba(155,89,182,0.12); color:#9b59b6; }
.historial-desc { font-size:13px; color:var(--gris-oscuro); line-height:1.5; }
.historial-meta { font-size:11px; color:#aaa; margin-top:3px; }
.form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:16px; }
.form-group label { font-size:12px; font-weight:600; color:#888; }
.form-group textarea, .form-group select { padding:10px 14px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:14px; font-family:var(--font-sans); min-height:44px; }
.form-group textarea { min-height:80px; resize:vertical; }
.btn-primary { padding:10px 20px; background:var(--verde); color:#fff; border:none; border-radius:var(--radio-md); font-size:14px; font-weight:600; cursor:pointer; transition:var(--trans); }
.btn-primary:hover { background:var(--verde-oscuro); }
</style>

<div style="margin-bottom:20px;">
  <a href="<?= BASE_URL ?>/admin/leads.php" style="color:var(--verde);text-decoration:none;font-size:14px;">
    <i class="fa-solid fa-arrow-left"></i> Volver al Pipeline
  </a>
</div>

<div style="margin-bottom:20px;">
  <h1 style="font-family:var(--font-serif);font-size:24px;color:var(--gris-oscuro);margin:0 0 4px;"><?= htmlspecialchars($lead['nombre']) ?></h1>
  <p style="color:#888;font-size:14px;">Lead #<?= $id ?> · Registrado el <?= date('d/m/Y', strtotime($lead['fecha_registro'])) ?></p>
</div>

<div class="lead-layout">
  <!-- Historial -->
  <div>
    <div class="card" style="margin-bottom:20px;">
      <div class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--verde);"></i> Historial de Interacciones</div>
      <?php if ($historial): ?>
        <?php foreach ($historial as $h): ?>
        <div class="historial-item">
          <div class="historial-icon <?= $h['tipo'] ?>">
            <?php $icons = ['nota' => 'fa-note-sticky', 'cambio_etapa' => 'fa-arrows-rotate', 'cita' => 'fa-calendar', 'documento' => 'fa-file']; ?>
            <i class="fa-solid <?= $icons[$h['tipo']] ?? 'fa-circle' ?>"></i>
          </div>
          <div>
            <div class="historial-desc"><?= htmlspecialchars($h['descripcion']) ?></div>
            <div class="historial-meta">
              <?= $h['autor'] ? htmlspecialchars($h['autor']) . ' · ' : '' ?>
              <?= date('d/m/Y H:i', strtotime($h['fecha'])) ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="color:#aaa;font-size:14px;text-align:center;padding:20px;">Sin interacciones registradas.</p>
      <?php endif; ?>
    </div>

    <!-- Agregar nota -->
    <div class="card">
      <div class="card-title"><i class="fa-solid fa-pen-to-square" style="color:var(--dorado);"></i> Agregar Nota</div>
      <div id="noteAlert" style="display:none;padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:12px;font-size:13px;"></div>
      <div class="form-group">
        <label>Nota de seguimiento</label>
        <textarea id="notaTexto" placeholder="Escribe una nota sobre este lead..."></textarea>
      </div>
      <button class="btn-primary" onclick="agregarNota()">
        <i class="fa-solid fa-plus"></i> Agregar Nota
      </button>
    </div>
  </div>

  <!-- Panel lateral -->
  <div style="display:flex;flex-direction:column;gap:20px;">
    <!-- Info del lead -->
    <div class="card">
      <div class="card-title"><i class="fa-solid fa-user" style="color:var(--verde);"></i> Información</div>
      <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?= htmlspecialchars($lead['email']) ?></span></div>
      <div class="info-row"><span class="info-label">Teléfono</span><span class="info-value"><?= htmlspecialchars($lead['telefono'] ?? '—') ?></span></div>
      <div class="info-row"><span class="info-label">Fuente</span><span class="info-value"><?= htmlspecialchars($lead['fuente'] ?? '—') ?></span></div>
      <div class="info-row"><span class="info-label">Propiedad</span><span class="info-value"><?= htmlspecialchars($lead['propiedad_titulo'] ?? '—') ?></span></div>
      <div class="info-row">
        <span class="info-label">Etapa</span>
        <span class="etapa-badge" style="background:rgba(46,186,114,0.12);color:var(--verde);"><?= htmlspecialchars($lead['etapa']) ?></span>
      </div>
      <?php if ($lead['mensaje']): ?>
      <div style="margin-top:12px;padding:12px;background:var(--gris-claro);border-radius:var(--radio-sm);">
        <p style="font-size:13px;color:#666;margin:0;line-height:1.6;"><?= htmlspecialchars($lead['mensaje']) ?></p>
      </div>
      <?php endif; ?>
    </div>

    <!-- Asignar agente -->
    <div class="card">
      <div class="card-title"><i class="fa-solid fa-user-tie" style="color:var(--dorado);"></i> Agente Asignado</div>
      <div class="form-group">
        <label>Seleccionar agente</label>
        <select id="agenteSelect">
          <option value="">Sin asignar</option>
          <?php foreach ($agentes as $a): ?>
            <option value="<?= $a['id'] ?>" <?= $lead['agente_id'] == $a['id'] ? 'selected' : '' ?>><?= htmlspecialchars($a['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn-primary" onclick="asignarAgente()" style="width:100%;">
        <i class="fa-solid fa-save"></i> Guardar Asignación
      </button>
    </div>

    <!-- Cambiar etapa -->
    <div class="card">
      <div class="card-title"><i class="fa-solid fa-arrows-rotate" style="color:#9b59b6;"></i> Cambiar Etapa</div>
      <div class="form-group">
        <select id="etapaSelect">
          <?php foreach (['Nuevo','Contactado','En Negociación','Propuesta Enviada','Cerrado Ganado','Cerrado Perdido'] as $e): ?>
            <option value="<?= $e ?>" <?= $lead['etapa'] === $e ? 'selected' : '' ?>><?= $e ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn-primary" onclick="cambiarEtapa()" style="width:100%;background:#9b59b6;">
        <i class="fa-solid fa-check"></i> Actualizar Etapa
      </button>
    </div>
  </div>
</div>

<script>
const LEAD_ID = <?= $id ?>;

function agregarNota() {
  const texto = document.getElementById('notaTexto').value.trim();
  if (!texto) return;
  fetch('<?= BASE_URL ?>/api/leads.php?action=add_note', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'add_note', lead_id: LEAD_ID, descripcion: texto })
  })
  .then(r => r.json())
  .then(d => {
    const el = document.getElementById('noteAlert');
    if (d.success) {
      el.style.cssText = 'display:block;background:rgba(46,186,114,0.1);color:#1a7a4a;border:1px solid rgba(46,186,114,0.3);padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:12px;font-size:13px;';
      el.textContent = 'Nota agregada correctamente.';
      document.getElementById('notaTexto').value = '';
      setTimeout(() => location.reload(), 1000);
    } else {
      el.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:12px;font-size:13px;';
      el.textContent = d.error || 'Error al agregar nota';
    }
  });
}

function asignarAgente() {
  const agente_id = document.getElementById('agenteSelect').value;
  fetch('<?= BASE_URL ?>/api/leads.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'assign', lead_id: LEAD_ID, agente_id: parseInt(agente_id) || null })
  })
  .then(r => r.json())
  .then(d => { if (d.success) alert('Agente asignado correctamente.'); else alert(d.error); });
}

function cambiarEtapa() {
  const etapa = document.getElementById('etapaSelect').value;
  fetch('<?= BASE_URL ?>/api/leads.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: LEAD_ID, etapa: etapa })
  })
  .then(r => r.json())
  .then(d => { if (d.success) { alert('Etapa actualizada.'); location.reload(); } else alert(d.error); });
}
</script>

</main></div></div>
</body></html>

