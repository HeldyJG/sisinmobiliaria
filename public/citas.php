<?php
require_once '../includes/config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="shortcut icon" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <title>Agendar Cita — T&F Inmobiliaria</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/public.css">
</head>
<body>

<!-- Navbar -->
<nav class="pub-nav">
  <a href="<?= BASE_URL ?>/public/index.php" class="pub-logo">
    <div class="pub-logo-img"><i class="fa-solid fa-building"></i></div>
    T&amp;F Inmobiliaria
  </a>
  <div class="pub-nav-links">
    <a href="<?= BASE_URL ?>/public/index.php">Inicio</a>
    <a href="<?= BASE_URL ?>/public/catalogo.php">Propiedades</a>
    <a href="<?= BASE_URL ?>/public/citas.php" class="active">Agendar Cita</a>
    <a href="<?= BASE_URL ?>/public/tasacion.php">Tasación</a>
    <a href="<?= BASE_URL ?>/portal/login.php">Portal Cliente</a>
  </div>
  <button class="pub-nav-hamburger" id="pubHamburger" aria-label="Menú" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>
  <div class="pub-nav-mobile" id="pubNavMobile">
    <a href="<?= BASE_URL ?>/public/index.php">Inicio</a>
    <a href="<?= BASE_URL ?>/public/catalogo.php">Propiedades</a>
    <a href="<?= BASE_URL ?>/public/citas.php">Agendar Cita</a>
    <a href="<?= BASE_URL ?>/public/tasacion.php">Tasación</a>
    <a href="<?= BASE_URL ?>/portal/login.php">Portal Cliente</a>
  </div>
</nav>

<!-- Hero pequeño -->
<div style="background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));padding:50px 5%;text-align:center;color:white;">
  <div class="pub-hero-tag" style="display:inline-flex;margin-bottom:16px;">
    <i class="fa-solid fa-calendar-check"></i> Agenda tu cita
  </div>
  <h1 style="font-family:var(--font-serif);font-size:36px;color:white;margin-bottom:12px;">Agendar una Cita</h1>
  <p style="color:rgba(255,255,255,0.85);font-size:16px;max-width:500px;margin:0 auto;">
    Completa el formulario y uno de nuestros asesores confirmará tu cita en breve.
  </p>
</div>

<!-- Formulario -->
<section class="pub-form-section">
  <div class="pub-form-card">
    <div class="pub-form-header">
      <h2><i class="fa-solid fa-calendar-plus"></i> Solicitar Cita</h2>
      <p>Atendemos de lunes a sábado. Te confirmaremos el horario exacto.</p>
    </div>
    <div class="pub-form-body">

      <!-- Confirmación (oculta inicialmente) -->
      <div id="citaConfirm" style="display:none;" class="cita-confirm">
        <div class="cita-confirm-icon">
          <i class="fa-solid fa-circle-check"></i>
        </div>
        <h3>¡Cita agendada con éxito!</h3>
        <p>Tu solicitud ha sido registrada. Recibirás un correo de confirmación.</p>
        <div class="cita-ref">—</div>
        <p style="font-size:13px;color:#aaa;margin-top:8px;">Guarda este número de referencia para cualquier consulta.</p>

        <!-- CTA: Crear cuenta en el portal -->
        <div style="margin-top:28px;padding:20px;background:#f0f7f3;border-radius:14px;border:1px solid #c8e6d4;">
          <p style="font-size:14px;color:#1c1c1e;font-weight:600;margin-bottom:6px;">
            <i class="fa-solid fa-user-circle" style="color:#1a7a4a;"></i>
            ¿Quieres seguir el estado de tu proceso?
          </p>
          <p style="font-size:13px;color:#4a4a52;margin-bottom:16px;line-height:1.6;">
            Crea tu cuenta gratuita en el portal de clientes y podrás ver el avance de tu proceso, tus citas y los documentos que tu asesor comparta contigo.
          </p>
          <a id="btnCrearCuenta" href="<?= BASE_URL ?>/portal/registro.php"
             style="display:inline-flex;align-items:center;gap:8px;padding:12px 22px;background:linear-gradient(135deg,#1a7a4a,#2eba72);color:white;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none;transition:all .3s;">
            <i class="fa-solid fa-user-plus"></i> Crear mi cuenta gratis
          </a>
          <a href="<?= BASE_URL ?>/portal/login.php"
             style="display:inline-flex;align-items:center;gap:6px;margin-left:12px;color:#1a7a4a;font-size:13px;font-weight:600;text-decoration:none;">
            Ya tengo cuenta →
          </a>
        </div>

        <a href="<?= BASE_URL ?>/public/index.php" style="display:inline-flex;align-items:center;gap:8px;margin-top:16px;color:#aaa;font-weight:500;font-size:13px;text-decoration:none;">
          <i class="fa-solid fa-arrow-left"></i> Volver al inicio
        </a>
      </div>

      <!-- Formulario -->
      <form id="citaForm" action="<?= BASE_URL ?>/api/citas.php" method="POST" novalidate>
        <div class="form-row">
          <div class="form-field">
            <label for="nombre">Nombre completo *</label>
            <input type="text" id="nombre" name="nombre" placeholder="Tu nombre completo" required>
          </div>
          <div class="form-field">
            <label for="email">Correo electrónico *</label>
            <input type="email" id="email" name="email" placeholder="tu@email.com" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-field">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono" placeholder="999 999 999">
          </div>
          <div class="form-field">
            <label for="tipo_servicio">Tipo de servicio *</label>
            <select id="tipo_servicio" name="tipo_servicio" required>
              <option value="">Selecciona un servicio</option>
              <option value="Asesoría">Asesoría inmobiliaria</option>
              <option value="Visita a propiedad">Visita a propiedad</option>
              <option value="Tasación">Tasación de inmueble</option>
              <option value="Consultoría legal">Consultoría legal</option>
            </select>
          </div>
        </div>
        <div class="form-field">
          <label for="fecha_cita">Fecha preferida *</label>
          <div class="datepicker-wrapper">
            <input type="date" id="fecha_cita" name="fecha" required>
          </div>
          <div class="disponibilidad-msg" style="font-size:12px;margin-top:4px;"></div>
        </div>
        <div class="form-field">
          <label for="mensaje">Mensaje adicional</label>
          <textarea id="mensaje" name="mensaje" rows="4" placeholder="Cuéntanos más sobre lo que necesitas..."></textarea>
        </div>
        <button type="submit" class="pub-form-submit">
          <i class="fa-solid fa-calendar-check"></i> Agendar Cita
        </button>
      </form>
    </div>
  </div>

  <!-- Info adicional -->
  <div style="max-width:700px;margin:24px auto 0;display:grid;grid-template-columns:repeat(3,1fr);gap:16px;">
    <div style="background:var(--blanco);border-radius:var(--radio-lg);padding:20px;text-align:center;box-shadow:var(--sombra-sm);">
      <i class="fa-solid fa-clock" style="font-size:24px;color:var(--verde);margin-bottom:8px;display:block;"></i>
      <strong style="font-size:13px;color:var(--gris-oscuro);">Horario</strong>
      <p style="font-size:12px;color:var(--gris-medio);margin-top:4px;">Lun–Sáb<br>9:00 – 18:00</p>
    </div>
    <div style="background:var(--blanco);border-radius:var(--radio-lg);padding:20px;text-align:center;box-shadow:var(--sombra-sm);">
      <i class="fa-solid fa-phone" style="font-size:24px;color:var(--verde);margin-bottom:8px;display:block;"></i>
      <strong style="font-size:13px;color:var(--gris-oscuro);">Teléfono</strong>
      <p style="font-size:12px;color:var(--gris-medio);margin-top:4px;"><a href="tel:+51932359551" style="color:var(--verde);">932 359 551</a></p>
    </div>
    <div style="background:var(--blanco);border-radius:var(--radio-lg);padding:20px;text-align:center;box-shadow:var(--sombra-sm);">
      <i class="fa-solid fa-location-dot" style="font-size:24px;color:var(--verde);margin-bottom:8px;display:block;"></i>
      <strong style="font-size:13px;color:var(--gris-oscuro);">Oficina</strong>
      <p style="font-size:12px;color:var(--gris-medio);margin-top:4px;">Chiclayo,<br>Lambayeque</p>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="pub-footer">
  <div class="pub-footer-grid">
    <div class="footer-brand">
      <a href="<?= BASE_URL ?>/public/index.php" class="pub-logo">
        <div class="pub-logo-img"><i class="fa-solid fa-building"></i></div>
        T&amp;F Inmobiliaria
      </a>
      <p>Especialistas en asesoría inmobiliaria en Chiclayo, Lambayeque. Tu propiedad ideal está aquí.</p>
    </div>
    <div class="footer-col">
      <h4>Servicios</h4>
      <ul>
        <li><a href="#">Promotoría</a></li>
        <li><a href="#">Corretaje</a></li>
        <li><a href="#">Tasaciones</a></li>
        <li><a href="#">Saneamiento Legal</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Accesos</h4>
      <ul>
        <li><a href="<?= BASE_URL ?>/public/catalogo.php">Propiedades</a></li>
        <li><a href="<?= BASE_URL ?>/public/citas.php">Agendar Cita</a></li>
        <li><a href="<?= BASE_URL ?>/public/tasacion.php">Solicitar Tasación</a></li>
        <li><a href="<?= BASE_URL ?>/portal/login.php">Portal Cliente</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Contacto</h4>
      <ul>
        <li><a href="tel:+51932359551">932 359 551</a></li>
        <li><a href="mailto:info@tyfinmobiliaria.com">info@tyfinmobiliaria.com</a></li>
        <li><a href="#">Chiclayo, Lambayeque</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© <?= date('Y') ?> T&amp;F Inmobiliaria. Todos los derechos reservados.</p>
    <div class="footer-social">
      <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
      <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
      <a href="#" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
    </div>
  </div>
</footer>

<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>/public/assets/js/public.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  initDatepicker('fecha_cita');

  // Al confirmar la cita, pre-llenar el link de crear cuenta con email y nombre
  var form = document.getElementById('citaForm');
  if (form) {
    form.addEventListener('submit', function() {
      var email  = document.getElementById('email').value.trim();
      var nombre = document.getElementById('nombre').value.trim();
      var btn = document.getElementById('btnCrearCuenta');
      if (btn && email) {
        btn.href = '<?= BASE_URL ?>/portal/registro.php?email=' + encodeURIComponent(email) + '&nombre=' + encodeURIComponent(nombre);
      }
    });
  }
});
</script>
</body>
</html>


