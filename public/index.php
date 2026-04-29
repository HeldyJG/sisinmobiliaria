<?php
require_once '../includes/config.php';

// Stats reales de BD
$total_disponibles = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM propiedades WHERE estado = 'Disponible'");
    $total_disponibles = (int) $stmt->fetchColumn();
} catch (Exception $e) {}

// Últimas 6 propiedades disponibles
$propiedades_destacadas = [];
try {
    $stmt = $pdo->query("
        SELECT p.*,
               (SELECT pi.ruta FROM propiedad_imagenes pi WHERE pi.propiedad_id = p.id ORDER BY pi.orden ASC LIMIT 1) AS imagen_principal
        FROM propiedades p
        WHERE p.estado = 'Disponible'
        ORDER BY p.fecha_pub DESC
        LIMIT 6
    ");
    $propiedades_destacadas = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="shortcut icon" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <title>Inicio — T&F Inmobiliaria</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/public.css">
  <style>
    /* CTA section */
    .pub-cta {
      background: linear-gradient(135deg, var(--verde-oscuro), var(--verde));
      padding: 70px 5%;
      text-align: center;
      color: var(--blanco);
    }
    .pub-cta h2 {
      font-family: var(--font-serif);
      font-size: 36px;
      color: var(--blanco);
      margin-bottom: 14px;
    }
    .pub-cta p {
      font-size: 16px;
      color: rgba(255,255,255,0.85);
      margin-bottom: 28px;
      max-width: 500px;
      margin-left: auto;
      margin-right: auto;
    }
    .pub-cta-btns { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; }
    @media (max-width: 767px) {
      .pub-cta h2 { font-size: 26px; }
      .pub-cta-btns { flex-direction: column; align-items: center; }
      .pub-cta-btns a { width: 100%; max-width: 320px; justify-content: center; }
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
    <a href="<?= BASE_URL ?>/public/index.php" class="active">Inicio</a>
    <a href="<?= BASE_URL ?>/public/catalogo.php">Propiedades</a>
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

<!-- Hero -->
<section class="pub-hero">
  <div class="pub-hero-grid">
    <div class="pub-hero-content">
      <div class="pub-hero-tag">
        <i class="fa-solid fa-location-dot"></i>
        Chiclayo, Lambayeque
      </div>
      <h1>Encuentra tu <span>propiedad ideal</span> en Chiclayo</h1>
      <p>Somos especialistas en asesoría inmobiliaria. Compra, vende o arrienda con la confianza de más de 10 años de experiencia en el mercado.</p>
      <div class="pub-hero-btns">
        <a href="<?= BASE_URL ?>/public/catalogo.php" class="pub-btn-main">
          <i class="fa-solid fa-building"></i> Ver Propiedades
        </a>
        <a href="<?= BASE_URL ?>/public/citas.php" class="pub-btn-ghost">
          <i class="fa-solid fa-calendar-check"></i> Agendar Cita
        </a>
      </div>
      <div class="pub-hero-stats">
        <div class="hero-stat">
          <div class="hero-stat-num"><?= $total_disponibles ?>+</div>
          <div class="hero-stat-lbl">Propiedades</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-num">10+</div>
          <div class="hero-stat-lbl">Años de experiencia</div>
        </div>
        <div class="hero-stat">
          <div class="hero-stat-num">500+</div>
          <div class="hero-stat-lbl">Clientes satisfechos</div>
        </div>
      </div>
    </div>
    <div class="pub-hero-visual">
      <div style="text-align:center;padding:20px 0;">
        <i class="fa-solid fa-building" style="font-size:80px;color:rgba(255,255,255,0.3);"></i>
        <p style="color:rgba(255,255,255,0.7);margin-top:16px;font-size:15px;">Tu hogar ideal te espera</p>
        <div style="display:flex;gap:10px;margin-top:20px;justify-content:center;flex-wrap:wrap;">
          <?php foreach(['Casa','Departamento','Terreno','Local'] as $tipo): ?>
          <a href="<?= BASE_URL ?>/public/catalogo.php?tipo=<?= urlencode($tipo) ?>"
             style="background:rgba(255,255,255,0.15);color:white;padding:8px 16px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,0.2);">
            <?= $tipo ?>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Barra de búsqueda rápida -->
<div class="pub-search-bar">
  <form class="pub-search-box" action="<?= BASE_URL ?>/public/catalogo.php" method="GET">
    <div class="pub-search-field">
      <i class="fa-solid fa-home"></i>
      <select name="tipo">
        <option value="">Tipo de propiedad</option>
        <option value="Casa">Casa</option>
        <option value="Departamento">Departamento</option>
        <option value="Terreno">Terreno</option>
        <option value="Local">Local</option>
      </select>
    </div>
    <div class="pub-search-field">
      <i class="fa-solid fa-location-dot"></i>
      <input type="text" name="ubicacion" placeholder="Ubicación (ej. Chiclayo, Pimentel...)">
    </div>
    <button type="submit" class="pub-search-go">
      <i class="fa-solid fa-magnifying-glass"></i> Buscar
    </button>
  </form>
</div>

<!-- Propiedades Destacadas -->
<section class="pub-section">
  <div class="pub-section-header">
    <span class="section-tag">Destacadas</span>
    <h2>Propiedades Disponibles</h2>
    <p>Descubre nuestra selección de propiedades en las mejores ubicaciones de Chiclayo y Lambayeque.</p>
  </div>

  <?php if (empty($propiedades_destacadas)): ?>
  <div class="no-results">
    <i class="fa-solid fa-building"></i>
    <h3>Próximamente</h3>
    <p>Estamos cargando nuestro catálogo. Vuelve pronto.</p>
  </div>
  <?php else: ?>
  <div class="pub-props-grid">
    <?php foreach ($propiedades_destacadas as $prop): ?>
    <div class="pub-prop-card">
      <div class="prop-img-area">
        <?php if (!empty($prop['imagen_principal'])): ?>
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($prop['imagen_principal']) ?>" alt="<?= htmlspecialchars($prop['titulo']) ?>">
        <?php else: ?>
          <i class="fa-solid fa-building" style="color:#aaa;"></i>
        <?php endif; ?>
        <span class="prop-category-tag"><?= htmlspecialchars($prop['tipo']) ?></span>
      </div>
      <div class="prop-body">
        <div class="prop-title"><?= htmlspecialchars($prop['titulo']) ?></div>
        <div class="prop-location">
          <i class="fa-solid fa-location-dot"></i>
          <?= htmlspecialchars($prop['ubicacion'] ?? 'Chiclayo') ?>
        </div>
        <div class="prop-features">
          <?php if (!empty($prop['area_m2'])): ?>
          <span class="prop-feature"><i class="fa-solid fa-ruler-combined"></i> <?= $prop['area_m2'] ?> m²</span>
          <?php endif; ?>
          <?php if (!empty($prop['dormitorios'])): ?>
          <span class="prop-feature"><i class="fa-solid fa-bed"></i> <?= $prop['dormitorios'] ?> dorm.</span>
          <?php endif; ?>
          <?php if (!empty($prop['banos'])): ?>
          <span class="prop-feature"><i class="fa-solid fa-bath"></i> <?= $prop['banos'] ?> baños</span>
          <?php endif; ?>
        </div>
        <div class="prop-footer">
          <div class="prop-price">
            S/ <?= number_format($prop['precio'], 0, '.', ',') ?>
          </div>
          <a href="<?= BASE_URL ?>/public/propiedad.php?id=<?= $prop['id'] ?>" class="prop-contact-btn">
            <i class="fa-solid fa-eye"></i> Ver Detalle
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <div style="text-align:center;margin-top:36px;">
    <a href="<?= BASE_URL ?>/public/catalogo.php" class="pub-nav-cta">
      <i class="fa-solid fa-building"></i> Ver todas las propiedades
    </a>
  </div>
  <?php endif; ?>
</section>

<!-- Servicios -->
<section class="pub-services">
  <div class="pub-section-header">
    <span class="section-tag">Servicios</span>
    <h2>¿Qué hacemos por ti?</h2>
    <p>Ofrecemos soluciones integrales para todas tus necesidades inmobiliarias.</p>
  </div>
  <div class="services-grid">
    <div class="service-card">
      <div class="service-icon verde"><i class="fa-solid fa-handshake"></i></div>
      <h3>Promotoría</h3>
      <p>Desarrollamos y comercializamos proyectos inmobiliarios con los más altos estándares de calidad.</p>
      <a href="<?= BASE_URL ?>/public/promotoria.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">Ver más <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="service-card">
      <div class="service-icon dorado"><i class="fa-solid fa-key"></i></div>
      <h3>Corretaje</h3>
      <p>Intermediamos en la compra, venta y alquiler de propiedades con total transparencia y seguridad.</p>
      <a href="<?= BASE_URL ?>/public/corretaje.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">Ver más <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="service-card">
      <div class="service-icon azul"><i class="fa-solid fa-scale-balanced"></i></div>
      <h3>Tasaciones</h3>
      <p>Valuamos tu inmueble con metodología técnica para obtener el precio justo de mercado.</p>
      <a href="<?= BASE_URL ?>/public/tasacion.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">Ver más <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="service-card">
      <div class="service-icon morado"><i class="fa-solid fa-file-contract"></i></div>
      <h3>Saneamiento Legal</h3>
      <p>Regularizamos la situación legal de tu propiedad: títulos, inscripciones y trámites notariales.</p>
      <a href="<?= BASE_URL ?>/public/saneamiento.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">Ver más <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="service-card">
      <div class="service-icon verde"><i class="fa-solid fa-chart-line"></i></div>
      <h3>Asesoría de Inversión</h3>
      <p>Te orientamos para invertir en el sector inmobiliario con el mejor retorno posible.</p>
      <a href="<?= BASE_URL ?>/public/citas.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">Consultar <i class="fa-solid fa-arrow-right"></i></a>
    </div>
    <div class="service-card">
      <div class="service-icon dorado"><i class="fa-solid fa-house-circle-check"></i></div>
      <h3>Gestión de Alquileres</h3>
      <p>Administramos tu propiedad en alquiler: contratos, cobranzas y mantenimiento.</p>
      <a href="<?= BASE_URL ?>/public/citas.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">Consultar <i class="fa-solid fa-arrow-right"></i></a>
    </div>
  </div>
</section>

<?php
// Cargar reseñas aprobadas desde BD
$resenas = [];
try {
    $stmt = $pdo->query("SELECT * FROM resenas WHERE aprobada = 1 ORDER BY fecha DESC LIMIT 6");
    $resenas = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<!-- Testimonios -->
<section class="pub-section">
  <div class="pub-section-header">
    <span class="section-tag">Testimonios</span>
    <h2>Lo que dicen nuestros clientes</h2>
    <p>La satisfacción de nuestros clientes es nuestro mayor logro.</p>
  </div>

  <?php if (empty($resenas)): ?>
  <div style="text-align:center;padding:40px 20px;color:#aaa;">
    <i class="fa-regular fa-star" style="font-size:40px;display:block;margin-bottom:12px;color:#ddd;"></i>
    <p style="font-size:15px;">Aún no hay reseñas. ¡Sé el primero en calificarnos!</p>
  </div>
  <?php else: ?>
  <div class="testimonials-grid">
    <?php foreach ($resenas as $r):
      $estrellas = (int)$r['calificacion'];
      $iniciales = strtoupper(substr($r['nombre'], 0, 1)) . (strpos($r['nombre'], ' ') !== false ? strtoupper(substr(strrchr($r['nombre'], ' '), 1, 1)) : '');
    ?>
    <div class="testimonial-card">
      <div class="stars">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <i class="fa-solid fa-star<?= $i > $estrellas ? ' fa-regular' : '' ?>" style="color:<?= $i <= $estrellas ? '#f1c40f' : '#ddd' ?>;"></i>
        <?php endfor; ?>
      </div>
      <p class="testimonial-text">"<?= htmlspecialchars($r['comentario']) ?>"</p>
      <div class="testimonial-author">
        <div class="author-avatar"><?= htmlspecialchars($iniciales) ?></div>
        <div class="author-info">
          <strong><?= htmlspecialchars($r['nombre']) ?></strong>
          <span><?= htmlspecialchars($r['tipo_servicio'] ?: 'Cliente') ?><?= $r['ciudad'] ? ' — ' . htmlspecialchars($r['ciudad']) : '' ?></span>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div style="text-align:center;margin-top:32px;">
    <a href="<?= BASE_URL ?>/public/resena.php" class="pub-btn-main" style="display:inline-flex;align-items:center;gap:8px;padding:12px 28px;background:linear-gradient(135deg,var(--verde),var(--verde-claro));color:white;border-radius:var(--radio);font-size:14px;font-weight:700;text-decoration:none;">
      <i class="fa-solid fa-star"></i> Deja tu reseña
    </a>
  </div>
</section>

<!-- CTA Final -->
<section class="pub-cta">
  <h2>¿Quieres vender o comprar?</h2>
  <p>Contáctanos hoy y uno de nuestros asesores te atenderá personalmente para encontrar la mejor solución.</p>
  <div class="pub-cta-btns">
    <a href="<?= BASE_URL ?>/public/citas.php" class="pub-btn-main">
      <i class="fa-solid fa-calendar-check"></i> Agendar una Cita
    </a>
    <a href="tel:+51932359551" class="pub-btn-ghost">
      <i class="fa-solid fa-phone"></i> 932 359 551
    </a>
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
      <div class="footer-social" style="margin-top:16px;">
        <a href="https://www.facebook.com/tyfasesoriainmobiliaria" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
        <a href="https://www.instagram.com/tyf_asesoria_inmobiliaria?igsh=MTZzNmpmaXFsa291cw==" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
        <a href="https://www.tiktok.com/@tyf_inmobiliaria?_r=1&_t=ZS-94yfMSve94e" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
      </div>
    </div>
    <div class="footer-col">
      <h4>Servicios</h4>
      <ul>
        <li><a href="<?= BASE_URL ?>/public/promotoria.php"><i class="fa-solid fa-handshake"></i> Promotoría</a></li>
        <li><a href="<?= BASE_URL ?>/public/corretaje.php"><i class="fa-solid fa-key"></i> Corretaje</a></li>
        <li><a href="<?= BASE_URL ?>/public/tasacion.php"><i class="fa-solid fa-scale-balanced"></i> Tasaciones</a></li>
        <li><a href="<?= BASE_URL ?>/public/saneamiento.php"><i class="fa-solid fa-file-contract"></i> Saneamiento Legal</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Accesos</h4>
      <ul>
        <li><a href="<?= BASE_URL ?>/public/index.php"><i class="fa-solid fa-house"></i> Inicio</a></li>
        <li><a href="<?= BASE_URL ?>/public/catalogo.php"><i class="fa-solid fa-building"></i> Propiedades</a></li>
        <li><a href="<?= BASE_URL ?>/public/citas.php"><i class="fa-solid fa-calendar-check"></i> Agendar Cita</a></li>
        <li><a href="<?= BASE_URL ?>/public/tasacion.php"><i class="fa-solid fa-magnifying-glass-dollar"></i> Solicitar Tasación</a></li>
        <li><a href="<?= BASE_URL ?>/portal/login.php"><i class="fa-solid fa-user-circle"></i> Portal Cliente</a></li>
        <li><a href="<?= BASE_URL ?>/public/resena.php"><i class="fa-solid fa-star"></i> Deja tu Reseña</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4>Contacto</h4>
      <ul>
        <li><a href="tel:+51932359551"><i class="fa-solid fa-phone"></i> 932 359 551</a></li>
        <li><a href="mailto:tyfasesoriainmobiliaria@gmail.com"><i class="fa-solid fa-envelope"></i> tyfasesoriainmobiliaria@gmail.com</a></li>
        <li><a href="#"><i class="fa-solid fa-location-dot"></i> Chiclayo, Lambayeque</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <p>© <?= date('Y') ?> T&amp;F Inmobiliaria. Todos los derechos reservados.</p>
  </div>
</footer>

<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>/public/assets/js/public.js"></script>
</body>
</html>


