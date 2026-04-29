<?php require_once '../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Promotoría — T&F Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/public.css">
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
  <button class="pub-nav-hamburger" id="pubHamburger" aria-label="Menú" aria-expanded="false"><span></span><span></span><span></span></button>
  <div class="pub-nav-mobile" id="pubNavMobile">
    <a href="<?= BASE_URL ?>/public/index.php">Inicio</a>
    <a href="<?= BASE_URL ?>/public/catalogo.php">Propiedades</a>
    <a href="<?= BASE_URL ?>/public/citas.php">Agendar Cita</a>
    <a href="<?= BASE_URL ?>/public/tasacion.php">Tasación</a>
    <a href="<?= BASE_URL ?>/portal/login.php">Portal Cliente</a>
  </div>
</nav>

<!-- Hero -->
<section style="background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));padding:70px 5%;text-align:center;">
  <div style="max-width:700px;margin:0 auto;">
    <div style="width:72px;height:72px;background:rgba(255,255,255,0.15);border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:32px;color:white;">
      <i class="fa-solid fa-handshake"></i>
    </div>
    <h1 style="font-family:var(--font-serif);font-size:40px;color:white;margin-bottom:16px;">Promotoría Inmobiliaria</h1>
    <p style="font-size:17px;color:rgba(255,255,255,0.85);line-height:1.7;">Desarrollamos y comercializamos proyectos inmobiliarios con los más altos estándares de calidad en Chiclayo y Lambayeque.</p>
  </div>
</section>

<!-- Contenido -->
<section class="pub-section">
  <div style="max-width:900px;margin:0 auto;">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-bottom:48px;">
      <div style="background:white;border-radius:var(--radio-lg);padding:32px;box-shadow:var(--sombra-md);">
        <div style="width:52px;height:52px;background:var(--verde-suave);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--verde);margin-bottom:16px;">
          <i class="fa-solid fa-city"></i>
        </div>
        <h3 style="font-family:var(--font-serif);font-size:20px;color:var(--gris-oscuro);margin-bottom:10px;">Desarrollo de Proyectos</h3>
        <p style="font-size:14px;color:var(--gris-medio);line-height:1.7;">Identificamos oportunidades de inversión y desarrollamos proyectos residenciales y comerciales desde la concepción hasta la entrega final.</p>
      </div>
      <div style="background:white;border-radius:var(--radio-lg);padding:32px;box-shadow:var(--sombra-md);">
        <div style="width:52px;height:52px;background:var(--verde-suave);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--verde);margin-bottom:16px;">
          <i class="fa-solid fa-chart-line"></i>
        </div>
        <h3 style="font-family:var(--font-serif);font-size:20px;color:var(--gris-oscuro);margin-bottom:10px;">Comercialización</h3>
        <p style="font-size:14px;color:var(--gris-medio);line-height:1.7;">Gestionamos la venta y promoción de proyectos inmobiliarios con estrategias de marketing efectivas para maximizar el retorno de inversión.</p>
      </div>
      <div style="background:white;border-radius:var(--radio-lg);padding:32px;box-shadow:var(--sombra-md);">
        <div style="width:52px;height:52px;background:var(--verde-suave);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--verde);margin-bottom:16px;">
          <i class="fa-solid fa-users"></i>
        </div>
        <h3 style="font-family:var(--font-serif);font-size:20px;color:var(--gris-oscuro);margin-bottom:10px;">Asesoría Integral</h3>
        <p style="font-size:14px;color:var(--gris-medio);line-height:1.7;">Acompañamos a inversores y compradores en cada etapa del proceso, brindando asesoría técnica, legal y financiera especializada.</p>
      </div>
      <div style="background:white;border-radius:var(--radio-lg);padding:32px;box-shadow:var(--sombra-md);">
        <div style="width:52px;height:52px;background:var(--verde-suave);border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--verde);margin-bottom:16px;">
          <i class="fa-solid fa-shield-halved"></i>
        </div>
        <h3 style="font-family:var(--font-serif);font-size:20px;color:var(--gris-oscuro);margin-bottom:10px;">Garantía de Calidad</h3>
        <p style="font-size:14px;color:var(--gris-medio);line-height:1.7;">Trabajamos con los más altos estándares de construcción y acabados, garantizando propiedades que superan las expectativas del cliente.</p>
      </div>
    </div>

    <div style="text-align:center;background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));border-radius:var(--radio-lg);padding:48px 32px;">
      <h2 style="font-family:var(--font-serif);font-size:28px;color:white;margin-bottom:12px;">¿Tienes un proyecto en mente?</h2>
      <p style="color:rgba(255,255,255,0.85);font-size:15px;margin-bottom:24px;">Contáctanos y uno de nuestros especialistas te asesorará sin compromiso.</p>
      <a href="<?= BASE_URL ?>/public/citas.php" style="display:inline-flex;align-items:center;gap:8px;padding:14px 32px;background:white;color:var(--verde);border-radius:var(--radio);font-size:15px;font-weight:700;text-decoration:none;">
        <i class="fa-solid fa-calendar-check"></i> Agendar una Cita
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer_public.php'; ?>
<script src="<?= BASE_URL ?>/public/assets/js/public.js"></script>
</body>
</html>
