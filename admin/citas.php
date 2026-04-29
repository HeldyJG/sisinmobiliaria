<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Citas';
require_once '../includes/sidebar.php';

// Mes actual para el calendario
$mes  = (int)($_GET['mes'] ?? date('n'));
$anio = (int)($_GET['anio'] ?? date('Y'));
if ($mes < 1) { $mes = 12; $anio--; }
if ($mes > 12) { $mes = 1; $anio++; }
$primerDia = mktime(0, 0, 0, $mes, 1, $anio);
$diasEnMes = (int)date('t', $primerDia);
$diaSemana = (int)date('w', $primerDia); // 0=dom
$meses_es = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$mes_label = $meses_es[$mes] . ' ' . $anio;
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.view-tabs { display:flex; gap:4px; background:var(--gris-claro); padding:4px; border-radius:var(--radio-md); }
.view-tab { padding:7px 16px; border-radius:var(--radio-sm); border:none; background:transparent; cursor:pointer; font-size:13px; font-weight:600; color:#888; transition:var(--trans); }
.view-tab.active { background:var(--blanco); color:var(--gris-oscuro); box-shadow:var(--sombra-sm); }
.calendar-nav { display:flex; align-items:center; gap:16px; margin-bottom:20px; }
.calendar-nav h2 { font-family:var(--font-serif); font-size:20px; color:var(--gris-oscuro); margin:0; }
.nav-btn { padding:8px 14px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); background:var(--blanco); cursor:pointer; font-size:13px; transition:var(--trans); }
.nav-btn:hover { background:var(--gris-claro); }
.calendar-grid { background:var(--blanco); border-radius:var(--radio-lg); box-shadow:var(--sombra-sm); overflow:hidden; }
.calendar-header { display:grid; grid-template-columns:repeat(7,1fr); }
.calendar-header div { padding:12px; text-align:center; font-size:12px; font-weight:700; color:#888; background:#f8f9fa; border-bottom:1px solid #eee; }
.calendar-body { display:grid; grid-template-columns:repeat(7,1fr); }
.cal-day { min-height:80px; padding:8px; border-right:1px solid #f0f0f5; border-bottom:1px solid #f0f0f5; position:relative; }
.cal-day:nth-child(7n) { border-right:none; }
.cal-day.empty { background:#fafafa; }
.cal-day.today { background:rgba(46,186,114,0.04); }
.cal-day-num { font-size:13px; font-weight:600; color:#666; margin-bottom:4px; }
.cal-day.today .cal-day-num { color:var(--verde); font-weight:800; }
.cal-event { font-size:11px; padding:2px 6px; border-radius:4px; margin-bottom:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; cursor:pointer; }
.cal-event.pendiente  { background:rgba(52,152,219,0.15); color:#2980b9; }
.cal-event.confirmada { background:rgba(46,186,114,0.15); color:#1a7a4a; }
.cal-event.cancelada  { background:rgba(231,76,60,0.1); color:#c0392b; }
.cal-event.reprogramada { background:rgba(230,126,34,0.1); color:#e67e22; }
.list-view { display:none; }
.list-view.active { display:block; }
.calendar-view.active { display:block; }
.calendar-view { display:none; }
.table-card { background:var(--blanco); border-radius:var(--radio-lg); box-shadow:var(--sombra-sm); overflow:hidden; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { background:#f8f9fa; padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:#888; text-transform:uppercase; border-bottom:1px solid #eee; white-space:nowrap; }
tbody td { padding:14px 16px; font-size:14px; color:var(--gris-oscuro); border-bottom:1px solid #f5f5f8; vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr:hover { background:#fafeff; }
.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.badge-blue   { background:rgba(52,152,219,0.12); color:#2980b9; }
.badge-green  { background:rgba(46,186,114,0.12); color:#1a7a4a; }
.badge-red    { background:rgba(231,76,60,0.1); color:#c0392b; }
.badge-orange { background:rgba(230,126,34,0.1); color:#e67e22; }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-calendar-check" style="color:var(--verde);margin-right:10px;"></i>Citas</h1>
  <div class="view-tabs">
    <button class="view-tab active" onclick="switchView('calendar', this)"><i class="fa-solid fa-calendar"></i> Calendario</button>
    <button class="view-tab" onclick="switchView('list', this)"><i class="fa-solid fa-list"></i> Lista</button>
  </div>
</div>

<!-- Vista Calendario -->
<div class="calendar-view active" id="calendarView">
  <div class="calendar-nav">
    <a href="?mes=<?= $mes - 1 ?>&anio=<?= $anio ?>" class="nav-btn"><i class="fa-solid fa-chevron-left"></i></a>
    <h2><?= $mes_label ?></h2>
    <a href="?mes=<?= $mes + 1 ?>&anio=<?= $anio ?>" class="nav-btn"><i class="fa-solid fa-chevron-right"></i></a>
    <a href="?mes=<?= date('n') ?>&anio=<?= date('Y') ?>" class="nav-btn">Hoy</a>
  </div>

  <div class="calendar-grid">
    <div class="calendar-header">
      <?php foreach (['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'] as $d): ?>
        <div><?= $d ?></div>
      <?php endforeach; ?>
    </div>
    <div class="calendar-body" id="calBody">
      <?php
      // Celdas vacías antes del primer día
      for ($i = 0; $i < $diaSemana; $i++) echo '<div class="cal-day empty"></div>';
      $hoy = date('Y-m-d');
      for ($d = 1; $d <= $diasEnMes; $d++) {
          $fecha = sprintf('%04d-%02d-%02d', $anio, $mes, $d);
          $isHoy = $fecha === $hoy;
          echo '<div class="cal-day' . ($isHoy ? ' today' : '') . '" data-fecha="' . $fecha . '">';
          echo '<div class="cal-day-num">' . $d . '</div>';
          echo '<div class="cal-events-' . $fecha . '"></div>';
          echo '</div>';
      }
      ?>
    </div>
  </div>
</div>

<!-- Vista Lista -->
<div class="list-view" id="listView">
  <div class="table-card">
    <div style="padding:16px 20px;border-bottom:1px solid #eee;display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <select id="filtroEstado" onchange="cargarLista()" style="padding:8px 12px;border:1px solid var(--gris-borde);border-radius:var(--radio-sm);font-size:13px;min-height:36px;">
        <option value="">Todos los estados</option>
        <option>Pendiente</option><option>Confirmada</option><option>Cancelada</option><option>Reprogramada</option>
      </select>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Referencia</th><th>Cliente</th><th>Servicio</th><th>Fecha</th><th>Estado</th><th>asesor</th><th>Acciones</th>
          </tr>
        </thead>
        <tbody id="citasBody">
          <tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal cambiar estado -->
<div id="modalEstado" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
  <div style="background:#fff;border-radius:var(--radio-lg);padding:28px;max-width:380px;width:90%;">
    <h3 style="margin:0 0 16px;font-family:var(--font-serif);">Actualizar Estado</h3>
    <input type="hidden" id="citaIdModal">
    <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:20px;">
      <?php foreach (['Confirmada','Reprogramada','Cancelada'] as $e): ?>
        <button onclick="actualizarEstado('<?= $e ?>')" style="padding:12px;border:1px solid var(--gris-borde);border-radius:var(--radio-sm);background:var(--blanco);cursor:pointer;font-size:14px;font-weight:600;text-align:left;transition:var(--trans);" onmouseover="this.style.background='var(--gris-claro)'" onmouseout="this.style.background='var(--blanco)'">
          <?= $e ?>
        </button>
      <?php endforeach; ?>
    </div>
    <button onclick="document.getElementById('modalEstado').style.display='none'" style="width:100%;padding:10px;border:1px solid #ddd;border-radius:var(--radio-sm);background:#fff;cursor:pointer;">Cancelar</button>
  </div>
</div>

<script>
function switchView(view, btn) {
  document.querySelectorAll('.view-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('calendarView').classList.toggle('active', view === 'calendar');
  document.getElementById('listView').classList.toggle('active', view === 'list');
  if (view === 'list') cargarLista();
}

// Cargar citas del mes en el calendario
fetch(`<?= BASE_URL ?>/api/citas.php?fecha_mes=<?= sprintf('%04d-%02d', $anio, $mes) ?>`)
  .then(r => r.json())
  .then(d => {
    if (!d.success) return;
    d.data.forEach(c => {
      const container = document.querySelector('.cal-events-' + c.fecha);
      if (!container) return;
      const ev = document.createElement('div');
      ev.className = 'cal-event ' + c.estado.toLowerCase();
      ev.textContent = c.nombre;
      ev.title = `${c.nombre} — ${c.tipo_servicio} (${c.estado})`;
      ev.onclick = () => abrirModal(c.id);
      container.appendChild(ev);
    });
  }).catch(() => {});

function cargarLista() {
  const estado = document.getElementById('filtroEstado').value;
  let url = '<?= BASE_URL ?>/api/citas.php';
  if (estado) url += `?estado=${encodeURIComponent(estado)}`;

  const tbody = document.getElementById('citasBody');
  tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>';

  fetch(url)
    .then(r => r.json())
    .then(d => {
      if (!d.success || !d.data.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Sin citas</td></tr>';
        return;
      }
      const badges = { 'Pendiente': 'badge-blue', 'Confirmada': 'badge-green', 'Cancelada': 'badge-red', 'Reprogramada': 'badge-orange' };
      tbody.innerHTML = d.data.map(c => `
        <tr>
          <td><strong style="color:var(--verde);">${c.numero_referencia}</strong></td>
          <td><strong>${c.nombre}</strong><br><small style="color:#888;">${c.email}</small></td>
          <td>${c.tipo_servicio}</td>
          <td>${new Date(c.fecha + 'T00:00:00').toLocaleDateString('es-PE', {day:'2-digit',month:'short',year:'numeric'})}</td>
          <td><span class="badge ${badges[c.estado] || ''}">${c.estado}</span></td>
          <td>${c.agente_nombre || '—'}</td>
          <td>
            <button onclick="abrirModal(${c.id})" style="padding:6px 12px;background:var(--gris-claro);border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:12px;font-weight:600;">
              <i class="fa-solid fa-pen"></i> Estado
            </button>
          </td>
        </tr>
      `).join('');
    }).catch(() => {});
}

function abrirModal(id) {
  document.getElementById('citaIdModal').value = id;
  document.getElementById('modalEstado').style.display = 'flex';
}

function actualizarEstado(estado) {
  const id = document.getElementById('citaIdModal').value;
  fetch('<?= BASE_URL ?>/api/citas.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: parseInt(id), estado })
  })
  .then(r => r.json())
  .then(d => {
    document.getElementById('modalEstado').style.display = 'none';
    if (d.success) { cargarLista(); location.reload(); }
    else alert(d.error);
  });
}
</script>

</main></div></div>
</body></html>

