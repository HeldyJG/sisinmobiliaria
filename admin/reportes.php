<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente']);
$page_title = 'Reportes';
require_once '../includes/sidebar.php';
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:16px; margin-bottom:28px; }
.stat-card { background:var(--blanco); border-radius:var(--radio-lg); padding:20px; box-shadow:var(--sombra-sm); display:flex; align-items:center; gap:14px; }
.stat-icon { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.stat-icon.green  { background:rgba(46,186,114,0.12); color:var(--verde); }
.stat-icon.gold   { background:rgba(201,162,39,0.12); color:var(--dorado); }
.stat-icon.blue   { background:rgba(52,152,219,0.12); color:#3498db; }
.stat-icon.orange { background:rgba(230,126,34,0.12); color:var(--naranja); }
.stat-value { font-size:26px; font-weight:800; color:var(--gris-oscuro); line-height:1; }
.stat-label { font-size:12px; color:#888; margin-top:3px; }
.charts-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-bottom:28px; }
@media (max-width:1023px) { .charts-grid { grid-template-columns:1fr; } }
.card { background:var(--blanco); border-radius:var(--radio-lg); padding:24px; box-shadow:var(--sombra-sm); }
.card-title { font-size:15px; font-weight:700; color:var(--gris-oscuro); margin-bottom:20px; display:flex; align-items:center; gap:8px; }
.export-form { display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
.form-group { display:flex; flex-direction:column; gap:4px; }
.form-group label { font-size:12px; font-weight:600; color:#888; }
.form-group input, .form-group select { padding:9px 12px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:13px; min-height:38px; }
.btn-export { padding:9px 20px; background:var(--verde); color:#fff; border:none; border-radius:var(--radio-sm); font-size:13px; font-weight:600; cursor:pointer; min-height:38px; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
.btn-export:hover { background:var(--verde-oscuro); }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-chart-bar" style="color:var(--verde);margin-right:10px;"></i>Reportes y Estadísticas</h1>
</div>

<!-- Stats en tiempo real -->
<div class="stats-grid" id="statsGrid">
  <div class="stat-card">
    <div class="stat-icon green"><i class="fa-solid fa-users"></i></div>
    <div><div class="stat-value" id="statLeads">—</div><div class="stat-label">Total Leads</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon gold"><i class="fa-solid fa-building"></i></div>
    <div><div class="stat-value" id="statProps">—</div><div class="stat-label">Propiedades Disponibles</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue"><i class="fa-solid fa-calendar-check"></i></div>
    <div><div class="stat-value" id="statCitas">—</div><div class="stat-label">Citas este Mes</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon orange"><i class="fa-solid fa-percent"></i></div>
    <div><div class="stat-value" id="statTasa">—</div><div class="stat-label">Tasa de Conversión</div></div>
  </div>
</div>

<!-- Gráficos -->
<div class="charts-grid">
  <div class="card">
    <div class="card-title"><i class="fa-solid fa-chart-bar" style="color:var(--verde);"></i> Leads por Mes (últimos 6 meses)</div>
    <canvas id="leadsChart" height="240"></canvas>
  </div>
  <div class="card">
    <div class="card-title"><i class="fa-solid fa-chart-pie" style="color:var(--dorado);"></i> Distribución por Fuente</div>
    <canvas id="fuentesChart" height="240"></canvas>
    <div id="fuentesLegend" style="margin-top:16px;display:flex;flex-wrap:wrap;gap:8px;"></div>
  </div>
</div>

<!-- Exportar CSV -->
<div class="card">
  <div class="card-title"><i class="fa-solid fa-file-csv" style="color:#27ae60;"></i> Exportar CSV</div>
  <div class="export-form">
    <div class="form-group">
      <label>Tipo de reporte</label>
      <select id="tipoReporte">
        <option value="csv_leads">Leads</option>
        <option value="csv_propiedades">Propiedades</option>
      </select>
    </div>
    <div class="form-group">
      <label>Fecha inicio</label>
      <input type="date" id="fechaInicio">
    </div>
    <div class="form-group">
      <label>Fecha fin</label>
      <input type="date" id="fechaFin" value="<?= date('Y-m-d') ?>">
    </div>
    <button class="btn-export" onclick="exportarCSV()">
      <i class="fa-solid fa-download"></i> Descargar CSV
    </button>
  </div>
</div>

<script>
const COLORS = ['#1a7a4a','#c9a227','#3498db','#e67e22','#9b59b6','#e74c3c','#1abc9c','#34495e'];

// Cargar stats
fetch('<?= BASE_URL ?>/api/reportes.php?action=stats')
  .then(r => r.json())
  .then(d => {
    if (!d.success) return;
    const s = d.data;
    document.getElementById('statLeads').textContent = s.total_leads;
    document.getElementById('statCitas').textContent = s.citas_mes;
    document.getElementById('statTasa').textContent  = s.tasa_conversion + '%';
    const disp = s.propiedades.find(p => p.estado === 'Disponible');
    document.getElementById('statProps').textContent = disp ? disp.total : 0;
  }).catch(() => {});

// Gráfico leads por mes
fetch('<?= BASE_URL ?>/api/reportes.php?action=leads_por_mes')
  .then(r => r.json())
  .then(d => {
    if (!d.success) return;
    drawBarChart('leadsChart', d.data.map(r => r.mes_label), d.data.map(r => parseInt(r.total)));
  }).catch(() => {});

// Gráfico fuentes
fetch('<?= BASE_URL ?>/api/reportes.php?action=fuentes_leads')
  .then(r => r.json())
  .then(d => {
    if (!d.success || !d.data.length) return;
    drawPieChart('fuentesChart', d.data.map(r => r.fuente), d.data.map(r => parseInt(r.total)));
    const legend = document.getElementById('fuentesLegend');
    d.data.forEach((r, i) => {
      legend.innerHTML += `<div style="display:flex;align-items:center;gap:6px;font-size:12px;color:#555;">
        <div style="width:12px;height:12px;border-radius:3px;background:${COLORS[i % COLORS.length]};flex-shrink:0;"></div>
        ${r.fuente} (${r.porcentaje}%)
      </div>`;
    });
  }).catch(() => {});

function drawBarChart(canvasId, labels, values) {
  const canvas = document.getElementById(canvasId);
  const ctx = canvas.getContext('2d');
  const W = canvas.offsetWidth || 500;
  const H = 240;
  canvas.width = W; canvas.height = H;
  const pad = { top: 20, right: 20, bottom: 40, left: 44 };
  const cW = W - pad.left - pad.right;
  const cH = H - pad.top - pad.bottom;
  const maxVal = Math.max(...values, 1);
  const barW = Math.floor(cW / labels.length * 0.55);
  const gap   = Math.floor(cW / labels.length);

  ctx.clearRect(0, 0, W, H);
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H);

  for (let i = 0; i <= 4; i++) {
    const y = pad.top + cH - (cH / 4 * i);
    ctx.strokeStyle = '#eee'; ctx.lineWidth = 1;
    ctx.beginPath(); ctx.moveTo(pad.left, y); ctx.lineTo(pad.left + cW, y); ctx.stroke();
    ctx.fillStyle = '#aaa'; ctx.font = '11px DM Sans, sans-serif'; ctx.textAlign = 'right';
    ctx.fillText(Math.round(maxVal / 4 * i), pad.left - 6, y + 4);
  }

  labels.forEach((label, i) => {
    const x = pad.left + gap * i + (gap - barW) / 2;
    const bH = values[i] / maxVal * cH;
    const y  = pad.top + cH - bH;
    const grad = ctx.createLinearGradient(0, y, 0, y + bH);
    grad.addColorStop(0, '#2eba72'); grad.addColorStop(1, '#1a7a4a');
    ctx.fillStyle = grad;
    ctx.beginPath(); ctx.roundRect(x, y, barW, bH, [4, 4, 0, 0]); ctx.fill();
    ctx.fillStyle = '#333'; ctx.font = 'bold 11px DM Sans, sans-serif'; ctx.textAlign = 'center';
    ctx.fillText(values[i], x + barW / 2, y - 5);
    ctx.fillStyle = '#888'; ctx.font = '11px DM Sans, sans-serif';
    ctx.fillText(label, x + barW / 2, pad.top + cH + 18);
  });
}

function drawPieChart(canvasId, labels, values) {
  const canvas = document.getElementById(canvasId);
  const ctx = canvas.getContext('2d');
  const W = canvas.offsetWidth || 400;
  const H = 240;
  canvas.width = W; canvas.height = H;
  const total = values.reduce((a, b) => a + b, 0);
  if (!total) return;
  const cx = W / 2, cy = H / 2, r = Math.min(cx, cy) - 20;
  let startAngle = -Math.PI / 2;

  ctx.clearRect(0, 0, W, H);
  ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, W, H);

  values.forEach((val, i) => {
    const slice = (val / total) * 2 * Math.PI;
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.arc(cx, cy, r, startAngle, startAngle + slice);
    ctx.closePath();
    ctx.fillStyle = COLORS[i % COLORS.length];
    ctx.fill();
    ctx.strokeStyle = '#fff'; ctx.lineWidth = 2; ctx.stroke();
    startAngle += slice;
  });

  // Círculo central (donut)
  ctx.beginPath(); ctx.arc(cx, cy, r * 0.55, 0, 2 * Math.PI);
  ctx.fillStyle = '#fff'; ctx.fill();
  ctx.fillStyle = '#333'; ctx.font = 'bold 16px DM Sans, sans-serif'; ctx.textAlign = 'center';
  ctx.fillText(total, cx, cy + 6);
  ctx.fillStyle = '#aaa'; ctx.font = '11px DM Sans, sans-serif';
  ctx.fillText('leads', cx, cy + 20);
}

function exportarCSV() {
  const tipo  = document.getElementById('tipoReporte').value;
  const ini   = document.getElementById('fechaInicio').value;
  const fin   = document.getElementById('fechaFin').value;
  let url = `<?= BASE_URL ?>/api/reportes.php?action=${tipo}`;
  if (ini) url += `&fecha_inicio=${ini}`;
  if (fin) url += `&fecha_fin=${fin}`;
  window.location.href = url;
}
</script>

</main></div></div>
</body></html>

