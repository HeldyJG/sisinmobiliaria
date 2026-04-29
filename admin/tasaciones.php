<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Tasaciones';
require_once '../includes/sidebar.php';
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.filters-bar { background:var(--blanco); border-radius:var(--radio-md); padding:16px 20px; box-shadow:var(--sombra-sm); margin-bottom:20px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
.filter-group { display:flex; flex-direction:column; gap:4px; }
.filter-group label { font-size:12px; font-weight:600; color:#888; }
.filter-group select { padding:8px 12px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:13px; min-height:36px; }
.table-card { background:var(--blanco); border-radius:var(--radio-lg); box-shadow:var(--sombra-sm); overflow:hidden; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { background:#f8f9fa; padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:#888; text-transform:uppercase; border-bottom:1px solid #eee; white-space:nowrap; }
tbody td { padding:14px 16px; font-size:14px; color:var(--gris-oscuro); border-bottom:1px solid #f5f5f8; vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr:hover { background:#fafeff; }
.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.badge-orange { background:rgba(230,126,34,0.1); color:#e67e22; }
.badge-blue   { background:rgba(52,152,219,0.12); color:#2980b9; }
.badge-green  { background:rgba(46,186,114,0.12); color:#1a7a4a; }
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
.modal-box { background:#fff; border-radius:var(--radio-lg); padding:32px; max-width:520px; width:90%; max-height:90vh; overflow-y:auto; }
.modal-title { font-family:var(--font-serif); font-size:20px; margin:0 0 20px; color:var(--gris-oscuro); }
.form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:16px; }
.form-group label { font-size:12px; font-weight:600; color:#888; }
.form-group input, .form-group textarea { padding:10px 14px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:14px; font-family:var(--font-sans); min-height:44px; }
.form-group textarea { min-height:80px; resize:vertical; }
.rango-ref { background:rgba(201,162,39,0.08); border:1px solid rgba(201,162,39,0.3); border-radius:var(--radio-sm); padding:12px 16px; margin-bottom:16px; font-size:13px; color:#7a5c00; }
.btn-primary { padding:11px 24px; background:var(--verde); color:#fff; border:none; border-radius:var(--radio-md); font-size:14px; font-weight:600; cursor:pointer; transition:var(--trans); }
.btn-cancel  { padding:11px 20px; background:var(--gris-claro); color:var(--gris-oscuro); border:1px solid var(--gris-borde); border-radius:var(--radio-md); font-size:14px; cursor:pointer; }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-scale-balanced" style="color:var(--verde);margin-right:10px;"></i>Tasaciones</h1>
</div>

<div class="filters-bar">
  <div class="filter-group">
    <label>Estado</label>
    <select id="filtroEstado" onchange="cargarTasaciones()">
      <option value="">Todos</option>
      <option>Pendiente</option><option>En Proceso</option><option>Completada</option>
    </select>
  </div>
</div>

<div class="table-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Solicitante</th><th>Tipo</th><th>Dirección</th><th>Área m²</th><th>Estado</th><th>Fecha</th><th>Acciones</th>
        </tr>
      </thead>
      <tbody id="tasacionesBody">
        <tr><td colspan="8" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal completar tasación -->
<div class="modal-overlay" id="modalCompletar">
  <div class="modal-box">
    <h2 class="modal-title"><i class="fa-solid fa-scale-balanced" style="color:var(--verde);margin-right:8px;"></i>Completar Tasación</h2>
    <input type="hidden" id="tasId">

    <div id="tasInfo" style="background:var(--gris-claro);border-radius:var(--radio-sm);padding:14px;margin-bottom:20px;font-size:13px;color:#555;"></div>

    <div class="rango-ref" id="rangoRef" style="display:none;">
      <i class="fa-solid fa-chart-line"></i> <strong>Rango referencial de mercado:</strong>
      <span id="rangoTexto"></span>
    </div>

    <div class="form-group">
      <label>Valor Estimado (S/) *</label>
      <input type="number" id="valorEstimado" min="0" step="0.01" placeholder="0.00">
    </div>
    <div class="form-group">
      <label>Observaciones</label>
      <textarea id="observaciones" placeholder="Notas sobre la tasación..."></textarea>
    </div>

    <div id="modalAlert" style="display:none;padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;"></div>

    <div style="display:flex;gap:12px;">
      <button class="btn-primary" onclick="completarTasacion()">
        <i class="fa-solid fa-check"></i> Completar y Enviar Informe
      </button>
      <button class="btn-cancel" onclick="cerrarModal()">Cancelar</button>
    </div>
  </div>
</div>

<script>
function cargarTasaciones() {
  const estado = document.getElementById('filtroEstado').value;
  let url = '<?= BASE_URL ?>/api/tasaciones.php';
  if (estado) url += `?estado=${encodeURIComponent(estado)}`;

  const tbody = document.getElementById('tasacionesBody');
  tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>';

  fetch(url)
    .then(r => r.json())
    .then(d => {
      if (!d.success || !d.data.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:40px;color:#aaa;">Sin solicitudes</td></tr>';
        return;
      }
      const badges = { 'Pendiente': 'badge-orange', 'En Proceso': 'badge-blue', 'Completada': 'badge-green' };
      tbody.innerHTML = d.data.map(t => `
        <tr>
          <td>#${t.id}</td>
          <td><strong>${t.nombre}</strong><br><small style="color:#888;">${t.email}</small></td>
          <td>${t.tipo_inmueble}</td>
          <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${t.direccion}</td>
          <td>${t.area_m2} m²</td>
          <td><span class="badge ${badges[t.estado] || ''}">${t.estado}</span></td>
          <td>${new Date(t.fecha_solicitud).toLocaleDateString('es-PE')}</td>
          <td>
            ${t.estado !== 'Completada' ? `
              <button onclick='abrirModal(${JSON.stringify(t)})' style="padding:6px 12px;background:var(--verde);color:#fff;border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:12px;font-weight:600;">
                <i class="fa-solid fa-check"></i> Completar
              </button>
            ` : `<span style="color:#aaa;font-size:12px;">Completada</span>`}
          </td>
        </tr>
      `).join('');
    }).catch(() => {});
}

function abrirModal(tas) {
  document.getElementById('tasId').value = tas.id;
  document.getElementById('valorEstimado').value = '';
  document.getElementById('observaciones').value = '';
  document.getElementById('modalAlert').style.display = 'none';
  document.getElementById('rangoRef').style.display = 'none';
  document.getElementById('tasInfo').innerHTML = `
    <strong>${tas.nombre}</strong> — ${tas.tipo_inmueble}<br>
    ${tas.direccion} · ${tas.area_m2} m² · ${tas.num_pisos} piso(s) · ${tas.antiguedad_anos} años
  `;
  document.getElementById('modalCompletar').style.display = 'flex';

  // Obtener rango referencial
  fetch(`<?= BASE_URL ?>/api/reportes.php?action=stats`)
    .then(r => r.json())
    .then(() => {
      // El rango se calcula en el backend al completar
    });
}

function cerrarModal() {
  document.getElementById('modalCompletar').style.display = 'none';
}

function completarTasacion() {
  const id    = document.getElementById('tasId').value;
  const valor = parseFloat(document.getElementById('valorEstimado').value);
  const obs   = document.getElementById('observaciones').value;

  if (!valor || valor <= 0) {
    const el = document.getElementById('modalAlert');
    el.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;';
    el.textContent = 'Ingresa un valor estimado válido.';
    return;
  }

  fetch('<?= BASE_URL ?>/api/tasaciones.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: parseInt(id), valor_estimado: valor, observaciones: obs })
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) {
      if (d.data?.rango_min) {
        const el = document.getElementById('rangoRef');
        el.style.display = 'block';
        document.getElementById('rangoTexto').textContent = ` S/ ${d.data.rango_min.toLocaleString('es-PE')} — S/ ${d.data.rango_max.toLocaleString('es-PE')}`;
      }
      cerrarModal();
      cargarTasaciones();
    } else {
      const el = document.getElementById('modalAlert');
      el.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;';
      el.textContent = d.error || 'Error al completar';
    }
  });
}

cargarTasaciones();
</script>

</main></div></div>
</body></html>

