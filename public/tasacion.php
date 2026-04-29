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
  <title>Solicitar Tasación — T&F Inmobiliaria</title>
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
    <a href="<?= BASE_URL ?>/public/citas.php">Agendar Cita</a>
    <a href="<?= BASE_URL ?>/public/tasacion.php" class="active">Tasación</a>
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
    <i class="fa-solid fa-scale-balanced"></i> Tasación profesional
  </div>
  <h1 style="font-family:var(--font-serif);font-size:36px;color:white;margin-bottom:12px;">Solicitar Tasación</h1>
  <p style="color:rgba(255,255,255,0.85);font-size:16px;max-width:520px;margin:0 auto;">
    Obtén el valor real de tu inmueble con nuestra metodología técnica. Respuesta en 48 horas hábiles.
  </p>
</div>

<!-- Formulario -->
<section class="pub-form-section">
  <div class="pub-form-card" style="max-width:760px;">
    <div class="pub-form-header">
      <h2><i class="fa-solid fa-scale-balanced"></i> Datos del Inmueble</h2>
      <p>Completa la información para que nuestros especialistas puedan valorar tu propiedad.</p>
    </div>
    <div class="pub-form-body">
      <form id="tasacionForm" action="<?= BASE_URL ?>/api/tasaciones.php" method="POST" novalidate>

        <h4 style="font-family:var(--font-mono);font-size:14px;color:var(--gris-medio);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:16px;">Datos de contacto</h4>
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
        <div class="form-field">
          <label for="telefono">Teléfono</label>
          <input type="tel" id="telefono" name="telefono" placeholder="999 999 999">
        </div>

        <h4 style="font-family:var(--font-mono);font-size:14px;color:var(--gris-medio);text-transform:uppercase;letter-spacing:0.5px;margin:24px 0 16px;">Datos del inmueble</h4>
        <div class="form-row">
          <div class="form-field">
            <label for="tipo_inmueble">Tipo de inmueble *</label>
            <select id="tipo_inmueble" name="tipo_inmueble" required>
              <option value="">Selecciona el tipo</option>
              <option value="Casa">Casa</option>
              <option value="Departamento">Departamento</option>
              <option value="Terreno">Terreno</option>
              <option value="Local">Local comercial</option>
            </select>
          </div>
          <div class="form-field">
            <label for="area_m2">Área total (m²) *</label>
            <input type="number" id="area_m2" name="area_m2" placeholder="Ej: 120" min="1" step="0.01" required>
          </div>
        </div>
        <div class="form-field">
          <label for="direccion">Dirección del inmueble *</label>
          <input type="text" id="direccion" name="direccion" placeholder="Calle, número, urbanización, distrito..." required>
        </div>
        <div class="form-row">
          <div class="form-field">
            <label for="num_pisos">Número de pisos</label>
            <input type="number" id="num_pisos" name="num_pisos" placeholder="Ej: 2" min="1" max="50" value="1">
          </div>
          <div class="form-field">
            <label for="antiguedad_anos">Antigüedad (años)</label>
            <input type="number" id="antiguedad_anos" name="antiguedad_anos" placeholder="Ej: 10" min="0" max="200" value="0">
          </div>
        </div>
        <div class="form-field">
          <label for="estado_inmueble">Estado actual del inmueble</label>
          <textarea id="estado_inmueble" name="estado_inmueble" rows="4"
            placeholder="Describe el estado de conservación, acabados, remodelaciones recientes, servicios disponibles, etc."></textarea>
        </div>

        <button type="submit" class="pub-form-submit">
          <i class="fa-solid fa-paper-plane"></i> Enviar Solicitud de Tasación
        </button>
      </form>
    </div>
  </div>

  <!-- Proceso -->
  <div style="max-width:760px;margin:32px auto 0;">
    <h3 style="font-family:var(--font-serif);font-size:22px;text-align:center;margin-bottom:24px;color:var(--gris-oscuro);">¿Cómo funciona?</h3>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;">
      <div style="background:var(--blanco);border-radius:var(--radio-lg);padding:20px;text-align:center;box-shadow:var(--sombra-sm);">
        <div style="width:48px;height:48px;background:var(--verde-suave);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:20px;color:var(--verde);">1</div>
        <strong style="font-size:13px;color:var(--gris-oscuro);">Envías el formulario</strong>
        <p style="font-size:12px;color:var(--gris-medio);margin-top:6px;">Con los datos de tu inmueble</p>
      </div>
      <div style="background:var(--blanco);border-radius:var(--radio-lg);padding:20px;text-align:center;box-shadow:var(--sombra-sm);">
        <div style="width:48px;height:48px;background:var(--verde-suave);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:20px;color:var(--verde);">2</div>
        <strong style="font-size:13px;color:var(--gris-oscuro);">Analizamos</strong>
        <p style="font-size:12px;color:var(--gris-medio);margin-top:6px;">Nuestros especialistas evalúan tu propiedad</p>
      </div>
      <div style="background:var(--blanco);border-radius:var(--radio-lg);padding:20px;text-align:center;box-shadow:var(--sombra-sm);">
        <div style="width:48px;height:48px;background:var(--verde-suave);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:20px;color:var(--verde);">3</div>
        <strong style="font-size:13px;color:var(--gris-oscuro);">Recibes el informe</strong>
        <p style="font-size:12px;color:var(--gris-medio);margin-top:6px;">En máximo 48 horas hábiles</p>
      </div>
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
</body>
</html>


