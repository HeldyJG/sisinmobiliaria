<?php
/**
 * includes/sidebar.php
 * Topbar + Sidebar del panel admin de T&F Asesoría y Consultoría Inmobiliaria
 * Requiere: $pdo (PDO), sesión activa con usuario_id, nombre, rol
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/brand.php';

$current_user  = get_auth_user();
$user_id       = $current_user['id']     ?? 0;
$user_name     = $current_user['nombre'] ?? 'Usuario';
$user_rol      = $current_user['rol']    ?? 'asesor';
$user_initials = strtoupper(substr($user_name, 0, 1));
$rol_label     = $user_rol === 'gerente' ? 'Gerente' : 'Asesor';

// Contar notificaciones no leídas
$unread_count = 0;
if (isset($pdo) && $user_id) {
    try {
        $unread_count = count_unread($pdo, $user_id);
    } catch (Exception $e) {
        $unread_count = 0;
    }
}

// Determinar página activa
$current_page = basename($_SERVER['PHP_SELF']);

function is_active(string $page, string $current): string {
    return $page === $current ? ' active' : '';
}

// Contar badges del sidebar (leads nuevos, citas pendientes, etc.)
$leads_nuevos   = 0;
$citas_hoy      = 0;
$tasaciones_pend = 0;

if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM leads WHERE etapa = 'Nuevo'");
        $leads_nuevos = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE fecha = CURDATE() AND estado != 'Cancelada'");
        $stmt->execute();
        $citas_hoy = (int) $stmt->fetchColumn();

        $stmt = $pdo->query("SELECT COUNT(*) FROM tasaciones WHERE estado = 'Pendiente'");
        $tasaciones_pend = (int) $stmt->fetchColumn();
    } catch (Exception $e) {
        // Silencioso — badges quedan en 0
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="http://localhost/SISINMOBILIARIA/favicon.png">
<link rel="shortcut icon" type="image/png" href="http://localhost/SISINMOBILIARIA/favicon.png">
<title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — T&F Inmobiliaria' : 'T&F Asesoría y Consultoría Inmobiliaria' ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll("link[rel*='icon']").forEach(function(e){e.parentNode.removeChild(e);});
    var l = document.createElement('link');
    l.rel = 'icon';
    l.type = 'image/svg+xml';
    l.href = 'http://localhost/SISINMOBILIARIA/public/assets/img/favicon.svg?t=' + Date.now();
    document.head.appendChild(l);
});
</script>
<link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
<style>
/* ── Admin Layout ─────────────────────────────────────────── */
.admin-wrapper {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* ── Topbar ───────────────────────────────────────────────── */
.admin-topbar {
  background: var(--blanco);
  height: 64px;
  display: flex;
  align-items: center;
  padding: 0 24px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.08);
  position: sticky;
  top: 0;
  z-index: 400;
  gap: 16px;
}

.topbar-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-serif);
  font-size: 18px;
  font-weight: 700;
  color: var(--verde-oscuro);
  min-width: 180px;
  max-width: 260px;
  text-decoration: none;
  flex-shrink: 0;
}

.topbar-logo-icon {
  width: 36px;
  height: 36px;
  background: linear-gradient(135deg, var(--verde), var(--verde-claro));
  border-radius: 9px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--blanco);
  font-size: 16px;
  flex-shrink: 0;
}

.topbar-badge {
  background: var(--verde);
  color: var(--blanco);
  font-size: 10px;
  padding: 2px 8px;
  border-radius: 20px;
  font-weight: 700;
  letter-spacing: 0.5px;
}

.topbar-hamburger {
  display: none;
  flex-direction: column;
  gap: 5px;
  cursor: pointer;
  padding: 8px;
  border: none;
  background: transparent;
  border-radius: var(--radio-sm);
  margin-right: 4px;
}

.topbar-hamburger span {
  display: block;
  width: 22px;
  height: 2px;
  background: var(--gris-oscuro);
  border-radius: 2px;
  transition: var(--trans);
}

.topbar-center {
  flex: 1;
  display: flex;
  align-items: center;
  padding: 0 16px;
}

.topbar-search {
  display: flex;
  align-items: center;
  background: var(--gris-claro);
  border-radius: 30px;
  padding: 8px 16px;
  gap: 8px;
  max-width: 360px;
  width: 100%;
}

.topbar-search input {
  background: transparent;
  border: none;
  outline: none;
  font-family: var(--font-sans);
  font-size: 14px;
  width: 100%;
  color: var(--gris-oscuro);
}

.topbar-search i { color: #999; }

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.topbar-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 9px 16px;
  border-radius: 9px;
  border: none;
  font-family: var(--font-sans);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: var(--trans);
  text-decoration: none;
  min-height: 38px;
}

.topbar-btn.ver-web {
  background: linear-gradient(135deg, var(--dorado), #e8a500);
  color: var(--blanco);
  box-shadow: 0 4px 12px rgba(201,162,39,0.35);
}

.topbar-btn.ver-web:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(201,162,39,0.5);
}

.topbar-btn.outline {
  background: transparent;
  border: 2px solid var(--gris-borde);
  color: var(--gris-medio);
}

.topbar-btn.outline:hover {
  background: var(--gris-claro);
}

.topbar-notif {
  position: relative;
}

.notif-dot {
  position: absolute;
  top: -4px;
  right: -4px;
  min-width: 18px;
  height: 18px;
  background: #e74c3c;
  border-radius: 9px;
  font-size: 10px;
  color: var(--blanco);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  border: 2px solid var(--blanco);
  padding: 0 3px;
}

.notif-dot.hidden { display: none; }

.topbar-avatar {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--verde), var(--verde-claro));
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--blanco);
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  flex-shrink: 0;
  border: none;
  position: relative;
}

/* Dropdown usuario */
.user-dropdown {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 200px;
  background: var(--blanco);
  border-radius: var(--radio-md);
  box-shadow: var(--sombra-lg);
  border: 1px solid #eee;
  z-index: 500;
  display: none;
  overflow: hidden;
}

.user-dropdown.open { display: block; animation: slideDown 0.2s ease; }

.user-dropdown-header {
  padding: 14px 16px;
  border-bottom: 1px solid #f0f0f5;
}

.user-dropdown-header strong {
  display: block;
  font-size: 14px;
  color: var(--gris-oscuro);
}

.user-dropdown-header span {
  font-size: 12px;
  color: #aaa;
  text-transform: capitalize;
}

.user-dropdown a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 16px;
  font-size: 14px;
  color: var(--gris-oscuro);
  text-decoration: none;
  transition: var(--trans);
}

.user-dropdown a:hover { background: var(--gris-claro); }
.user-dropdown a.danger { color: var(--rojo); }
.user-dropdown a.danger:hover { background: var(--rojo-suave); }

/* ── Admin body ───────────────────────────────────────────── */
.admin-body {
  display: flex;
  flex: 1;
}

/* ── Sidebar ──────────────────────────────────────────────── */
.admin-sidebar {
  width: 240px;
  min-width: 240px;
  background: #1c1c1e;
  min-height: calc(100vh - 64px);
  padding: 20px 0;
  position: sticky;
  top: 64px;
  height: calc(100vh - 64px);
  overflow-y: auto;
  transition: var(--trans);
  z-index: 300;
  scrollbar-width: thin;
  scrollbar-color: #333 transparent;
}

.sidebar-section-label {
  font-size: 10px;
  font-weight: 700;
  color: #555;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  padding: 0 20px;
  margin: 20px 0 6px;
}

.sidebar-section-label:first-child { margin-top: 0; }

.sidebar-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 11px 20px;
  color: #aaa;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: var(--trans);
  border-left: 3px solid transparent;
  text-decoration: none;
}

.sidebar-item:hover {
  background: rgba(255,255,255,0.06);
  color: var(--blanco);
}

.sidebar-item.active {
  background: rgba(46,186,114,0.15);
  color: var(--verde-claro);
  border-left-color: var(--verde-claro);
}

.sidebar-item i {
  width: 18px;
  text-align: center;
  font-size: 15px;
  flex-shrink: 0;
}

.sidebar-badge {
  margin-left: auto;
  background: var(--verde);
  color: var(--blanco);
  font-size: 10px;
  padding: 2px 7px;
  border-radius: 20px;
  font-weight: 700;
  min-width: 20px;
  text-align: center;
}

.sidebar-badge.red { background: #e74c3c; }
.sidebar-badge.orange { background: var(--naranja); }

/* ── Main content ─────────────────────────────────────────── */
.admin-main {
  flex: 1;
  padding: 28px;
  overflow-y: auto;
  background: #f0f2f5;
  min-width: 0;
}

/* ── Overlay móvil ────────────────────────────────────────── */
.sidebar-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  z-index: 299;
  backdrop-filter: blur(2px);
}

.sidebar-overlay.open { display: block; }

/* ── Notif panel ──────────────────────────────────────────── */
.notif-panel {
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  width: 340px;
  background: var(--blanco);
  border-radius: var(--radio-lg);
  box-shadow: 0 20px 60px rgba(0,0,0,0.15);
  border: 1px solid #eee;
  z-index: 500;
  display: none;
  overflow: hidden;
}

.notif-panel.open { display: block; animation: slideDown 0.2s ease; }

.notif-header {
  padding: 16px 20px;
  border-bottom: 1px solid #f0f0f5;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.notif-header h3 { font-size: 15px; font-weight: 700; }

.notif-header a {
  font-size: 12px;
  color: var(--verde);
  text-decoration: none;
}

.notif-list { max-height: 320px; overflow-y: auto; }

.notif-item {
  display: flex;
  gap: 12px;
  padding: 14px 20px;
  border-bottom: 1px solid #f5f5f8;
  align-items: flex-start;
  transition: var(--trans);
}

.notif-item:hover { background: #fafeff; }
.notif-item.unread { background: #f8fffc; }
.notif-item:last-child { border-bottom: none; }

.notif-dot2 {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--verde);
  flex-shrink: 0;
  margin-top: 5px;
}

.notif-dot2.read { background: #ddd; }

.notif-item p { font-size: 13px; color: var(--gris-oscuro); line-height: 1.5; }
.notif-item span { font-size: 12px; color: #aaa; display: block; margin-top: 3px; }

.notif-empty {
  padding: 30px 20px;
  text-align: center;
  color: #aaa;
  font-size: 14px;
}

@keyframes slideDown {
  from { opacity: 0; transform: translateY(-10px); }
  to   { opacity: 1; transform: translateY(0); }
}

@keyframes slideModal {
  from { opacity: 0; transform: translateY(20px) scale(0.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* ── Responsive sidebar ───────────────────────────────────── */
@media (max-width: 767px) {
  .topbar-hamburger { display: flex; }
  .topbar-logo { min-width: unset; }
  .topbar-center { display: none; }
  .topbar-btn.ver-web span { display: none; }

  .admin-sidebar {
    position: fixed;
    top: 64px;
    left: -260px;
    height: calc(100vh - 64px);
    z-index: 350;
    box-shadow: none;
  }

  .admin-sidebar.open {
    left: 0;
    box-shadow: 4px 0 20px rgba(0,0,0,0.3);
  }

  .admin-main {
    padding: 16px;
  }
}

@media (min-width: 768px) and (max-width: 1023px) {
  .admin-sidebar {
    width: 200px;
    min-width: 200px;
  }

  .topbar-center { display: none; }
}
</style>
</head>
<body>
<div class="admin-wrapper">

<!-- ── Overlay móvil ──────────────────────────────────────── -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- ── Topbar ─────────────────────────────────────────────── -->
<header class="admin-topbar">
  <!-- Hamburguesa (móvil) -->
  <button class="topbar-hamburger" id="hamburgerBtn" onclick="toggleSidebar()" aria-label="Menú">
    <span></span><span></span><span></span>
  </button>

  <!-- Logo -->
  <a href="<?= BASE_URL ?>/admin/index.php" class="topbar-logo" style="text-decoration:none;gap:10px;">
    <img src="<?= BRAND_LOGO_SVG ?>?v=3" alt="T&F Inmobiliaria"
         style="height:42px;width:auto;flex-shrink:0;display:block;"
         onerror="this.style.display='none';document.getElementById('logoFbAdmin').style.display='flex';">
    <div id="logoFbAdmin" style="display:none;align-items:center;gap:8px;">
      <div class="topbar-logo-icon"><i class="fa-solid fa-building"></i></div>
      <div>
        <div style="font-family:Georgia,serif;font-weight:700;font-size:15px;color:var(--verde-oscuro);">T&amp;F</div>
        <div style="font-size:9px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:0.4px;">Asesoría Inmobiliaria</div>
      </div>
    </div>
    <span class="topbar-badge" style="text-transform:capitalize;"><?= htmlspecialchars($rol_label) ?></span>
  </a>

  <!-- Búsqueda -->
  <div class="topbar-center">
    <div class="topbar-search">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="text" placeholder="Buscar propiedades, leads..." id="topbarSearch" autocomplete="off">
    </div>
  </div>

  <!-- Acciones -->
  <div class="topbar-actions">
    <a href="<?= BASE_URL ?>/public/index.php" target="_blank" class="topbar-btn ver-web">
      <i class="fa-solid fa-globe"></i>
      <span>Ver Sitio Web</span>
    </a>

    <!-- Notificaciones -->
    <div class="topbar-notif" style="position:relative;">
      <button class="topbar-btn outline" id="notifBtn" onclick="toggleNotifPanel()" aria-label="Notificaciones">
        <i class="fa-solid fa-bell"></i>
      </button>
      <span class="notif-dot<?= $unread_count === 0 ? ' hidden' : '' ?>" id="notifBadge">
        <?= $unread_count > 9 ? '9+' : $unread_count ?>
      </span>

      <!-- Panel de notificaciones -->
      <div class="notif-panel" id="notifPanel">
        <div class="notif-header">
          <h3><i class="fa-solid fa-bell" style="color:var(--verde);font-size:14px;"></i> Notificaciones</h3>
          <a href="#" onclick="markAllRead(); return false;" style="font-size:12px;color:var(--verde);text-decoration:none;">
            Marcar todas leídas
          </a>
        </div>
        <div class="notif-list" id="notifList">
          <div class="notif-empty"><i class="fa-regular fa-bell-slash"></i><br>Sin notificaciones</div>
        </div>
      </div>
    </div>

    <!-- ── Modal detalle + respuesta de notificación ──────── -->
    <div id="notifModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:2000;align-items:center;justify-content:center;padding:16px;backdrop-filter:blur(4px);">
      <div style="background:#fff;border-radius:20px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:0 40px 80px rgba(0,0,0,0.25);animation:slideModal .3s ease;">
        <!-- Header del modal -->
        <div style="padding:20px 24px;border-bottom:1px solid #f0f0f5;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:#fff;z-index:1;">
          <div style="display:flex;align-items:center;gap:10px;">
            <div id="notifModalIcon" style="width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:16px;background:#e8f5ee;color:#1a7a4a;flex-shrink:0;"></div>
            <div>
              <div id="notifModalTipo" style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:#aaa;"></div>
              <div id="notifModalFecha" style="font-size:12px;color:#aaa;"></div>
            </div>
          </div>
          <button onclick="cerrarNotifModal()" style="width:32px;height:32px;border-radius:50%;border:none;background:#f0f0f5;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:16px;color:#666;">
            <i class="fa-solid fa-xmark"></i>
          </button>
        </div>

        <!-- Cuerpo del modal -->
        <div style="padding:24px;">
          <!-- Mensaje principal -->
          <p id="notifModalMensaje" style="font-size:15px;font-weight:600;color:#1c1c1e;margin-bottom:16px;line-height:1.5;"></p>

          <!-- Detalle completo -->
          <div id="notifModalDetalle" style="display:none;background:#f8f9fb;border-radius:10px;padding:14px 16px;margin-bottom:16px;font-size:13px;color:#4a4a52;line-height:1.8;white-space:pre-line;border:1px solid #eee;"></div>

          <!-- Info del remitente -->
          <div id="notifModalRemitente" style="display:none;background:#e8f5ee;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:12px;">
            <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#1a7a4a,#2eba72);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:14px;flex-shrink:0;" id="notifModalAvatar"></div>
            <div>
              <div id="notifModalNombreRem" style="font-size:14px;font-weight:700;color:#1c1c1e;"></div>
              <div id="notifModalEmailRem" style="font-size:13px;color:#1a7a4a;"></div>
            </div>
          </div>

          <!-- Sección de respuesta -->
          <div id="notifModalRespuesta" style="display:none;border-top:1px solid #f0f0f5;padding-top:16px;margin-top:4px;">
            <p style="font-size:13px;font-weight:700;color:#1c1c1e;margin-bottom:10px;">
              <i class="fa-solid fa-reply" style="color:#1a7a4a;"></i> Responder al cliente
            </p>
            <div style="margin-bottom:10px;">
              <label style="font-size:12px;font-weight:600;color:#888;display:block;margin-bottom:5px;">Para</label>
              <input type="email" id="respPara" readonly
                     style="width:100%;padding:9px 12px;border:1px solid #e8e8ef;border-radius:8px;font-size:13px;background:#f8f9fb;color:#666;font-family:inherit;">
            </div>
            <div style="margin-bottom:10px;">
              <label style="font-size:12px;font-weight:600;color:#888;display:block;margin-bottom:5px;">Asunto</label>
              <input type="text" id="respAsunto"
                     style="width:100%;padding:9px 12px;border:2px solid #e8e8ef;border-radius:8px;font-size:13px;outline:none;font-family:inherit;transition:all .2s;"
                     onfocus="this.style.borderColor='#1a7a4a'" onblur="this.style.borderColor='#e8e8ef'">
            </div>
            <div style="margin-bottom:12px;">
              <label style="font-size:12px;font-weight:600;color:#888;display:block;margin-bottom:5px;">Mensaje *</label>
              <textarea id="respCuerpo" rows="5" placeholder="Escribe tu respuesta aquí..."
                        style="width:100%;padding:10px 12px;border:2px solid #e8e8ef;border-radius:8px;font-size:13px;outline:none;resize:vertical;font-family:inherit;transition:all .2s;min-height:100px;"
                        onfocus="this.style.borderColor='#1a7a4a'" onblur="this.style.borderColor='#e8e8ef'"></textarea>
            </div>
            <div id="respAlert" style="display:none;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:10px;"></div>
            <button onclick="enviarRespuesta()" id="btnEnviarResp"
                    style="width:100%;padding:12px;background:linear-gradient(135deg,#1a7a4a,#2eba72);color:white;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:8px;transition:all .3s;font-family:inherit;">
              <i class="fa-solid fa-paper-plane"></i> Enviar respuesta
            </button>
          </div>
        </div>

        <!-- Footer del modal -->
        <div style="padding:14px 24px;border-top:1px solid #f0f0f5;display:flex;gap:10px;justify-content:flex-end;">
          <button id="btnMarcarLeida" onclick="marcarLeidaDesdeModal()"
                  style="padding:8px 16px;background:#e8f5ee;color:#1a7a4a;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;font-family:inherit;">
            <i class="fa-solid fa-check"></i> Marcar leída
          </button>
          <button onclick="eliminarDesdeModal()"
                  style="padding:8px 16px;background:#fef0f0;color:#c0392b;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;font-family:inherit;">
            <i class="fa-solid fa-trash"></i> Eliminar
          </button>
        </div>
      </div>
    </div>

    <!-- Avatar / usuario -->
    <div style="position:relative;">
      <button class="topbar-avatar" id="avatarBtn" onclick="toggleUserDropdown()" aria-label="Perfil">
        <?= htmlspecialchars($user_initials) ?>
      </button>
      <div class="user-dropdown" id="userDropdown">
        <div class="user-dropdown-header">
          <strong><?= htmlspecialchars($user_name) ?></strong>
          <span><?= htmlspecialchars($user_rol) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/admin/perfil.php"><i class="fa-solid fa-user"></i> Mi perfil</a>
        <a href="<?= BASE_URL ?>/logout.php" class="danger"><i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión</a>
      </div>
    </div>
  </div>
</header>

<!-- ── Admin body ──────────────────────────────────────────── -->
<div class="admin-body">

<!-- ── Sidebar ────────────────────────────────────────────── -->
<nav class="admin-sidebar" id="adminSidebar" aria-label="Navegación principal">

  <!-- PRINCIPAL -->
  <div class="sidebar-section-label">Principal</div>

  <a href="<?= BASE_URL ?>/admin/index.php"
     class="sidebar-item<?= is_active('index.php', $current_page) ?>">
    <i class="fa-solid fa-gauge-high"></i>
    Dashboard
  </a>

  <a href="<?= BASE_URL ?>/admin/propiedades.php"
     class="sidebar-item<?= is_active('propiedades.php', $current_page) ?>">
    <i class="fa-solid fa-building"></i>
    Propiedades
  </a>

  <a href="<?= BASE_URL ?>/admin/leads.php"
     class="sidebar-item<?= is_active('leads.php', $current_page) ?>">
    <i class="fa-solid fa-users"></i>
    Leads / CRM
    <?php if ($leads_nuevos > 0): ?>
      <span class="sidebar-badge red"><?= $leads_nuevos ?></span>
    <?php endif; ?>
  </a>

  <!-- GESTIÓN -->
  <div class="sidebar-section-label">Gestión</div>

  <a href="<?= BASE_URL ?>/admin/citas.php"
     class="sidebar-item<?= is_active('citas.php', $current_page) ?>">
    <i class="fa-solid fa-calendar-check"></i>
    Citas
    <?php if ($citas_hoy > 0): ?>
      <span class="sidebar-badge"><?= $citas_hoy ?></span>
    <?php endif; ?>
  </a>

  <a href="<?= BASE_URL ?>/admin/tasaciones.php"
     class="sidebar-item<?= is_active('tasaciones.php', $current_page) ?>">
    <i class="fa-solid fa-scale-balanced"></i>
    Tasaciones
    <?php if ($tasaciones_pend > 0): ?>
      <span class="sidebar-badge orange"><?= $tasaciones_pend ?></span>
    <?php endif; ?>
  </a>

  <a href="<?= BASE_URL ?>/admin/clientes.php"
     class="sidebar-item<?= is_active('clientes.php', $current_page) ?>">
    <i class="fa-solid fa-id-card"></i>
    Clientes
  </a>

  <!-- ADMINISTRACIÓN (solo gerente) -->
  <?php if ($user_rol === 'gerente'): ?>
  <div class="sidebar-section-label">Administración</div>

  <a href="<?= BASE_URL ?>/admin/reportes.php"
     class="sidebar-item<?= is_active('reportes.php', $current_page) ?>">
    <i class="fa-solid fa-chart-bar"></i>
    Reportes
  </a>
  <a href="<?= BASE_URL ?>/admin/resenas.php"
     class="sidebar-item<?= is_active('resenas.php', $current_page) ?>">
    <i class="fa-solid fa-star"></i>
    Reseñas
  </a>

  <a href="<?= BASE_URL ?>/admin/usuarios.php"
     class="sidebar-item<?= is_active('usuarios.php', $current_page) ?>">
    <i class="fa-solid fa-user-gear"></i>
    Usuarios
  </a>
  <?php endif; ?>

</nav>

<!-- ── Contenido principal (se cierra en cada página) ─────── -->
<main class="admin-main">

<!-- El contenido de cada página admin va aquí -->
<!-- Cada página debe cerrar: </main></div></div> y agregar el script de admin.js -->

<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
<script src="<?= BASE_URL ?>/public/assets/js/admin.js"></script>
<script>
// ── Toggle sidebar móvil ───────────────────────────────────
function toggleSidebar() {
  const sidebar  = document.getElementById('adminSidebar');
  const overlay  = document.getElementById('sidebarOverlay');
  const hamburger = document.getElementById('hamburgerBtn');
  const isOpen   = sidebar.classList.contains('open');

  sidebar.classList.toggle('open', !isOpen);
  overlay.classList.toggle('open', !isOpen);
  hamburger.classList.toggle('open', !isOpen);
  document.body.style.overflow = isOpen ? '' : 'hidden';
}

// ── Toggle panel de notificaciones ────────────────────────
function toggleNotifPanel() {
  const panel = document.getElementById('notifPanel');
  panel.classList.toggle('open');
  // Cerrar dropdown usuario si está abierto
  document.getElementById('userDropdown').classList.remove('open');
  if (panel.classList.contains('open')) {
    loadNotifications();
  }
}

// ── Toggle dropdown usuario ────────────────────────────────
function toggleUserDropdown() {
  const dd = document.getElementById('userDropdown');
  dd.classList.toggle('open');
  document.getElementById('notifPanel').classList.remove('open');
}

// ── Cerrar paneles al hacer clic fuera ─────────────────────
document.addEventListener('click', function(e) {
  const notifBtn  = document.getElementById('notifBtn');
  const notifPanel = document.getElementById('notifPanel');
  const avatarBtn = document.getElementById('avatarBtn');
  const userDD    = document.getElementById('userDropdown');

  if (!notifBtn.contains(e.target) && !notifPanel.contains(e.target)) {
    notifPanel.classList.remove('open');
  }
  if (!avatarBtn.contains(e.target) && !userDD.contains(e.target)) {
    userDD.classList.remove('open');
  }
});

// ── Marcar todas como leídas ───────────────────────────────
function markAllRead() {
  fetch('<?= BASE_URL ?>/api/notificaciones.php', {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'mark_all_read' })
  })
  .then(r => r.json())
  .then(() => {
    document.getElementById('notifBadge').classList.add('hidden');
    document.querySelectorAll('.notif-item').forEach(el => {
      el.classList.remove('unread');
      const dot = el.querySelector('.notif-dot2');
      if (dot) dot.classList.add('read');
    });
  })
  .catch(() => {});
}

// ── Polling de notificaciones cada 30s ────────────────────
loadNotifications();
setInterval(loadNotifications, 30000);
</script>

