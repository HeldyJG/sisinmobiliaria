<?php
require_once '../includes/config.php';

$tipo      = htmlspecialchars($_GET['tipo'] ?? '');
$ubicacion = htmlspecialchars($_GET['ubicacion'] ?? '');
$precio_min = (float)($_GET['precio_min'] ?? 0);
$precio_max = (float)($_GET['precio_max'] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="shortcut icon" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <title>Catálogo de Propiedades — T&F Inmobiliaria</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/public.css">
  <style>
    .catalogo-layout { display: grid; grid-template-columns: 280px 1fr; gap: 28px; padding: 40px 5%; max-width: 1400px; margin: 0 auto; }
    .catalogo-filters { background: var(--blanco); border-radius: var(--radio-lg); padding: 24px; box-shadow: var(--sombra-md); height: fit-content; position: sticky; top: 90px; }
    .catalogo-filters h3 { font-family: var(--font-mono); font-size: 16px; margin-bottom: 20px; color: var(--gris-oscuro); display: flex; align-items: center; gap: 8px; }
    .filter-group { margin-bottom: 20px; }
    .filter-group label { display: block; font-size: 12px; font-weight: 700; color: var(--gris-medio); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
    .filter-group select, .filter-group input { width: 100%; padding: 10px 12px; border: 2px solid #e8e8ef; border-radius: var(--radio); font-size: 14px; outline: none; transition: var(--trans); background: #fafafa; }
    .filter-group select:focus, .filter-group input:focus { border-color: var(--verde); background: var(--blanco); }
    .filter-price-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .btn-filter-apply { width: 100%; padding: 12px; background: linear-gradient(135deg, var(--verde), var(--verde-claro)); color: var(--blanco); border: none; border-radius: var(--radio); font-size: 14px; font-weight: 700; cursor: pointer; transition: var(--trans); display: flex; align-items: center; justify-content: center; gap: 8px; }
    .btn-filter-apply:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,122,74,0.4); }
    .btn-filter-clear { width: 100%; padding: 10px; background: var(--gris-claro); color: var(--gris-medio); border: none; border-radius: var(--radio); font-size: 13px; font-weight: 600; cursor: pointer; margin-top: 8px; transition: var(--trans); }
    .btn-filter-clear:hover { background: #e0e0e8; }
    .catalogo-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
    .catalogo-count { font-size: 14px; color: var(--gris-medio); }
    .catalogo-count strong { color: var(--gris-oscuro); }
    .catalogo-loading { text-align: center; padding: 60px 20px; color: var(--gris-medio); }
    .catalogo-loading i { font-size: 36px; color: var(--verde); margin-bottom: 12px; display: block; animation: spin 1s linear infinite; }
    @media (max-width: 1023px) {
      .catalogo-layout { grid-template-columns: 1fr; }
      .catalogo-filters { position: static; }
    }
    @media (max-width: 767px) {
      .catalogo-layout { padding: 20px 4%; }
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

<!-- Hero pequeño -->
<div style="background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));padding:40px 5%;color:white;">
  <div style="max-width:1400px;margin:0 auto;">
    <h1 style="font-family:var(--font-serif);font-size:32px;color:white;margin-bottom:8px;">Catálogo de Propiedades</h1>
    <p style="color:rgba(255,255,255,0.8);font-size:15px;">Encuentra la propiedad perfecta para ti en Chiclayo y Lambayeque</p>
  </div>
</div>

<div class="catalogo-layout">
  <!-- Filtros -->
  <aside class="catalogo-filters">
    <h3><i class="fa-solid fa-sliders" style="color:var(--verde);"></i> Filtros</h3>
    <form id="filterForm">
      <div class="filter-group">
        <label>Tipo de propiedad</label>
        <select name="tipo" id="filterTipo">
          <option value="">Todos los tipos</option>
          <option value="Casa" <?= $tipo === 'Casa' ? 'selected' : '' ?>>Casa</option>
          <option value="Departamento" <?= $tipo === 'Departamento' ? 'selected' : '' ?>>Departamento</option>
          <option value="Terreno" <?= $tipo === 'Terreno' ? 'selected' : '' ?>>Terreno</option>
          <option value="Local" <?= $tipo === 'Local' ? 'selected' : '' ?>>Local</option>
        </select>
      </div>
      <div class="filter-group">
        <label>Ubicación</label>
        <input type="text" name="ubicacion" id="filterUbicacion" placeholder="Ej: Chiclayo, Pimentel..." value="<?= $ubicacion ?>">
      </div>
      <div class="filter-group">
        <label>Rango de precio (S/)</label>
        <div class="filter-price-row">
          <input type="number" name="precio_min" id="filterPrecioMin" placeholder="Mínimo" value="<?= $precio_min ?: '' ?>">
          <input type="number" name="precio_max" id="filterPrecioMax" placeholder="Máximo" value="<?= $precio_max ?: '' ?>">
        </div>
      </div>
      <button type="submit" class="btn-filter-apply">
        <i class="fa-solid fa-magnifying-glass"></i> Aplicar Filtros
      </button>
      <button type="button" class="btn-filter-clear" id="btnClearFilters">
        <i class="fa-solid fa-xmark"></i> Limpiar filtros
      </button>
    </form>
  </aside>

  <!-- Resultados -->
  <div>
    <div class="catalogo-header">
      <div class="catalogo-count" id="catalogoCount">Cargando propiedades...</div>
    </div>
    <div class="pub-props-grid" id="propiedadesGrid">
      <div class="catalogo-loading" style="grid-column:1/-1;">
        <i class="fa-solid fa-spinner"></i>
        <p>Cargando propiedades...</p>
      </div>
    </div>
    <div id="paginacion" style="display:flex;gap:6px;margin-top:24px;flex-wrap:wrap;align-items:center;"></div>
  </div>
</div>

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
(function() {
  var currentPage = 1;
  var currentFilters = {
    tipo: '<?= addslashes($tipo) ?>',
    ubicacion: '<?= addslashes($ubicacion) ?>',
    precio_min: '<?= $precio_min ?: '' ?>',
    precio_max: '<?= $precio_max ?: '' ?>'
  };

  function buildUrl(page) {
    var params = new URLSearchParams();
    params.set('estado', 'Disponible');
    params.set('page', page);
    if (currentFilters.tipo) params.set('tipo', currentFilters.tipo);
    if (currentFilters.ubicacion) params.set('ubicacion', currentFilters.ubicacion);
    if (currentFilters.precio_min) params.set('precio_min', currentFilters.precio_min);
    if (currentFilters.precio_max) params.set('precio_max', currentFilters.precio_max);
    return BASE_URL + '/api/propiedades.php?' + params.toString();
  }

  function renderCard(p) {
    var img = p.imagen_principal
      ? '<img src="' + BASE_URL + '/' + p.imagen_principal + '" alt="' + escHtml(p.titulo) + '">'
      : '<i class="fa-solid fa-building" style="color:#aaa;font-size:48px;"></i>';
    var features = '';
    if (p.area_m2) features += '<span class="prop-feature"><i class="fa-solid fa-ruler-combined"></i> ' + p.area_m2 + ' m²</span>';
    if (p.dormitorios) features += '<span class="prop-feature"><i class="fa-solid fa-bed"></i> ' + p.dormitorios + ' dorm.</span>';
    if (p.banos) features += '<span class="prop-feature"><i class="fa-solid fa-bath"></i> ' + p.banos + ' baños</span>';
    return '<div class="pub-prop-card">' +
      '<div class="prop-img-area">' + img + '<span class="prop-category-tag">' + escHtml(p.tipo) + '</span></div>' +
      '<div class="prop-body">' +
        '<div class="prop-title">' + escHtml(p.titulo) + '</div>' +
        '<div class="prop-location"><i class="fa-solid fa-location-dot"></i> ' + escHtml(p.ubicacion || 'Chiclayo') + '</div>' +
        (features ? '<div class="prop-features">' + features + '</div>' : '') +
        '<div class="prop-footer">' +
          '<div class="prop-price">S/ ' + Number(p.precio).toLocaleString('es-PE') + '</div>' +
          '<a href="' + BASE_URL + '/public/propiedad.php?id=' + p.id + '" class="prop-contact-btn"><i class="fa-solid fa-eye"></i> Ver Detalle</a>' +
        '</div>' +
      '</div>' +
    '</div>';
  }

  function renderPagination(page, pages) {
    var el = document.getElementById('paginacion');
    if (pages <= 1) { el.innerHTML = ''; return; }
    var html = '';
    if (page > 1) html += '<button class="page-btn" onclick="loadPage(' + (page-1) + ')"><i class="fa-solid fa-chevron-left"></i></button>';
    for (var i = 1; i <= pages; i++) {
      html += '<button class="page-btn' + (i === page ? ' active' : '') + '" onclick="loadPage(' + i + ')">' + i + '</button>';
    }
    if (page < pages) html += '<button class="page-btn" onclick="loadPage(' + (page+1) + ')"><i class="fa-solid fa-chevron-right"></i></button>';
    el.innerHTML = html;
  }

  function escHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  window.loadPage = function(page) {
    currentPage = page;
    var grid = document.getElementById('propiedadesGrid');
    grid.innerHTML = '<div class="catalogo-loading" style="grid-column:1/-1;"><i class="fa-solid fa-spinner"></i><p>Cargando...</p></div>';
    window.scrollTo({ top: 0, behavior: 'smooth' });

    fetch(buildUrl(page))
      .then(function(r) { return r.json(); })
      .then(function(data) {
        if (!data.success) throw new Error(data.error || 'Error');
        var count = document.getElementById('catalogoCount');
        count.innerHTML = 'Se encontraron <strong>' + data.total + '</strong> propiedades';

        if (!data.data || data.data.length === 0) {
          grid.innerHTML = '<div class="no-results" style="grid-column:1/-1;">' +
            '<i class="fa-solid fa-building-circle-xmark"></i>' +
            '<h3>Sin resultados</h3>' +
            '<p>No encontramos propiedades con esos filtros. Intenta ampliar tu búsqueda.</p>' +
            '</div>';
          document.getElementById('paginacion').innerHTML = '';
          return;
        }

        grid.innerHTML = data.data.map(renderCard).join('');
        renderPagination(data.page, data.pages);
      })
      .catch(function(err) {
        grid.innerHTML = '<div class="no-results" style="grid-column:1/-1;">' +
          '<i class="fa-solid fa-triangle-exclamation"></i>' +
          '<h3>Error al cargar</h3><p>Intenta recargar la página.</p></div>';
      });
  };

  // Filtros
  document.getElementById('filterForm').addEventListener('submit', function(e) {
    e.preventDefault();
    currentFilters.tipo = document.getElementById('filterTipo').value;
    currentFilters.ubicacion = document.getElementById('filterUbicacion').value;
    currentFilters.precio_min = document.getElementById('filterPrecioMin').value;
    currentFilters.precio_max = document.getElementById('filterPrecioMax').value;
    loadPage(1);
  });

  document.getElementById('btnClearFilters').addEventListener('click', function() {
    document.getElementById('filterTipo').value = '';
    document.getElementById('filterUbicacion').value = '';
    document.getElementById('filterPrecioMin').value = '';
    document.getElementById('filterPrecioMax').value = '';
    currentFilters = { tipo: '', ubicacion: '', precio_min: '', precio_max: '' };
    loadPage(1);
  });

  // Carga inicial
  loadPage(1);
})();
</script>
</body>
</html>


