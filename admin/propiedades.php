<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Propiedades';
require_once '../includes/sidebar.php';
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.filters-bar { background:var(--blanco); border-radius:var(--radio-md); padding:16px 20px; box-shadow:var(--sombra-sm); margin-bottom:20px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
.filter-group { display:flex; flex-direction:column; gap:4px; }
.filter-group label { font-size:12px; font-weight:600; color:#888; }
.filter-group select, .filter-group input { padding:8px 12px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:13px; min-height:36px; background:var(--blanco); }
.table-card { background:var(--blanco); border-radius:var(--radio-lg); box-shadow:var(--sombra-sm); overflow:hidden; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { background:#f8f9fa; padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:#888; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #eee; white-space:nowrap; }
tbody td { padding:14px 16px; font-size:14px; color:var(--gris-oscuro); border-bottom:1px solid #f5f5f8; vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr:hover { background:#fafeff; }
.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.badge-green  { background:rgba(46,186,114,0.12); color:#1a7a4a; }
.badge-red    { background:rgba(231,76,60,0.1); color:#c0392b; }
.badge-orange { background:rgba(230,126,34,0.1); color:#e67e22; }
.prop-img { width:52px; height:40px; object-fit:cover; border-radius:6px; background:#eee; }
.prop-img-placeholder { width:52px; height:40px; border-radius:6px; background:#eee; display:flex; align-items:center; justify-content:center; color:#ccc; font-size:18px; }
.pagination { display:flex; gap:8px; align-items:center; justify-content:center; padding:20px; }
.page-btn { padding:7px 14px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); background:var(--blanco); cursor:pointer; font-size:13px; transition:var(--trans); }
.page-btn:hover, .page-btn.active { background:var(--verde); color:var(--blanco); border-color:var(--verde); }
.empty-state { text-align:center; padding:60px 20px; color:#aaa; }
.empty-state i { font-size:48px; margin-bottom:12px; display:block; }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-building" style="color:var(--verde);margin-right:10px;"></i>Propiedades</h1>
  <a href="<?= BASE_URL ?>/admin/propiedad_form.php" class="btn-primary" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:var(--verde);color:#fff;border-radius:var(--radio-md);text-decoration:none;font-weight:600;font-size:14px;">
    <i class="fa-solid fa-plus"></i> Nueva Propiedad
  </a>
</div>

<!-- Filtros -->
<div class="filters-bar">
  <div class="filter-group">
    <label>Tipo</label>
    <select id="filtroTipo">
      <option value="">Todos</option>
      <option>Casa</option><option>Departamento</option><option>Terreno</option><option>Local</option>
    </select>
  </div>
  <div class="filter-group">
    <label>Estado</label>
    <select id="filtroEstado">
      <option value="">Todos</option>
      <option>Disponible</option><option>Vendido</option><option>Reservado</option>
    </select>
  </div>
  <div class="filter-group">
    <label>Precio mín.</label>
    <input type="number" id="filtroPrecioMin" placeholder="0" style="width:110px;">
  </div>
  <div class="filter-group">
    <label>Precio máx.</label>
    <input type="number" id="filtroPrecioMax" placeholder="Sin límite" style="width:110px;">
  </div>
  <button onclick="cargarPropiedades(1)" style="padding:8px 18px;background:var(--verde);color:#fff;border:none;border-radius:var(--radio-sm);cursor:pointer;font-weight:600;font-size:13px;min-height:36px;">
    <i class="fa-solid fa-search"></i> Filtrar
  </button>
  <button onclick="limpiarFiltros()" style="padding:8px 14px;background:var(--gris-claro);color:var(--gris-oscuro);border:1px solid var(--gris-borde);border-radius:var(--radio-sm);cursor:pointer;font-size:13px;min-height:36px;">
    Limpiar
  </button>
</div>

<!-- Tabla -->
<div class="table-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Imagen</th>
          <th>Título</th>
          <th>Tipo</th>
          <th>Precio</th>
          <th>Ubicación</th>
          <th>Estado</th>
          <th>asesor</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="propiedadesBody">
        <tr><td colspan="8" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>
      </tbody>
    </table>
  </div>
  <div class="pagination" id="paginacion"></div>
</div>

<!-- Modal confirmación eliminar -->
<div id="modalEliminar" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:var(--radio-lg);padding:32px;max-width:400px;width:90%;text-align:center;">
    <i class="fa-solid fa-triangle-exclamation" style="font-size:40px;color:#e74c3c;margin-bottom:16px;display:block;"></i>
    <h3 style="margin:0 0 8px;">¿Eliminar propiedad?</h3>
    <p style="color:#888;font-size:14px;margin-bottom:24px;">Esta acción eliminará la propiedad y todas sus imágenes. No se puede deshacer.</p>
    <div style="display:flex;gap:12px;justify-content:center;">
      <button onclick="cerrarModal()" style="padding:10px 24px;border:1px solid #ddd;border-radius:var(--radio-sm);background:#fff;cursor:pointer;font-size:14px;">Cancelar</button>
      <button id="btnConfirmarEliminar" style="padding:10px 24px;background:#e74c3c;color:#fff;border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:14px;font-weight:600;">Eliminar</button>
    </div>
  </div>
</div>

<script>
let currentPage = 1;
let propToDelete = null;

function cargarPropiedades(page = 1) {
  currentPage = page;
  const tipo      = document.getElementById('filtroTipo').value;
  const estado    = document.getElementById('filtroEstado').value;
  const precioMin = document.getElementById('filtroPrecioMin').value;
  const precioMax = document.getElementById('filtroPrecioMax').value;

  let url = `<?= BASE_URL ?>/api/propiedades.php?page=${page}`;
  if (tipo)      url += `&tipo=${encodeURIComponent(tipo)}`;
  if (estado)    url += `&estado=${encodeURIComponent(estado)}`;
  if (precioMin) url += `&precio_min=${precioMin}`;
  if (precioMax) url += `&precio_max=${precioMax}`;

  const tbody = document.getElementById('propiedadesBody');
  tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>';

  fetch(url)
    .then(r => r.json())
    .then(d => {
      if (!d.success) { tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:40px;color:#e74c3c;">Error al cargar datos</td></tr>'; return; }
      if (!d.data.length) {
        tbody.innerHTML = '<tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-building"></i>No se encontraron propiedades</div></td></tr>';
        document.getElementById('paginacion').innerHTML = '';
        return;
      }

      const estadoBadge = { 'Disponible': 'badge-green', 'Vendido': 'badge-red', 'Reservado': 'badge-orange' };
      tbody.innerHTML = d.data.map(p => `
        <tr>
          <td>${p.imagen_principal
            ? `<img src="<?= BASE_URL ?>/${p.imagen_principal}" class="prop-img" alt="${p.titulo}">`
            : `<div class="prop-img-placeholder"><i class="fa-solid fa-image"></i></div>`}
          </td>
          <td><strong>${p.titulo}</strong></td>
          <td>${p.tipo}</td>
          <td style="font-weight:700;color:var(--verde);">S/ ${parseFloat(p.precio).toLocaleString('es-PE')}</td>
          <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${p.ubicacion || '—'}</td>
          <td><span class="badge ${estadoBadge[p.estado] || ''}">${p.estado}</span></td>
          <td>${p.agente_nombre || '—'}</td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="<?= BASE_URL ?>/admin/propiedad_form.php?id=${p.id}" style="padding:6px 12px;background:var(--gris-claro);border-radius:var(--radio-sm);font-size:12px;color:var(--gris-oscuro);text-decoration:none;font-weight:600;">
                <i class="fa-solid fa-pen"></i>
              </a>
              <button onclick="confirmarEliminar(${p.id})" style="padding:6px 12px;background:rgba(231,76,60,0.1);border:none;border-radius:var(--radio-sm);font-size:12px;color:#e74c3c;cursor:pointer;font-weight:600;">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          </td>
        </tr>
      `).join('');

      // Paginación
      const pag = document.getElementById('paginacion');
      if (d.pages > 1) {
        let html = '';
        for (let i = 1; i <= d.pages; i++) {
          html += `<button class="page-btn ${i === page ? 'active' : ''}" onclick="cargarPropiedades(${i})">${i}</button>`;
        }
        pag.innerHTML = html;
      } else {
        pag.innerHTML = '';
      }
    }).catch(() => {
      tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:40px;color:#e74c3c;">Error de conexión</td></tr>';
    });
}

function limpiarFiltros() {
  document.getElementById('filtroTipo').value = '';
  document.getElementById('filtroEstado').value = '';
  document.getElementById('filtroPrecioMin').value = '';
  document.getElementById('filtroPrecioMax').value = '';
  cargarPropiedades(1);
}

function confirmarEliminar(id) {
  propToDelete = id;
  document.getElementById('modalEliminar').style.display = 'flex';
}

function cerrarModal() {
  document.getElementById('modalEliminar').style.display = 'none';
  propToDelete = null;
}

document.getElementById('btnConfirmarEliminar').addEventListener('click', function() {
  if (!propToDelete) return;
  fetch(`<?= BASE_URL ?>/api/propiedades.php?id=${propToDelete}`, { method: 'DELETE' })
    .then(r => r.json())
    .then(d => {
      cerrarModal();
      if (d.success) cargarPropiedades(currentPage);
      else alert('Error: ' + d.error);
    }).catch(() => alert('Error de conexión'));
});

cargarPropiedades(1);
</script>

</main></div></div>
</body></html>

