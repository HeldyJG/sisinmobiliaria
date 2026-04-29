<?php
require_once '../includes/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Deja tu Reseña — T&F Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/public.css">
  <style>
    .resena-hero { background: linear-gradient(135deg, var(--verde-oscuro), var(--verde)); padding: 60px 5%; text-align: center; }
    .resena-hero h1 { font-family: var(--font-serif); font-size: 36px; color: white; margin-bottom: 12px; }
    .resena-hero p { color: rgba(255,255,255,0.85); font-size: 16px; }
    .resena-container { max-width: 680px; margin: 0 auto; padding: 48px 5%; }
    .form-card { background: white; border-radius: var(--radio-xl); box-shadow: var(--sombra-lg); padding: 40px; }
    .stars-input { display: flex; gap: 8px; margin-bottom: 4px; }
    .stars-input i { font-size: 32px; color: #ddd; cursor: pointer; transition: color .15s; }
    .stars-input i.active, .stars-input i:hover { color: #f1c40f; }
    .alert { padding: 14px 18px; border-radius: var(--radio); font-size: 14px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .alert.success { background: var(--verde-suave); color: var(--verde); border: 1px solid #b8e0c8; }
    .alert.error { background: #fef0f0; color: #c0392b; border: 1px solid #fcd; }
    .btn-submit { width: 100%; padding: 14px; background: linear-gradient(135deg, var(--verde), var(--verde-claro)); color: white; border: none; border-radius: var(--radio); font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; transition: var(--trans); }
    .btn-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,122,74,0.4); }
  </style>
</head>
<body>
<nav class="pub-nav">
  <a href="<?= BASE_URL ?>/public/index.php" class="pub-logo">
    <div class="pub-logo-img"><i class="fa-solid fa-building"></i></div>
    T&amp;F Inmobiliaria
  </a>
  <div class="pub-nav-links">
    <a href="<?= BASE_URL ?>/public/index.php">Inicio</a>
    <a href="<?= BASE_URL ?>/public/catalogo.php">Propiedades</a>
    <a href="<?= BASE_URL ?>/public/citas.php">Agendar Cita</a>
    <a href="<?= BASE_URL ?>/public/tasacion.php">Tasación</a>
    <a href="<?= BASE_URL ?>/portal/login.php">Portal Cliente</a>
  </div>
</nav>

<div class="resena-hero">
  <h1><i class="fa-solid fa-star" style="color:#f1c40f;margin-right:10px;"></i>Deja tu Reseña</h1>
  <p>Tu opinión nos ayuda a mejorar y a que otros clientes confíen en nosotros</p>
</div>

<div class="resena-container">
  <div class="form-card">
    <div id="alertMsg" style="display:none;"></div>

    <form id="resenaForm">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-field">
          <label>Nombre completo *</label>
          <input type="text" name="nombre" placeholder="Tu nombre" required>
        </div>
        <div class="form-field">
          <label>Correo electrónico *</label>
          <input type="email" name="email" placeholder="tu@email.com" required>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
        <div class="form-field">
          <label>Ciudad</label>
          <input type="text" name="ciudad" placeholder="Ej: Chiclayo">
        </div>
        <div class="form-field">
          <label>Servicio utilizado</label>
          <select name="tipo_servicio">
            <option value="">Selecciona...</option>
            <option>Compra de propiedad</option>
            <option>Venta de propiedad</option>
            <option>Alquiler</option>
            <option>Tasación</option>
            <option>Asesoría de inversión</option>
            <option>Saneamiento legal</option>
          </select>
        </div>
      </div>

      <div class="form-field">
        <label>Calificación *</label>
        <div class="stars-input" id="starsInput">
          <i class="fa-solid fa-star" data-val="1"></i>
          <i class="fa-solid fa-star" data-val="2"></i>
          <i class="fa-solid fa-star" data-val="3"></i>
          <i class="fa-solid fa-star" data-val="4"></i>
          <i class="fa-solid fa-star" data-val="5"></i>
        </div>
        <input type="hidden" name="calificacion" id="calificacionInput" value="5">
        <small style="color:#aaa;font-size:12px;" id="starLabel">5 estrellas — Excelente</small>
      </div>

      <div class="form-field">
        <label>Tu comentario *</label>
        <textarea name="comentario" rows="4" placeholder="Cuéntanos tu experiencia con T&F Inmobiliaria..." required style="resize:vertical;"></textarea>
      </div>

      <button type="submit" class="btn-submit">
        <i class="fa-solid fa-paper-plane"></i> Enviar Reseña
      </button>
    </form>
  </div>
</div>

<script>
window.BASE_URL = '<?= BASE_URL ?>';
const labels = ['','Muy malo','Malo','Regular','Bueno','Excelente'];
let calActual = 5;

// Inicializar estrellas en 5
document.querySelectorAll('#starsInput i').forEach(s => s.classList.add('active'));

document.querySelectorAll('#starsInput i').forEach(star => {
  star.addEventListener('click', function() {
    calActual = parseInt(this.dataset.val);
    document.getElementById('calificacionInput').value = calActual;
    document.getElementById('starLabel').textContent = calActual + ' estrella' + (calActual > 1 ? 's' : '') + ' — ' + labels[calActual];
    document.querySelectorAll('#starsInput i').forEach(s => {
      s.classList.toggle('active', parseInt(s.dataset.val) <= calActual);
    });
  });
  star.addEventListener('mouseover', function() {
    const v = parseInt(this.dataset.val);
    document.querySelectorAll('#starsInput i').forEach(s => {
      s.classList.toggle('active', parseInt(s.dataset.val) <= v);
    });
  });
  star.addEventListener('mouseout', function() {
    document.querySelectorAll('#starsInput i').forEach(s => {
      s.classList.toggle('active', parseInt(s.dataset.val) <= calActual);
    });
  });
});

document.getElementById('resenaForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = this.querySelector('.btn-submit');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Enviando...';

  const data = Object.fromEntries(new FormData(this));
  const res  = await fetch(BASE_URL + '/api/resenas.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const d = await res.json();
  const alertEl = document.getElementById('alertMsg');

  if (d.success) {
    alertEl.className = 'alert success';
    alertEl.innerHTML = '<i class="fa-solid fa-circle-check"></i> ' + d.message;
    alertEl.style.display = 'flex';
    this.reset();
    calActual = 5;
    document.querySelectorAll('#starsInput i').forEach(s => s.classList.add('active'));
  } else {
    alertEl.className = 'alert error';
    alertEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + (d.error || 'Error al enviar');
    alertEl.style.display = 'flex';
  }
  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar Reseña';
});
</script>
</body>
</html>
