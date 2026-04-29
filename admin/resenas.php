<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Reseñas';
require_once '../includes/sidebar.php';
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
.badge-orange { background:rgba(230,126,34,0.1); color:#e67e22; }
.view-tabs { display:flex; gap:4px; background:var(--gris-claro); padding:4px; border-radius:var(--radio-md); }
.view-tab { padding:7px 16px; border-radius:var(--radio-sm); border:none; background:transparent; cursor:pointer; font-size:13px; font-weight:600; color:#888; transition:var(--trans); }
.view-tab.active { background:var(--blanco); color:var(--gris-oscuro); box-shadow:var(--sombra-sm); }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-star" style="color:#f1c40f;margin-right:10px;"></i>Reseñas de Clientes</h1>
  <div class="view-tabs">
    <button class="view-tab active" onclick="filtrar('pendiente',this)">Pendientes</button>
    <button class="view-tab" onclick="filtrar('aprobada',this)">Aprobadas</button>
    <button class="view-tab" onclick="filtrar('todas',this)">Todas</button>
  </div>
</div>

<div class="table-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Servicio</th>
          <th>Ciudad</th>
          <th>Calificación</th>
          <th>Comentario</th>
          <th>Estado</th>
          <th>Fecha</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="resenasBody">
        <tr><td colspan="10" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<script>
let filtroActual = 'pendiente';

function filtrar(tipo, btn) {
  filtroActual = tipo;
  document.querySelectorAll('.view-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  cargar();
}

function cargar() {
  const tbody = document.getElementById('resenasBody');
  tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>';

  fetch('<?= BASE_URL ?>/api/resenas.php?admin=1&filtro=' + filtroActual)
    .then(r => r.json())
    .then(d => {
      if (!d.success || !d.data.length) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:40px;color:#aaa;"><i class="fa-regular fa-star" style="font-size:28px;display:block;margin-bottom:8px;color:#ddd;"></i>No hay reseñas en esta categoría.</td></tr>';
        return;
      }

      tbody.innerHTML = d.data.map((r, i) => {
        const estrellas = Array.from({length:5}, (_,j) =>
          `<i class="fa-solid fa-star" style="color:${j < r.calificacion ? '#f1c40f' : '#ddd'};font-size:12px;"></i>`
        ).join('');

        const badge = r.aprobada == 1
          ? '<span class="badge badge-green"><i class="fa-solid fa-check" style="margin-right:4px;"></i>Aprobada</span>'
          : '<span class="badge badge-orange"><i class="fa-solid fa-clock" style="margin-right:4px;"></i>Pendiente</span>';

        const comentario = r.comentario.length > 60
          ? escHtml(r.comentario.substring(0,60)) + '...'
          : escHtml(r.comentario);

        const fecha = new Date(r.fecha).toLocaleDateString('es-PE', {day:'2-digit', month:'short', year:'numeric'});

        const btnEstado = r.aprobada == 1
          ? `<button onclick="cambiarEstado(${r.id},0)" style="padding:5px 10px;background:rgba(231,76,60,0.1);color:#c0392b;border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:11px;font-weight:600;"><i class="fa-solid fa-eye-slash"></i> Ocultar</button>`
          : `<button onclick="cambiarEstado(${r.id},1)" style="padding:5px 10px;background:rgba(46,186,114,0.1);color:#1a7a4a;border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:11px;font-weight:600;"><i class="fa-solid fa-check"></i> Aprobar</button>`;

        return `<tr>
          <td><strong style="color:var(--verde);">#${i+1}</strong></td>
          <td><strong>${escHtml(r.nombre)}</strong></td>
          <td style="color:#888;font-size:13px;">${escHtml(r.email)}</td>
          <td>${r.tipo_servicio ? escHtml(r.tipo_servicio) : '<span style="color:#ccc;">—</span>'}</td>
          <td>${r.ciudad ? escHtml(r.ciudad) : '<span style="color:#ccc;">—</span>'}</td>
          <td>${estrellas}</td>
          <td style="max-width:200px;font-size:13px;color:#555;">"${comentario}"</td>
          <td>${badge}</td>
          <td style="font-size:13px;color:#888;">${fecha}</td>
          <td>
            <div style="display:flex;gap:6px;">
              ${btnEstado}
              <button onclick="eliminar(${r.id})" style="padding:5px 10px;background:rgba(231,76,60,0.1);color:#c0392b;border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:11px;font-weight:600;"><i class="fa-solid fa-trash"></i></button>
            </div>
          </td>
        </tr>`;
      }).join('');
    })
    .catch(() => {
      document.getElementById('resenasBody').innerHTML = '<tr><td colspan="10" style="text-align:center;padding:40px;color:#e74c3c;">Error al cargar reseñas.</td></tr>';
    });
}

function cambiarEstado(id, aprobada) {
  fetch('<?= BASE_URL ?>/api/resenas.php', {
    method: 'PUT',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({id, aprobada})
  }).then(() => cargar());
}

function eliminar(id) {
  if (!confirm('¿Eliminar esta reseña?')) return;
  fetch('<?= BASE_URL ?>/api/resenas.php?id=' + id, { method: 'DELETE' })
    .then(() => cargar());
}

function escHtml(str) {
  return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

cargar();
</script>

</main></div></div>
</body></html>
