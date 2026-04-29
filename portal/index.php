<?php
require_once '../includes/config.php';
require_once '../includes/brand.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar sesión de cliente (no de admin)
if (empty($_SESSION['cliente_id'])) {
    header('Location: ' . BASE_URL . '/portal/login.php');
    exit;
}

$cliente_id     = (int)$_SESSION['cliente_id'];
$cliente_nombre = htmlspecialchars($_SESSION['cliente_nombre'] ?? '');
$cliente_email  = htmlspecialchars($_SESSION['cliente_email'] ?? '');

// Cargar datos completos del cliente
$cliente    = null;
$propiedad  = null;
$citas      = [];
$documentos = [];

try {
    $stmt = $pdo->prepare("SELECT * FROM clientes_portal WHERE id = ? AND activo = 1");
    $stmt->execute([$cliente_id]);
    $cliente = $stmt->fetch();

    if (!$cliente) {
        session_destroy();
        header('Location: ' . BASE_URL . '/portal/login.php');
        exit;
    }

    // Propiedad de interés
    if (!empty($cliente['propiedad_id'])) {
        $stmt2 = $pdo->prepare("
            SELECT p.*,
                   (SELECT pi.ruta FROM propiedad_imagenes pi WHERE pi.propiedad_id = p.id ORDER BY pi.orden ASC LIMIT 1) AS imagen_principal
            FROM propiedades p WHERE p.id = ?
        ");
        $stmt2->execute([$cliente['propiedad_id']]);
        $propiedad = $stmt2->fetch();
    }

    // Citas agendadas por email del cliente
    $stmt3 = $pdo->prepare("
        SELECT * FROM citas
        WHERE email = ?
        ORDER BY fecha DESC
        LIMIT 10
    ");
    $stmt3->execute([$cliente['email']]);
    $citas = $stmt3->fetchAll();

    // Documentos visibles al cliente
    $stmt4 = $pdo->prepare("
        SELECT d.*, u.nombre AS subido_por_nombre
        FROM documentos_cliente d
        LEFT JOIN usuarios u ON u.id = d.subido_por
        WHERE d.cliente_id = ? AND d.visible_cliente = 1
        ORDER BY d.fecha_subida DESC
    ");
    $stmt4->execute([$cliente_id]);
    $documentos = $stmt4->fetchAll();

} catch (Exception $e) {
    // Continuar con datos vacíos
}

// Hitos del proceso
$hitos = [
    'Primer contacto'   => ['icon' => 'fa-handshake',       'label' => 'Primer contacto'],
    'Visita realizada'  => ['icon' => 'fa-house-circle-check','label' => 'Visita realizada'],
    'Propuesta enviada' => ['icon' => 'fa-file-contract',    'label' => 'Propuesta enviada'],
    'Contrato firmado'  => ['icon' => 'fa-pen-to-square',    'label' => 'Contrato firmado'],
    'Entrega'           => ['icon' => 'fa-key',              'label' => 'Entrega'],
];

$etapa_actual = $cliente['etapa_proceso'] ?? 'Primer contacto';
$hito_keys    = array_keys($hitos);
$etapa_index  = array_search($etapa_actual, $hito_keys);
if ($etapa_index === false) $etapa_index = 0;

// Colores de estado de citas
$estado_cita_colors = [
    'Pendiente'     => ['bg' => '#fef5e0', 'color' => '#c8800a'],
    'Confirmada'    => ['bg' => '#e8f5ee', 'color' => '#1a7a4a'],
    'Cancelada'     => ['bg' => '#fef0f0', 'color' => '#c0392b'],
    'Reprogramada'  => ['bg' => '#e8f0fe', 'color' => '#2980b9'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Portal — T&amp;F Asesoría y Consultoría Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <style>
    body { background: #f0f2f5; }

    /* ── Portal layout ─────────────────────────────────────── */
    .portal-topbar {
      background: var(--blanco);
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 5%;
      box-shadow: 0 2px 10px rgba(0,0,0,0.06);
      position: sticky;
      top: 0;
      z-index: 200;
    }
    .portal-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      font-family: var(--font-serif);
      font-size: 18px;
      font-weight: 700;
      color: var(--verde-oscuro);
      text-decoration: none;
    }
    .portal-logo-icon {
      width: 38px;
      height: 38px;
      background: linear-gradient(135deg, var(--verde), var(--verde-claro));
      border-radius: 9px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 16px;
    }
    .portal-user {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .portal-avatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--verde), var(--verde-claro));
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-weight: 700;
      font-size: 14px;
      flex-shrink: 0;
    }
    .portal-user-info strong { font-size: 14px; color: var(--gris-oscuro); display: block; }
    .portal-user-info span { font-size: 12px; color: #aaa; }
    .portal-logout {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      background: var(--rojo-suave);
      color: var(--rojo);
      border: none;
      border-radius: var(--radio);
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      transition: var(--trans);
    }
    .portal-logout:hover { background: var(--rojo); color: white; }

    /* ── Contenido ─────────────────────────────────────────── */
    .portal-content {
      max-width: 1100px;
      margin: 0 auto;
      padding: 32px 5%;
    }

    .portal-welcome {
      margin-bottom: 28px;
    }
    .portal-welcome h1 {
      font-family: var(--font-serif);
      font-size: 28px;
      color: var(--gris-oscuro);
      margin-bottom: 4px;
    }
    .portal-welcome p { font-size: 14px; color: var(--gris-medio); }

    /* ── Cards ─────────────────────────────────────────────── */
    .portal-card {
      background: var(--blanco);
      border-radius: var(--radio-lg);
      box-shadow: var(--sombra-md);
      margin-bottom: 24px;
      overflow: hidden;
    }
    .portal-card-header {
      padding: 18px 24px;
      border-bottom: 1px solid #f0f0f5;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .portal-card-header h2 {
      font-family: var(--font-mono);
      font-size: 16px;
      font-weight: 700;
      color: var(--gris-oscuro);
    }
    .portal-card-header i { color: var(--verde); font-size: 16px; }
    .portal-card-body { padding: 24px; }

    /* ── Timeline horizontal (> 768px) ─────────────────────── */
    .timeline-h {
      display: flex;
      align-items: flex-start;
      position: relative;
      padding: 8px 0 16px;
    }
    .timeline-h::before {
      content: '';
      position: absolute;
      top: 28px;
      left: 28px;
      right: 28px;
      height: 3px;
      background: #e0e0e8;
      z-index: 0;
    }
    .timeline-h-step {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
      position: relative;
      z-index: 1;
    }
    .timeline-h-icon {
      width: 52px;
      height: 52px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      border: 3px solid #e0e0e8;
      background: var(--blanco);
      transition: var(--trans);
    }
    .timeline-h-step.done .timeline-h-icon {
      background: var(--verde);
      border-color: var(--verde);
      color: white;
    }
    .timeline-h-step.active .timeline-h-icon {
      background: var(--verde);
      border-color: var(--verde);
      color: white;
      box-shadow: 0 0 0 6px rgba(26,122,74,0.15);
    }
    .timeline-h-step.pending .timeline-h-icon {
      color: #ccc;
    }
    .timeline-h-label {
      font-size: 12px;
      font-weight: 600;
      color: var(--gris-medio);
      text-align: center;
      max-width: 90px;
      line-height: 1.3;
    }
    .timeline-h-step.done .timeline-h-label,
    .timeline-h-step.active .timeline-h-label {
      color: var(--verde);
    }
    .timeline-h-step.active .timeline-h-label {
      font-weight: 700;
    }

    /* ── Timeline vertical (móvil) ─────────────────────────── */
    .timeline-v { display: none; }
    .timeline-v-step {
      display: flex;
      gap: 16px;
      padding-bottom: 20px;
      position: relative;
    }
    .timeline-v-step:not(:last-child)::before {
      content: '';
      position: absolute;
      left: 20px;
      top: 44px;
      bottom: 0;
      width: 2px;
      background: #e0e0e8;
    }
    .timeline-v-step.done::before,
    .timeline-v-step.active::before { background: var(--verde); }
    .timeline-v-icon {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 16px;
      border: 2px solid #e0e0e8;
      background: var(--blanco);
      flex-shrink: 0;
    }
    .timeline-v-step.done .timeline-v-icon,
    .timeline-v-step.active .timeline-v-icon {
      background: var(--verde);
      border-color: var(--verde);
      color: white;
    }
    .timeline-v-step.active .timeline-v-icon {
      box-shadow: 0 0 0 5px rgba(26,122,74,0.15);
    }
    .timeline-v-info strong { font-size: 14px; color: var(--gris-oscuro); display: block; }
    .timeline-v-info span { font-size: 12px; color: #aaa; }
    .timeline-v-step.done .timeline-v-info strong,
    .timeline-v-step.active .timeline-v-info strong { color: var(--verde); }

    /* ── Citas ─────────────────────────────────────────────── */
    .cita-item {
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 14px 0;
      border-bottom: 1px solid #f0f0f5;
    }
    .cita-item:last-child { border-bottom: none; }
    .cita-date {
      width: 52px;
      height: 52px;
      background: var(--verde-suave);
      border-radius: var(--radio-md);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .cita-date-day { font-size: 20px; font-weight: 800; color: var(--verde); line-height: 1; }
    .cita-date-month { font-size: 10px; font-weight: 700; color: var(--verde); text-transform: uppercase; }
    .cita-info { flex: 1; }
    .cita-info strong { font-size: 14px; color: var(--gris-oscuro); display: block; }
    .cita-info span { font-size: 12px; color: #aaa; }
    .cita-badge {
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      white-space: nowrap;
    }

    /* ── Documentos ────────────────────────────────────────── */
    .doc-item {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 14px 0;
      border-bottom: 1px solid #f0f0f5;
    }
    .doc-item:last-child { border-bottom: none; }
    .doc-icon {
      width: 44px;
      height: 44px;
      background: #fef0f0;
      border-radius: var(--radio-md);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #e74c3c;
      font-size: 20px;
      flex-shrink: 0;
    }
    .doc-info { flex: 1; }
    .doc-info strong { font-size: 14px; color: var(--gris-oscuro); display: block; }
    .doc-info span { font-size: 12px; color: #aaa; }
    .doc-download {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      background: var(--verde-suave);
      color: var(--verde);
      border-radius: var(--radio);
      font-size: 12px;
      font-weight: 600;
      text-decoration: none;
      transition: var(--trans);
      white-space: nowrap;
    }
    .doc-download:hover { background: var(--verde); color: white; }

    /* ── Propiedad card ────────────────────────────────────── */
    .prop-mini {
      display: flex;
      gap: 16px;
      align-items: flex-start;
    }
    .prop-mini-img {
      width: 100px;
      height: 80px;
      border-radius: var(--radio-md);
      background: linear-gradient(135deg, #d4edda, #a8d5b5);
      overflow: hidden;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .prop-mini-img img { width: 100%; height: 100%; object-fit: cover; }
    .prop-mini-info strong { font-size: 15px; color: var(--gris-oscuro); display: block; margin-bottom: 4px; }
    .prop-mini-info span { font-size: 13px; color: var(--gris-medio); display: block; }
    .prop-mini-price { font-family: var(--font-mono); font-size: 18px; font-weight: 700; color: var(--verde); margin-top: 6px; }

    /* ── Responsive ────────────────────────────────────────── */
    @media (max-width: 767px) {
      .portal-topbar { padding: 0 4%; }
      .portal-user-info { display: none; }
      .portal-content { padding: 20px 4%; }
      .portal-welcome h1 { font-size: 22px; }
      .timeline-h { display: none; }
      .timeline-v { display: block; }
      .portal-card-body { padding: 16px; }
      .prop-mini { flex-direction: column; }
      .prop-mini-img { width: 100%; height: 160px; }
    }
  </style>
</head>
<body>

<!-- Topbar del portal -->
<header class="portal-topbar">
  <a href="<?= BASE_URL ?>/public/index.php" class="portal-logo">
    <div class="portal-logo-icon"><i class="fa-solid fa-building"></i></div>
    T&amp;F Inmobiliaria
  </a>
  <div class="portal-user">
    <div class="portal-avatar"><?= strtoupper(substr($cliente_nombre, 0, 1)) ?></div>
    <div class="portal-user-info">
      <strong><?= $cliente_nombre ?></strong>
      <span>Portal Cliente</span>
    </div>
    <a href="<?= BASE_URL ?>/portal/perfil.php"
       style="display:flex;align-items:center;gap:6px;padding:8px 14px;background:#f0f0f5;color:#4a4a52;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;transition:all .3s;"
       onmouseover="this.style.background='#e8f5ee';this.style.color='#1a7a4a';"
       onmouseout="this.style.background='#f0f0f5';this.style.color='#4a4a52';">
      <i class="fa-solid fa-user-circle"></i> Mi Perfil
    </a>
    <a href="<?= BASE_URL ?>/portal/logout.php" class="portal-logout">
      <i class="fa-solid fa-right-from-bracket"></i> Salir
    </a>
  </div>
</header>

<div class="portal-content">

  <!-- Bienvenida -->
  <div class="portal-welcome">
    <h1>Hola, <?= $cliente_nombre ?> 👋</h1>
    <p>Aquí puedes seguir el estado de tu proceso inmobiliario con T&amp;F.</p>
  </div>

  <!-- Línea de tiempo del proceso -->
  <div class="portal-card">
    <div class="portal-card-header">
      <i class="fa-solid fa-timeline"></i>
      <h2>Estado de tu Proceso</h2>
      <span style="margin-left:auto;background:var(--verde-suave);color:var(--verde);font-size:12px;font-weight:700;padding:4px 12px;border-radius:20px;">
        <?= htmlspecialchars($etapa_actual) ?>
      </span>
    </div>
    <div class="portal-card-body">

      <!-- Timeline horizontal (escritorio) -->
      <div class="timeline-h">
        <?php foreach ($hito_keys as $i => $hito): ?>
        <?php
          $state = 'pending';
          if ($i < $etapa_index) $state = 'done';
          elseif ($i === $etapa_index) $state = 'active';
        ?>
        <div class="timeline-h-step <?= $state ?>">
          <div class="timeline-h-icon">
            <?php if ($state === 'done'): ?>
              <i class="fa-solid fa-check"></i>
            <?php else: ?>
              <i class="fa-solid <?= $hitos[$hito]['icon'] ?>"></i>
            <?php endif; ?>
          </div>
          <div class="timeline-h-label"><?= htmlspecialchars($hitos[$hito]['label']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Timeline vertical (móvil) -->
      <div class="timeline-v">
        <?php foreach ($hito_keys as $i => $hito): ?>
        <?php
          $state = 'pending';
          if ($i < $etapa_index) $state = 'done';
          elseif ($i === $etapa_index) $state = 'active';
        ?>
        <div class="timeline-v-step <?= $state ?>">
          <div class="timeline-v-icon">
            <?php if ($state === 'done'): ?>
              <i class="fa-solid fa-check"></i>
            <?php else: ?>
              <i class="fa-solid <?= $hitos[$hito]['icon'] ?>"></i>
            <?php endif; ?>
          </div>
          <div class="timeline-v-info">
            <strong><?= htmlspecialchars($hitos[$hito]['label']) ?></strong>
            <span><?= $state === 'active' ? 'Etapa actual' : ($state === 'done' ? 'Completado' : 'Pendiente') ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    </div>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">

    <!-- Citas agendadas -->
    <div class="portal-card">
      <div class="portal-card-header">
        <i class="fa-solid fa-calendar-check"></i>
        <h2>Mis Citas</h2>
      </div>
      <div class="portal-card-body">
        <?php if (empty($citas)): ?>
        <div style="text-align:center;padding:20px;color:var(--gris-medio);">
          <i class="fa-regular fa-calendar" style="font-size:32px;color:#ddd;display:block;margin-bottom:10px;"></i>
          <p style="font-size:13px;">No tienes citas registradas.</p>
          <a href="<?= BASE_URL ?>/public/citas.php" style="display:inline-flex;align-items:center;gap:6px;margin-top:12px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">
            <i class="fa-solid fa-plus"></i> Agendar una cita
          </a>
        </div>
        <?php else: ?>
        <?php foreach ($citas as $cita): ?>
        <?php
          $fecha_ts = strtotime($cita['fecha']);
          $colors   = $estado_cita_colors[$cita['estado']] ?? ['bg' => '#f0f0f5', 'color' => '#888'];
        ?>
        <div class="cita-item">
          <div class="cita-date">
            <div class="cita-date-day"><?= date('d', $fecha_ts) ?></div>
            <div class="cita-date-month"><?= date('M', $fecha_ts) ?></div>
          </div>
          <div class="cita-info">
            <strong><?= htmlspecialchars($cita['tipo_servicio']) ?></strong>
            <span>Ref: <?= htmlspecialchars($cita['numero_referencia']) ?></span>
          </div>
          <span class="cita-badge" style="background:<?= $colors['bg'] ?>;color:<?= $colors['color'] ?>;">
            <?= htmlspecialchars($cita['estado']) ?>
          </span>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Documentos disponibles -->
    <div class="portal-card">
      <div class="portal-card-header">
        <i class="fa-solid fa-folder-open"></i>
        <h2>Mis Documentos</h2>
      </div>
      <div class="portal-card-body">
        <?php if (empty($documentos)): ?>
        <div style="text-align:center;padding:20px;color:var(--gris-medio);">
          <i class="fa-regular fa-folder-open" style="font-size:32px;color:#ddd;display:block;margin-bottom:10px;"></i>
          <p style="font-size:13px;">No hay documentos disponibles aún.</p>
        </div>
        <?php else: ?>
        <?php foreach ($documentos as $doc): ?>
        <div class="doc-item">
          <div class="doc-icon"><i class="fa-solid fa-file-pdf"></i></div>
          <div class="doc-info">
            <strong><?= htmlspecialchars($doc['nombre']) ?></strong>
            <span><?= date('d/m/Y', strtotime($doc['fecha_subida'])) ?></span>
          </div>
          <a href="<?= BASE_URL ?>/<?= htmlspecialchars($doc['ruta']) ?>" target="_blank" class="doc-download">
            <i class="fa-solid fa-download"></i> Descargar
          </a>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

  </div>

  <!-- Propiedad de interés -->
  <?php if ($propiedad): ?>
  <div class="portal-card">
    <div class="portal-card-header">
      <i class="fa-solid fa-building"></i>
      <h2>Propiedad de Interés</h2>
    </div>
    <div class="portal-card-body">
      <div class="prop-mini">
        <div class="prop-mini-img">
          <?php if (!empty($propiedad['imagen_principal'])): ?>
            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($propiedad['imagen_principal']) ?>" alt="<?= htmlspecialchars($propiedad['titulo']) ?>">
          <?php else: ?>
            <i class="fa-solid fa-building" style="font-size:32px;color:rgba(26,122,74,0.3);"></i>
          <?php endif; ?>
        </div>
        <div class="prop-mini-info">
          <strong><?= htmlspecialchars($propiedad['titulo']) ?></strong>
          <span><i class="fa-solid fa-location-dot" style="color:var(--verde);"></i> <?= htmlspecialchars($propiedad['ubicacion'] ?? '') ?></span>
          <span><i class="fa-solid fa-tag" style="color:var(--verde);"></i> <?= htmlspecialchars($propiedad['tipo']) ?></span>
          <?php if (!empty($propiedad['area_m2'])): ?>
          <span><i class="fa-solid fa-ruler-combined" style="color:var(--verde);"></i> <?= $propiedad['area_m2'] ?> m²</span>
          <?php endif; ?>
          <div class="prop-mini-price">S/ <?= number_format($propiedad['precio'], 0, '.', ',') ?></div>
          <a href="<?= BASE_URL ?>/public/propiedad.php?id=<?= $propiedad['id'] ?>"
             style="display:inline-flex;align-items:center;gap:6px;margin-top:10px;color:var(--verde);font-size:13px;font-weight:600;text-decoration:none;">
            <i class="fa-solid fa-eye"></i> Ver ficha completa
          </a>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Mensajes del asesor -->
  <div class="portal-card" id="seccionMensajes">
    <div class="portal-card-header" style="justify-content:space-between;">
      <div style="display:flex;align-items:center;gap:10px;">
        <i class="fa-solid fa-envelope" style="color:var(--verde);font-size:16px;"></i>
        <h2 style="font-family:var(--font-mono);font-size:16px;font-weight:700;color:var(--gris-oscuro);margin:0;">Mensajes de tu Asesor</h2>
      </div>
      <span id="msgBadge" style="display:none;background:#e74c3c;color:white;font-size:11px;font-weight:700;padding:3px 9px;border-radius:20px;"></span>
    </div>

    <!-- Hilo de mensajes -->
    <div id="hiloMensajes" style="max-height:360px;overflow-y:auto;padding:16px 24px;display:flex;flex-direction:column;gap:12px;">
      <div style="text-align:center;color:#aaa;font-size:13px;padding:20px 0;">
        <i class="fa-regular fa-envelope" style="font-size:28px;display:block;margin-bottom:8px;color:#ddd;"></i>
        Cargando mensajes...
      </div>
    </div>

    <!-- Formulario de respuesta -->
    <div style="padding:16px 24px;border-top:1px solid #f0f0f5;background:#fafafa;">
      <p style="font-size:12px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:10px;">
        <i class="fa-solid fa-reply" style="color:var(--verde);"></i> Responder a tu asesor
      </p>
      <textarea id="msgCuerpo" rows="3" placeholder="Escribe tu mensaje aquí..."
                style="width:100%;padding:10px 14px;border:2px solid #e8e8ef;border-radius:10px;font-size:14px;font-family:inherit;outline:none;resize:vertical;transition:all .3s;min-height:80px;"
                onfocus="this.style.borderColor='#1a7a4a'" onblur="this.style.borderColor='#e8e8ef'"></textarea>
      <!-- Adjunto -->
      <div style="margin-top:8px;">
        <input type="file" id="msgArchivo" style="display:none;" multiple onchange="agregarArchivosPortal()">
        <button type="button" onclick="document.getElementById('msgArchivo').click()"
                style="padding:8px 14px;background:#f0f0f5;border:1px dashed #ccc;border-radius:8px;font-size:13px;font-weight:600;color:#555;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
          <i class="fa-solid fa-paperclip"></i> Adjuntar archivos
        </button>
        <div id="previewArchivos" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;"></div>
      </div>
      <div id="msgAlert" style="display:none;padding:10px 14px;border-radius:8px;font-size:13px;margin-top:8px;"></div>
      <button onclick="enviarMensajePortal()" id="btnEnviarMsg"
              style="margin-top:10px;padding:11px 22px;background:linear-gradient(135deg,#1a7a4a,#2eba72);color:white;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;font-family:inherit;transition:all .3s;">
        <i class="fa-solid fa-paper-plane"></i> Enviar mensaje
      </button>
    </div>
  </div>

  <!-- Contacto rápido -->
  <div style="background:linear-gradient(135deg,var(--verde-oscuro),var(--verde));border-radius:var(--radio-lg);padding:24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
    <div>
      <h3 style="font-family:var(--font-serif);font-size:18px;color:white;margin-bottom:4px;">¿Tienes alguna consulta?</h3>
      <p style="font-size:13px;color:rgba(255,255,255,0.8);">Nuestro equipo está disponible para ayudarte.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="tel:+51932359551" style="display:flex;align-items:center;gap:8px;padding:10px 18px;background:rgba(255,255,255,0.15);color:white;border-radius:var(--radio);font-size:13px;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,0.3);">
        <i class="fa-solid fa-phone"></i> 932 359 551
      </a>
      <a href="<?= BASE_URL ?>/public/citas.php" style="display:flex;align-items:center;gap:8px;padding:10px 18px;background:var(--dorado);color:white;border-radius:var(--radio);font-size:13px;font-weight:700;text-decoration:none;">
        <i class="fa-solid fa-calendar-plus"></i> Agendar Cita
      </a>
    </div>
  </div>

</div>

<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
<script>
var CLIENTE_ID = <?= $cliente_id ?>;

function cargarMensajes() {
  fetch(BASE_URL + '/api/mensajes.php?portal=1', { credentials: 'same-origin' })
    .then(function(r) { return r.json(); })
    .then(function(d) {
      var hilo = document.getElementById('hiloMensajes');
      if (!d.success || !d.data.length) {
        hilo.innerHTML = '<div style="text-align:center;color:#aaa;font-size:13px;padding:20px 0;"><i class="fa-regular fa-envelope" style="font-size:28px;display:block;margin-bottom:8px;color:#ddd;"></i>Aún no tienes mensajes de tu asesor.</div>';
        return;
      }

      var noLeidos = d.data.filter(function(m) { return !parseInt(m.leido) && m.remitente === 'asesor'; }).length;
      var badge = document.getElementById('msgBadge');
      if (badge) {
        if (noLeidos > 0) { badge.textContent = noLeidos + ' nuevo' + (noLeidos > 1 ? 's' : ''); badge.style.display = 'inline'; }
        else { badge.style.display = 'none'; }
      }

      hilo.innerHTML = d.data.map(function(m) {
        var esAsesor = m.remitente === 'asesor';
        var fecha = m.fecha ? new Date(m.fecha).toLocaleString('es-PE', {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'}) : '';
        var nombre = esAsesor ? (m.nombre_asesor || 'Tu asesor') : '<?= addslashes($cliente_nombre) ?>';
        var bg     = esAsesor ? '#e8f5ee' : '#e8f0fe';
        var color  = esAsesor ? '#1a7a4a' : '#2980b9';
        var align  = esAsesor ? 'flex-start' : 'flex-end';

        return '<div style="display:flex;justify-content:' + align + ';">' +
          '<div style="max-width:80%;background:' + bg + ';border-radius:12px;padding:12px 16px;border-left:3px solid ' + color + ';">' +
            '<div style="font-size:11px;font-weight:700;color:' + color + ';margin-bottom:4px;">' +
              '<i class="fa-solid ' + (esAsesor ? 'fa-user-tie' : 'fa-user') + '" style="margin-right:4px;"></i>' + escHtml(nombre) +
            '</div>' +
            (m.asunto ? '<div style="font-size:12px;font-weight:700;color:#1c1c1e;margin-bottom:4px;">' + escHtml(m.asunto) + '</div>' : '') +
            (m.cuerpo ? '<div style="font-size:14px;color:#1c1c1e;line-height:1.6;white-space:pre-wrap;">' + escHtml(m.cuerpo) + '</div>' : '') +
            (m.archivo_ruta ? renderAdjunto(m) : '') +
            '<div style="font-size:11px;color:#aaa;margin-top:6px;text-align:right;">' + fecha + '</div>' +
          '</div>' +
        '</div>';
      }).join('');

      // Scroll al final
      hilo.scrollTop = hilo.scrollHeight;
    })
    .catch(function() {});
}

var portalFiles = [];

function agregarArchivosPortal() {
  var input = document.getElementById('msgArchivo');
  for (var i = 0; i < input.files.length; i++) portalFiles.push(input.files[i]);
  input.value = '';
  renderPreviewPortal();
}

function renderPreviewPortal() {
  var preview = document.getElementById('previewArchivos');
  preview.innerHTML = '';
  portalFiles.forEach(function(file, idx) {
    var div = document.createElement('div');
    div.style.cssText = 'display:inline-flex;align-items:center;gap:6px;padding:5px 10px;background:#e8f5ee;border-radius:20px;font-size:12px;font-weight:600;color:#1a7a4a;border:1px solid #b8e0c8;';
    var tipo  = file.type.toLowerCase();
    var icono = tipo.indexOf('image')===0?'fa-image':(tipo.indexOf('pdf')>=0?'fa-file-pdf':(tipo.indexOf('word')>=0||tipo.indexOf('doc')>=0?'fa-file-word':(tipo.indexOf('excel')>=0||tipo.indexOf('sheet')>=0?'fa-file-excel':'fa-file')));
    var size  = file.size>1048576?(file.size/1048576).toFixed(1)+'MB':Math.round(file.size/1024)+'KB';
    div.innerHTML = '<i class="fa-solid '+icono+'"></i>'+escHtml(file.name.length>22?file.name.substring(0,20)+'...':file.name)+' <span style="color:#aaa;font-weight:400;">('+size+')</span><button onclick="quitarPortalIdx('+idx+')" style="background:none;border:none;color:#e74c3c;cursor:pointer;font-size:11px;padding:0 2px;margin-left:2px;">✕</button>';
    if (tipo.indexOf('image')===0) {
      var reader = new FileReader();
      reader.onload = (function(d){ return function(e){ var img=document.createElement('img'); img.src=e.target.result; img.style.cssText='width:28px;height:28px;object-fit:cover;border-radius:4px;'; d.insertBefore(img,d.firstChild); }; })(div);
      reader.readAsDataURL(file);
    }
    preview.appendChild(div);
  });
}

function quitarPortalIdx(idx) { portalFiles.splice(idx,1); renderPreviewPortal(); }
function quitarArchivo() { portalFiles=[]; document.getElementById('previewArchivos').innerHTML=''; }

function enviarMensajePortal() {
  var cuerpo  = document.getElementById('msgCuerpo').value.trim();
  var archivos = portalFiles;
  var btn     = document.getElementById('btnEnviarMsg');

  if (!cuerpo && archivos.length === 0) {
    mostrarAlertaMsg('Escribe un mensaje o adjunta un archivo.', 'error');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.4);border-top-color:white;border-radius:50%;animation:spin .7s linear infinite;"></span> Enviando...';

  var fd = new FormData();
  fd.append('portal', '1');
  fd.append('cuerpo', cuerpo);
  for (var i = 0; i < archivos.length; i++) fd.append('archivos[]', archivos[i]);

  fetch(BASE_URL + '/api/mensajes.php', {
    method: 'POST',
    credentials: 'same-origin',
    body: fd
  })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    if (d.success) {
      document.getElementById('msgCuerpo').value = '';
      quitarArchivo();
      mostrarAlertaMsg('Mensaje enviado correctamente.', 'success');
      cargarMensajes();
    } else {
      mostrarAlertaMsg(d.error || 'Error al enviar.', 'error');
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar mensaje';
  })
  .catch(function() {
    mostrarAlertaMsg('Error de conexión.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar mensaje';
  });
}

function mostrarAlertaMsg(msg, tipo) {
  var el = document.getElementById('msgAlert');
  var estilos = {
    success: 'background:#e8f5ee;color:#1a7a4a;border:1px solid #b8e0c8;',
    error:   'background:#fef0f0;color:#c0392b;border:1px solid #fcd;'
  };
  el.style.cssText = 'display:block;padding:10px 14px;border-radius:8px;font-size:13px;margin-top:8px;' + (estilos[tipo] || estilos.error);
  el.innerHTML = (tipo === 'success' ? '<i class="fa-solid fa-circle-check"></i> ' : '<i class="fa-solid fa-circle-exclamation"></i> ') + msg;
  setTimeout(function() { el.style.display = 'none'; }, 4000);
}

function renderAdjunto(m) {
  var rutas   = tryParseJSON(m.archivo_ruta);
  var nombres = tryParseJSON(m.archivo_nombre);
  var tipos   = tryParseJSON(m.archivo_tipo);
  if (!Array.isArray(rutas)) { rutas=[rutas]; nombres=[nombres]; tipos=[tipos]; }
  return rutas.map(function(ruta, i) {
    var url    = BASE_URL + '/' + ruta;
    var nombre = escHtml(nombres[i] || 'Archivo');
    var tipo   = (tipos[i] || '').toLowerCase();
    if (tipo.indexOf('image') === 0) {
      return '<div style="margin-top:6px;"><img src="' + url + '" alt="' + nombre + '" style="max-width:220px;max-height:180px;border-radius:8px;cursor:pointer;" onclick="window.open(this.src)"></div>';
    }
    var icono = tipo.indexOf('pdf')>=0?'fa-file-pdf':(tipo.indexOf('word')>=0||tipo.indexOf('doc')>=0?'fa-file-word':(tipo.indexOf('excel')>=0||tipo.indexOf('sheet')>=0?'fa-file-excel':'fa-file'));
    return '<a href="' + url + '" target="_blank" style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;padding:7px 12px;background:rgba(0,0,0,0.06);border-radius:8px;font-size:12px;font-weight:600;color:#333;text-decoration:none;">' +
      '<i class="fa-solid ' + icono + '" style="color:#1a7a4a;"></i>' + nombre + ' <i class="fa-solid fa-download" style="font-size:10px;color:#aaa;"></i></a>';
  }).join('');
}

function tryParseJSON(val) {
  try { return JSON.parse(val); } catch(e) { return val; }
}

function escHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// Cargar mensajes al inicio y cada 30s
cargarMensajes();
setInterval(cargarMensajes, 30000);
</script>
<style>@keyframes spin { to { transform: rotate(360deg); } }</style>
</body>
</html>

