<?php require_once '../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Saneamiento Legal — T&F Inmobiliaria</title>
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

<section style="background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));padding:70px 5%;text-align:center;">
  <div style="max-width:700px;margin:0 auto;">
    <div style="width:72px;height:72px;background:rgba(255,255,255,0.15);border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:32px;color:white;">
      <i class="fa-solid fa-file-contract"></i>
    </div>
    <h1 style="font-family:var(--font-serif);font-size:40px;color:white;margin-bottom:16px;">Saneamiento Legal</h1>
    <p style="font-size:17px;color:rgba(255,255,255,0.85);line-height:1.7;">Regularizamos la situación legal de tu propiedad: títulos, inscripciones registrales y trámites notariales en Chiclayo y Lambayeque.</p>
  </div>
</section>

<section class="pub-section">
  <div style="max-width:900px;margin:0 auto;">

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:48px;">
      <?php foreach([
        ['fa-scroll','Titulación de Predios','Gestionamos el proceso de titulación de predios informales, obteniendo el título de propiedad oficial ante COFOPRI y registros públicos.'],
        ['fa-landmark','Inscripción Registral','Inscribimos tu propiedad en los Registros Públicos (SUNARP) para garantizar la seguridad jurídica de tu inmueble.'],
        ['fa-file-pen','Contratos Notariales','Elaboramos y tramitamos contratos de compraventa, donación, anticipo de legítima y otros actos notariales.'],
        ['fa-people-arrows','Sucesiones y Herencias','Asesoramos en procesos de sucesión intestada, testamentos y transferencia de propiedades por herencia.'],
        ['fa-gavel','Regularización de Edificaciones','Tramitamos la regularización de construcciones sin licencia ante la municipalidad correspondiente.'],
        ['fa-magnifying-glass-chart','Estudio de Títulos','Realizamos el análisis y verificación de la cadena de titularidad para garantizar una compra segura.'],
      ] as [$ic,$t,$d]): ?>
      <div style="background:white;border-radius:var(--radio-lg);padding:24px;box-shadow:var(--sombra-sm);display:flex;gap:16px;align-items:flex-start;">
        <div style="width:44px;height:44px;background:var(--verde-suave);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;color:var(--verde);flex-shrink:0;">
          <i class="fa-solid <?= $ic ?>"></i>
        </div>
        <div>
          <h4 style="font-size:15px;font-weight:700;color:var(--gris-oscuro);margin-bottom:6px;"><?= $t ?></h4>
          <p style="font-size:13px;color:var(--gris-medio);line-height:1.6;"><?= $d ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Por qué es importante -->
    <div style="background:#f8f9fa;border-radius:var(--radio-lg);padding:32px;margin-bottom:48px;border-left:4px solid var(--verde);">
      <h3 style="font-family:var(--font-serif);font-size:22px;color:var(--gris-oscuro);margin-bottom:16px;"><i class="fa-solid fa-circle-info" style="color:var(--verde);margin-right:8px;"></i>¿Por qué es importante el saneamiento legal?</h3>
      <ul style="list-style:none;padding:0;display:flex;flex-direction:column;gap:10px;">
        <?php foreach([
          'Protege tu inversión y evita futuros problemas legales',
          'Permite acceder a créditos hipotecarios con tu propiedad',
          'Facilita la venta o transferencia de tu inmueble',
          'Garantiza que eres el único propietario reconocido legalmente',
          'Evita conflictos con vecinos o terceros sobre límites y derechos',
        ] as $item): ?>
        <li style="display:flex;align-items:center;gap:10px;font-size:14px;color:var(--gris-medio);">
          <i class="fa-solid fa-check-circle" style="color:var(--verde);flex-shrink:0;"></i>
          <?= $item ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div style="text-align:center;background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));border-radius:var(--radio-lg);padding:48px 32px;">
      <h2 style="font-family:var(--font-serif);font-size:28px;color:white;margin-bottom:12px;">¿Necesitas regularizar tu propiedad?</h2>
      <p style="color:rgba(255,255,255,0.85);font-size:15px;margin-bottom:24px;">Agenda una consulta gratuita con nuestros especialistas legales.</p>
      <a href="<?= BASE_URL ?>/public/citas.php" style="display:inline-flex;align-items:center;gap:8px;padding:14px 32px;background:white;color:var(--verde);border-radius:var(--radio);font-size:15px;font-weight:700;text-decoration:none;">
        <i class="fa-solid fa-calendar-check"></i> Agendar Consulta Gratuita
      </a>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer_public.php'; ?>
<script src="<?= BASE_URL ?>/public/assets/js/public.js"></script>
</body>
</html>
