<?php require_once '../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Corretaje — T&F Inmobiliaria</title>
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
      <i class="fa-solid fa-key"></i>
    </div>
    <h1 style="font-family:var(--font-serif);font-size:40px;color:white;margin-bottom:16px;">Corretaje Inmobiliario</h1>
    <p style="font-size:17px;color:rgba(255,255,255,0.85);line-height:1.7;">Intermediamos en la compra, venta y alquiler de propiedades con total transparencia, seguridad y profesionalismo.</p>
  </div>
</section>

<section class="pub-section">
  <div style="max-width:900px;margin:0 auto;">

    <!-- Pasos del proceso -->
    <div style="text-align:center;margin-bottom:40px;">
      <span class="section-tag">¿Cómo funciona?</span>
      <h2 style="font-family:var(--font-serif);font-size:30px;color:var(--gris-oscuro);margin-top:8px;">Proceso simple y transparente</h2>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-bottom:48px;">
      <?php foreach([
        ['1','fa-magnifying-glass','Evaluación','Analizamos tu propiedad o necesidad de compra/alquiler para ofrecerte la mejor estrategia.'],
        ['2','fa-bullhorn','Promoción','Publicamos y promocionamos tu propiedad en los principales canales digitales y nuestra red de clientes.'],
        ['3','fa-handshake','Cierre','Acompañamos todo el proceso de negociación hasta la firma del contrato y entrega de llaves.'],
      ] as [$n,$ic,$t,$d]): ?>
      <div style="background:white;border-radius:var(--radio-lg);padding:28px;box-shadow:var(--sombra-md);text-align:center;">
        <div style="width:52px;height:52px;background:var(--verde);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:20px;color:white;margin:0 auto 16px;font-weight:800;"><?= $n ?></div>
        <h3 style="font-family:var(--font-serif);font-size:18px;color:var(--gris-oscuro);margin-bottom:8px;"><?= $t ?></h3>
        <p style="font-size:13px;color:var(--gris-medio);line-height:1.6;"><?= $d ?></p>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:48px;">
      <?php foreach([
        ['fa-house-circle-check','Compra','Te ayudamos a encontrar la propiedad ideal según tu presupuesto y necesidades, gestionando toda la documentación.'],
        ['fa-house-circle-xmark','Venta','Maximizamos el valor de tu propiedad con estrategias de marketing efectivas y una red amplia de compradores.'],
        ['fa-file-signature','Alquiler','Gestionamos contratos de arrendamiento, selección de inquilinos y seguimiento del proceso completo.'],
        ['fa-money-bill-transfer','Inversión','Asesoramos en la compra de propiedades como inversión, analizando rentabilidad y plusvalía.'],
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

    <div style="text-align:center;background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));border-radius:var(--radio-lg);padding:48px 32px;">
      <h2 style="font-family:var(--font-serif);font-size:28px;color:white;margin-bottom:12px;">¿Quieres comprar, vender o alquilar?</h2>
      <p style="color:rgba(255,255,255,0.85);font-size:15px;margin-bottom:24px;">Nuestros asesores están listos para ayudarte.</p>
      <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/public/catalogo.php" style="display:inline-flex;align-items:center;gap:8px;padding:13px 28px;background:white;color:var(--verde);border-radius:var(--radio);font-size:14px;font-weight:700;text-decoration:none;">
          <i class="fa-solid fa-building"></i> Ver Propiedades
        </a>
        <a href="<?= BASE_URL ?>/public/citas.php" style="display:inline-flex;align-items:center;gap:8px;padding:13px 28px;background:rgba(255,255,255,0.15);color:white;border-radius:var(--radio);font-size:14px;font-weight:700;text-decoration:none;border:1px solid rgba(255,255,255,0.3);">
          <i class="fa-solid fa-calendar-check"></i> Agendar Cita
        </a>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer_public.php'; ?>
<script src="<?= BASE_URL ?>/public/assets/js/public.js"></script>
</body>
</html>
