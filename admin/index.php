<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);
$page_title = 'Dashboard';
require_once '../includes/sidebar.php';
?>
<style>
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 28px; }
.stat-card { background: var(--blanco); border-radius: var(--radio-lg); padding: 24px; box-shadow: var(--sombra-sm); display: flex; align-items: center; gap: 16px; }
.stat-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
.stat-icon.green  { background: rgba(46,186,114,0.12); color: var(--verde); }
.stat-icon.gold   { background: rgba(201,162,39,0.12); color: var(--dorado); }
.stat-icon.blue   { background: rgba(52,152,219,0.12); color: #3498db; }
.stat-icon.orange { background: rgba(230,126,34,0.12); color: var(--naranja); }
.stat-value { font-size: 28px; font-weight: 800; color: var(--gris-oscuro); line-height: 1; }
.stat-label { font-size: 13px; color: #888; margin-top: 4px; }
.dashboard-grid { display: grid; grid-template-columns: 1fr 340px; gap: 24px; }
@media (max-width: 1023px) { .dashboard-grid { grid-template-columns: 1fr; } }
.card { background: var(--blanco); border-radius: var(--radio-lg); padding: 24px; box-shadow: var(--sombra-sm); }
.card-title { font-size: 16px; font-weight: 700; color: var(--gris-oscuro); margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
.notif-feed-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f5; align-items: flex-start; }
.notif-feed-item:last-child { border-bottom: none; }
.notif-feed-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--verde); flex-shrink: 0; margin-top: 5px; }
.notif-feed-dot.read { background: #ddd; }
.notif-feed-text { font-size: 13px; color: var(--gris-oscuro); line-height: 1.5; }
.notif-feed-time { font-size: 11px; color: #aaa; margin-top: 2px; }
.quick-links { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; }
.quick-link { display: flex; flex-direction: column; align-items: center; gap: 8px; padding: 16px; background: var(--gris-claro); border-radius: var(--radio-md); text-decoration: none; color: var(--gris-oscuro); font-size: 13px; font-weight: 600; transition: var(--trans); text-align: center; }
.quick-link:hover { background: rgba(46,186,114,0.1); color: var(--verde); }
.quick-link i { font-size: 20px; }
</style>

<div style="margin-bottom:24px;">
  <h1 style="font-family:var(--font-serif);font-size:26px;color:var(--gris-oscuro);margin:0 0 4px;">Dashboard</h1>
  <p style="color:#888;font-size:14px;">Bienvenido, <?= htmlspecialchars($user_name) ?>. Aquí tienes el resumen del día.</p>
</div>

<!-- Stats -->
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

<div class="dashboard-grid">
  <!-- Gráfico leads por mes -->
  <div class="card">
    <div class="card-title"><i class="fa-solid fa-chart-bar" style="color:var(--verde);"></i> Leads por Mes (últimos 6 meses)</div>
    <canvas id="leadsChart" height="220"></canvas>
  </div>

  <!-- Panel derecho -->
  <div style="display:flex;flex-direction:column;gap:20px;">
    <!-- Notificaciones recientes -->
    <div class="card">
      <div class="card-title"><i class="fa-solid fa-bell" style="color:var(--dorado);"></i> Actividad Reciente</div>
      <div id="notifFeed"><p style="color:#aaa;font-size:13px;">Cargando...</p></div>
    </div>

    <!-- Accesos rápidos -->
    <div class="card">
      <div class="card-title"><i class="fa-solid fa-bolt" style="color:var(--naranja);"></i> Accesos Rápidos</div>
      <div class="quick-links">
        <a href="<?= BASE_URL ?>/admin/propiedades.php" class="quick-link"><i class="fa-solid fa-building"></i>Propiedades</a>
        <a href="<?= BASE_URL ?>/admin/leads.php" class="quick-link"><i class="fa-solid fa-users"></i>Leads</a>
        <a href="<?= BASE_URL ?>/admin/citas.php" class="quick-link"><i class="fa-solid fa-calendar"></i>Citas</a>
        <a href="<?= BASE_URL ?>/admin/tasaciones.php" class="quick-link"><i class="fa-solid fa-scale-balanced"></i>Tasaciones</a>
      </div>
    </div>
  </div>
</div>

<script>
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

// Cargar leads por mes y dibujar gráfico
fetch('<?= BASE_URL ?>/api/reportes.php?action=leads_por_mes')
  .then(r => r.json())
  .then(d => {
    if (!d.success) return;
    const data = d.data;
    const canvas = document.getElementById('leadsChart');
    const ctx = canvas.getContext('2d');
    const labels = data.map(r => r.mes_label);
    const values = data.map(r => parseInt(r.total));
    const maxVal = Math.max(...values, 1);
    const W = canvas.offsetWidth || 600;
    const H = 220;
    canvas.width = W;
    canvas.height = H;
    const pad = { top: 20, right: 20, bottom: 40, left: 40 };
    const chartW = W - pad.left - pad.right;
    const chartH = H - pad.top - pad.bottom;
    const barW = Math.floor(chartW / labels.length * 0.6);
    const gap   = Math.floor(chartW / labels.length);

    ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = '#f0f2f5';
    ctx.fillRect(0, 0, W, H);

    // Líneas guía
    ctx.strokeStyle = '#e0e0e8';
    ctx.lineWidth = 1;
    for (let i = 0; i <= 4; i++) {
      const y = pad.top + chartH - (chartH / 4 * i);
      ctx.beginPath(); ctx.moveTo(pad.left, y); ctx.lineTo(pad.left + chartW, y); ctx.stroke();
      ctx.fillStyle = '#aaa';
      ctx.font = '11px DM Sans, sans-serif';
      ctx.textAlign = 'right';
      ctx.fillText(Math.round(maxVal / 4 * i), pad.left - 6, y + 4);
    }

    // Barras
    labels.forEach((label, i) => {
      const x = pad.left + gap * i + (gap - barW) / 2;
      const barH = values[i] / maxVal * chartH;
      const y = pad.top + chartH - barH;
      const grad = ctx.createLinearGradient(0, y, 0, y + barH);
      grad.addColorStop(0, '#2eba72');
      grad.addColorStop(1, '#1a7a4a');
      ctx.fillStyle = grad;
      ctx.beginPath();
      ctx.roundRect(x, y, barW, barH, [4, 4, 0, 0]);
      ctx.fill();
      // Valor
      ctx.fillStyle = '#333';
      ctx.font = 'bold 12px DM Sans, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(values[i], x + barW / 2, y - 6);
      // Label
      ctx.fillStyle = '#888';
      ctx.font = '11px DM Sans, sans-serif';
      ctx.fillText(label, x + barW / 2, pad.top + chartH + 18);
    });
  }).catch(() => {});

// Cargar notificaciones recientes
fetch('<?= BASE_URL ?>/api/notificaciones.php')
  .then(r => r.json())
  .then(d => {
    const feed = document.getElementById('notifFeed');
    if (!d.success || !d.data.length) {
      feed.innerHTML = '<p style="color:#aaa;font-size:13px;">Sin actividad reciente.</p>';
      return;
    }
    feed.innerHTML = d.data.slice(0, 5).map(n => `
      <div class="notif-feed-item">
        <div class="notif-feed-dot ${n.leido ? 'read' : ''}"></div>
        <div>
          <div class="notif-feed-text">${n.mensaje}</div>
          <div class="notif-feed-time">${n.fecha}</div>
        </div>
      </div>
    `).join('');
  }).catch(() => {});
</script>

</main></div></div>
</body></html>

