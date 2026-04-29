<?php
require_once '../includes/config.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: ' . BASE_URL . '/public/catalogo.php');
    exit;
}

// Cargar propiedad
$propiedad = null;
$imagenes  = [];
$relacionadas = [];

try {
    $stmt = $pdo->prepare("
        SELECT p.*, u.nombre AS agente_nombre
        FROM propiedades p
        LEFT JOIN usuarios u ON u.id = p.agente_id
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    $propiedad = $stmt->fetch();

    if ($propiedad) {
        $stmt2 = $pdo->prepare("SELECT * FROM propiedad_imagenes WHERE propiedad_id = ? ORDER BY orden ASC");
        $stmt2->execute([$id]);
        $imagenes = $stmt2->fetchAll();

        // Propiedades relacionadas (mismo tipo, misma ciudad aproximada)
        $ciudad = explode(',', $propiedad['ubicacion'] ?? '')[0];
        $stmt3 = $pdo->prepare("
            SELECT p.*,
                   (SELECT pi.ruta FROM propiedad_imagenes pi WHERE pi.propiedad_id = p.id ORDER BY pi.orden ASC LIMIT 1) AS imagen_principal
            FROM propiedades p
            WHERE p.id != ? AND p.estado = 'Disponible' AND p.tipo = ?
            ORDER BY p.fecha_pub DESC LIMIT 3
        ");
        $stmt3->execute([$id, $propiedad['tipo']]);
        $relacionadas = $stmt3->fetchAll();
    }
} catch (Exception $e) {}

if (!$propiedad) {
    header('Location: ' . BASE_URL . '/public/catalogo.php');
    exit;
}

$titulo    = htmlspecialchars($propiedad['titulo']);
$ubicacion = htmlspecialchars($propiedad['ubicacion'] ?? 'Chiclayo, Lambayeque');
$precio    = 'S/ ' . number_format($propiedad['precio'], 0, '.', ',');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="shortcut icon" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <title><?= $titulo ?> — T&F Inmobiliaria</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/public.css">
  <style>
    .prop-detail-layout { display: grid; grid-template-columns: 1fr 360px; gap: 32px; padding: 40px 5%; max-width: 1300px; margin: 0 auto; }
    .prop-detail-main {}
    .prop-detail-sidebar {}
    .prop-info-card { background: var(--blanco); border-radius: var(--radio-lg); padding: 28px; box-shadow: var(--sombra-md); margin-bottom: 20px; }
    .prop-info-card h2 { font-family: var(--font-serif); font-size: 28px; color: var(--gris-oscuro); margin-bottom: 8px; }
    .prop-detail-price { font-family: var(--font-mono); font-size: 32px; font-weight: 800; color: var(--verde); margin: 12px 0; }
    .prop-detail-features { display: flex; gap: 20px; flex-wrap: wrap; padding: 16px 0; border-top: 1px solid #f0f0f5; border-bottom: 1px solid #f0f0f5; margin: 16px 0; }
    .prop-detail-feature { display: flex; align-items: center; gap: 8px; font-size: 14px; color: var(--gris-medio); }
    .prop-detail-feature i { color: var(--verde); font-size: 16px; }
    .prop-detail-feature strong { color: var(--gris-oscuro); }
    .prop-desc { font-size: 15px; color: var(--gris-medio); line-height: 1.8; }
    .prop-map { border-radius: var(--radio-lg); overflow: hidden; margin-top: 20px; }
    .prop-map iframe { width: 100%; height: 280px; border: none; display: block; }
    .contact-card { background: var(--blanco); border-radius: var(--radio-lg); box-shadow: var(--sombra-md); overflow: hidden; position: sticky; top: 90px; }
    .contact-card-header { background: linear-gradient(135deg, var(--verde-oscuro), var(--verde)); padding: 20px 24px; color: var(--blanco); }
    .contact-card-header h3 { font-family: var(--font-serif); font-size: 20px; color: var(--blanco); margin-bottom: 4px; }
    .contact-card-header p { font-size: 13px; color: rgba(255,255,255,0.8); }
    .contact-card-body { padding: 24px; }
    .contact-card-body .form-field { margin-bottom: 14px; }
    .contact-card-body .form-field input, .contact-card-body .form-field textarea { min-height: 40px; }
    .contact-submit { width: 100%; padding: 13px; background: linear-gradient(135deg, var(--verde), var(--verde-claro)); color: var(--blanco); border: none; border-radius: var(--radio); font-size: 14px; font-weight: 700; cursor: pointer; transition: var(--trans); display: flex; align-items: center; justify-content: center; gap: 8px; }
    .contact-submit:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,122,74,0.4); }
    .related-section { padding: 40px 5%; background: var(--gris-claro); }
    .related-section h2 { font-family: var(--font-serif); font-size: 26px; margin-bottom: 24px; color: var(--gris-oscuro); }
    @media (max-width: 1023px) {
      .prop-detail-layout { grid-template-columns: 1fr; }
      .contact-card { position: static; }
    }
    @media (max-width: 767px) {
      .prop-detail-layout { padding: 20px 4%; }
      .prop-info-card h2 { font-size: 22px; }
      .prop-detail-price { font-size: 26px; }
    }
  </style>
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
    <a href="<?= BASE_URL ?>/public/catalogo.php" class="active">Propiedades</a>
    <a href="<?= BASE_URL ?>/public/citas.php">Agendar Cita</a>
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

<!-- Breadcrumb -->
<div style="background:var(--gris-claro);padding:12px 5%;font-size:13px;color:var(--gris-medio);">
  <a href="<?= BASE_URL ?>/public/index.php" style="color:var(--verde);">Inicio</a>
  <span style="margin:0 8px;">›</span>
  <a href="<?= BASE_URL ?>/public/catalogo.php" style="color:var(--verde);">Propiedades</a>
  <span style="margin:0 8px;">›</span>
  <span><?= $titulo ?></span>
</div>

<div class="prop-detail-layout">
  <!-- Columna principal -->
  <div class="prop-detail-main">

    <!-- Galería -->
    <?php if (!empty($imagenes)): ?>
    <div class="prop-gallery">
      <div class="prop-gallery-main">
        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($imagenes[0]['ruta']) ?>"
             alt="<?= $titulo ?>"
             data-gallery="prop-<?= $id ?>"
             data-src="<?= BASE_URL ?>/<?= htmlspecialchars($imagenes[0]['ruta']) ?>">
      </div>
      <?php if (count($imagenes) > 1): ?>
      <div class="prop-gallery-thumbs">
        <?php for ($i = 1; $i <= 3 && $i < count($imagenes); $i++): ?>
        <div class="prop-gallery-thumb">
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($imagenes[$i]['ruta']) ?>"
               alt="Imagen <?= $i+1 ?>"
               data-gallery="prop-<?= $id ?>"
               data-src="<?= BASE_URL ?>/<?= htmlspecialchars($imagenes[$i]['ruta']) ?>">
          <?php if ($i === 3 && count($imagenes) > 4): ?>
          <div class="prop-gallery-more">+<?= count($imagenes) - 4 ?></div>
          <?php endif; ?>
        </div>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php else: ?>
    <div style="height:300px;background:linear-gradient(135deg,#d4edda,#a8d5b5);border-radius:var(--radio-lg);display:flex;align-items:center;justify-content:center;margin-bottom:24px;">
      <i class="fa-solid fa-building" style="font-size:80px;color:rgba(26,122,74,0.3);"></i>
    </div>
    <?php endif; ?>

    <!-- Imágenes ocultas para lightbox -->
    <?php foreach ($imagenes as $img): ?>
    <span data-gallery="prop-<?= $id ?>" data-src="<?= BASE_URL ?>/<?= htmlspecialchars($img['ruta']) ?>" style="display:none;"></span>
    <?php endforeach; ?>

    <!-- Info principal -->
    <div class="prop-info-card">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div>
          <span style="background:var(--verde-suave);color:var(--verde);font-size:12px;font-weight:700;padding:4px 12px;border-radius:20px;">
            <?= htmlspecialchars($propiedad['tipo']) ?>
          </span>
          <h2 style="margin-top:10px;"><?= $titulo ?></h2>
          <div style="display:flex;align-items:center;gap:6px;color:var(--gris-medio);font-size:14px;margin-top:6px;">
            <i class="fa-solid fa-location-dot" style="color:var(--verde);"></i>
            <?= $ubicacion ?>
          </div>
        </div>
        <div class="prop-detail-price"><?= $precio ?></div>
      </div>

      <div class="prop-detail-features">
        <?php if (!empty($propiedad['area_m2'])): ?>
        <div class="prop-detail-feature">
          <i class="fa-solid fa-ruler-combined"></i>
          <div><strong><?= $propiedad['area_m2'] ?> m²</strong><br><small>Área total</small></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($propiedad['dormitorios'])): ?>
        <div class="prop-detail-feature">
          <i class="fa-solid fa-bed"></i>
          <div><strong><?= $propiedad['dormitorios'] ?></strong><br><small>Dormitorios</small></div>
        </div>
        <?php endif; ?>
        <?php if (!empty($propiedad['banos'])): ?>
        <div class="prop-detail-feature">
          <i class="fa-solid fa-bath"></i>
          <div><strong><?= $propiedad['banos'] ?></strong><br><small>Baños</small></div>
        </div>
        <?php endif; ?>
        <div class="prop-detail-feature">
          <i class="fa-solid fa-circle-check"></i>
          <div><strong><?= htmlspecialchars($propiedad['estado']) ?></strong><br><small>Estado</small></div>
        </div>
      </div>

      <?php if (!empty($propiedad['descripcion'])): ?>
      <h3 style="font-family:var(--font-mono);font-size:16px;margin-bottom:12px;color:var(--gris-oscuro);">Descripción</h3>
      <p class="prop-desc"><?= nl2br(htmlspecialchars($propiedad['descripcion'])) ?></p>
      <?php endif; ?>
    </div>

    <!-- Mapa -->
    <div class="prop-info-card">
      <h3 style="font-family:var(--font-mono);font-size:16px;margin-bottom:16px;color:var(--gris-oscuro);">
        <i class="fa-solid fa-map-location-dot" style="color:var(--verde);"></i> Ubicación
      </h3>
      <p style="font-size:14px;color:var(--gris-medio);margin-bottom:12px;">
        <i class="fa-solid fa-location-dot" style="color:var(--verde);"></i> <?= $ubicacion ?>
      </p>
      <div class="prop-map">
        <iframe
          src="https://maps.google.com/maps?q=<?= urlencode($propiedad['ubicacion'] ?? 'Chiclayo, Peru') ?>&output=embed"
          allowfullscreen
          loading="lazy"
          title="Ubicación de la propiedad">
        </iframe>
      </div>
    </div>

  </div>

  <!-- Sidebar de contacto -->
  <div class="prop-detail-sidebar">
    <div class="contact-card">
      <div class="contact-card-header">
        <h3>¿Te interesa esta propiedad?</h3>
        <p>Déjanos tus datos y te contactamos</p>
      </div>
      <div class="contact-card-body">
        <div id="contactConfirm" style="display:none;text-align:center;padding:20px 0;">
          <i class="fa-solid fa-circle-check" style="font-size:48px;color:var(--verde);margin-bottom:12px;display:block;"></i>
          <h4 style="color:var(--gris-oscuro);margin-bottom:8px;">¡Mensaje enviado!</h4>
          <p style="font-size:13px;color:var(--gris-medio);">Un asesor te contactará pronto.</p>
        </div>
        <form id="contactoForm" action="<?= BASE_URL ?>/api/leads.php" method="POST">
          <input type="hidden" name="propiedad_id" value="<?= $id ?>">
          <input type="hidden" name="fuente" value="Ficha de Propiedad">
          <div class="form-field">
            <label>Nombre completo *</label>
            <input type="text" name="nombre" placeholder="Tu nombre" required>
          </div>
          <div class="form-field">
            <label>Email *</label>
            <input type="email" name="email" placeholder="tu@email.com" required>
          </div>
          <div class="form-field">
            <label>Teléfono</label>
            <input type="tel" name="telefono" placeholder="999 999 999">
          </div>
          <div class="form-field">
            <label>Mensaje</label>
            <textarea name="mensaje" rows="3" placeholder="Estoy interesado en esta propiedad..."></textarea>
          </div>
          <button type="submit" class="contact-submit">
            <i class="fa-solid fa-paper-plane"></i> Enviar Consulta
          </button>
        </form>
        <div style="margin-top:16px;padding-top:16px;border-top:1px solid #f0f0f5;text-align:center;">
          <p style="font-size:12px;color:#aaa;margin-bottom:10px;">O contáctanos directamente</p>
          <a href="tel:+51932359551" style="display:flex;align-items:center;justify-content:center;gap:8px;color:var(--verde);font-weight:600;font-size:14px;text-decoration:none;">
            <i class="fa-solid fa-phone"></i> 932 359 551
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Propiedades relacionadas -->
<?php if (!empty($relacionadas)): ?>
<section class="related-section">
  <h2>Propiedades similares</h2>
  <div class="pub-props-grid">
    <?php foreach ($relacionadas as $rel): ?>
    <div class="pub-prop-card">
      <div class="prop-img-area">
        <?php if (!empty($rel['imagen_principal'])): ?>
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($rel['imagen_principal']) ?>" alt="<?= htmlspecialchars($rel['titulo']) ?>">
        <?php else: ?>
          <i class="fa-solid fa-building" style="color:#aaa;"></i>
        <?php endif; ?>
        <span class="prop-category-tag"><?= htmlspecialchars($rel['tipo']) ?></span>
      </div>
      <div class="prop-body">
        <div class="prop-title"><?= htmlspecialchars($rel['titulo']) ?></div>
        <div class="prop-location"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($rel['ubicacion'] ?? 'Chiclayo') ?></div>
        <div class="prop-footer">
          <div class="prop-price">S/ <?= number_format($rel['precio'], 0, '.', ',') ?></div>
          <a href="<?= BASE_URL ?>/public/propiedad.php?id=<?= $rel['id'] ?>" class="prop-contact-btn">
            <i class="fa-solid fa-eye"></i> Ver
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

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
// Formulario de contacto directo
(function() {
  var form = document.getElementById('contactoForm');
  if (!form) return;
  form.addEventListener('submit', function(e) {
    e.preventDefault();
    var btn = form.querySelector('[type="submit"]');
    var orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Enviando...';

    fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
      .then(function(r) { return r.json(); })
      .then(function(d) {
        if (d.success) {
          form.style.display = 'none';
          document.getElementById('contactConfirm').style.display = 'block';
        } else {
          showPublicAlert(d.error || 'Error al enviar. Intenta nuevamente.', 'error');
          btn.disabled = false;
          btn.innerHTML = orig;
        }
      })
      .catch(function() {
        showPublicAlert('Error de conexión.', 'error');
        btn.disabled = false;
        btn.innerHTML = orig;
      });
  });
})();
</script>
</body>
</html>


