<?php
require_once '../includes/config.php';
require_once '../includes/brand.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar sesión de cliente
if (empty($_SESSION['cliente_id'])) {
    header('Location: ' . BASE_URL . '/portal/login.php');
    exit;
}

$cliente_id     = (int)$_SESSION['cliente_id'];
$cliente_nombre = $_SESSION['cliente_nombre'] ?? '';
$cliente_email  = $_SESSION['cliente_email']  ?? '';

// Cargar datos actuales
$stmt = $pdo->prepare("SELECT id, nombre, email, etapa_proceso, fecha_registro FROM clientes_portal WHERE id = ?");
$stmt->execute([$cliente_id]);
$cliente = $stmt->fetch();

if (!$cliente) {
    session_destroy();
    header('Location: ' . BASE_URL . '/portal/login.php');
    exit;
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // ── Actualizar nombre ────────────────────────────────────
    if ($accion === 'datos') {
        $nombre = trim($_POST['nombre'] ?? '');
        if (!$nombre) {
            $error = 'El nombre no puede estar vacío.';
        } else {
            $pdo->prepare("UPDATE clientes_portal SET nombre = ? WHERE id = ?")
                ->execute([$nombre, $cliente_id]);
            $_SESSION['cliente_nombre'] = $nombre;
            $cliente['nombre']          = $nombre;
            $cliente_nombre             = $nombre;
            $success = 'Nombre actualizado correctamente.';
        }

    // ── Cambiar contraseña ───────────────────────────────────
    } elseif ($accion === 'password') {
        $pass_actual = $_POST['password_actual'] ?? '';
        $pass_nueva  = $_POST['password_nueva']  ?? '';
        $pass_conf   = $_POST['password_conf']   ?? '';

        if (!$pass_actual || !$pass_nueva) {
            $error = 'Completa todos los campos de contraseña.';
        } elseif (strlen($pass_nueva) < 6) {
            $error = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($pass_nueva !== $pass_conf) {
            $error = 'Las contraseñas nuevas no coinciden.';
        } else {
            $stmtP = $pdo->prepare("SELECT password FROM clientes_portal WHERE id = ?");
            $stmtP->execute([$cliente_id]);
            $row = $stmtP->fetch();
            if (!$row || !password_verify($pass_actual, $row['password'])) {
                $error = 'La contraseña actual es incorrecta.';
            } else {
                $hash = password_hash($pass_nueva, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE clientes_portal SET password = ? WHERE id = ?")
                    ->execute([$hash, $cliente_id]);
                $success = 'Contraseña actualizada correctamente.';
            }
        }
    }
}

$iniciales = strtoupper(substr($cliente['nombre'], 0, 2));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Perfil — <?= BRAND_SHORT ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <style>
    body { background: #f0f2f5; font-family: 'DM Sans', sans-serif; }

    /* Topbar */
    .portal-topbar {
      background: white; height: 64px; display: flex; align-items: center;
      justify-content: space-between; padding: 0 5%;
      box-shadow: 0 2px 10px rgba(0,0,0,0.06); position: sticky; top: 0; z-index: 200;
    }
    .portal-logo {
      display: flex; align-items: center; gap: 10px;
      font-family: Georgia, serif; font-size: 18px; font-weight: 700;
      color: #0f5233; text-decoration: none;
    }
    .portal-logo img { height: 36px; width: auto; }
    .portal-user { display: flex; align-items: center; gap: 12px; }
    .portal-avatar {
      width: 38px; height: 38px; border-radius: 50%;
      background: linear-gradient(135deg, #1a7a4a, #2eba72);
      display: flex; align-items: center; justify-content: center;
      color: white; font-weight: 700; font-size: 14px; flex-shrink: 0;
    }
    .portal-logout {
      display: flex; align-items: center; gap: 6px; padding: 8px 14px;
      background: #fef0f0; color: #c0392b; border: none; border-radius: 8px;
      font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none;
      transition: all .3s;
    }
    .portal-logout:hover { background: #c0392b; color: white; }

    /* Contenido */
    .perfil-content { max-width: 860px; margin: 0 auto; padding: 32px 5%; }

    .back-link {
      display: inline-flex; align-items: center; gap: 7px;
      color: #1a7a4a; font-size: 14px; font-weight: 600;
      text-decoration: none; margin-bottom: 20px;
    }
    .back-link:hover { text-decoration: underline; }

    .perfil-layout {
      display: grid; grid-template-columns: 260px 1fr; gap: 24px;
    }
    @media (max-width: 768px) { .perfil-layout { grid-template-columns: 1fr; } }

    /* Card lateral */
    .side-card {
      background: white; border-radius: 18px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.08); overflow: hidden;
    }
    .avatar-section {
      padding: 32px 20px; text-align: center;
      background: linear-gradient(135deg, #0f5233, #1a7a4a);
    }
    .avatar-circle {
      width: 80px; height: 80px; border-radius: 50%;
      background: rgba(255,255,255,0.2); border: 3px solid rgba(255,255,255,0.4);
      display: flex; align-items: center; justify-content: center;
      font-size: 28px; font-weight: 800; color: white;
      margin: 0 auto 14px;
    }
    .avatar-name {
      font-family: Georgia, serif; font-size: 17px;
      font-weight: 700; color: white; margin-bottom: 6px;
    }
    .avatar-badge {
      display: inline-block; padding: 4px 14px; border-radius: 20px;
      font-size: 11px; font-weight: 700; background: rgba(255,255,255,0.2);
      color: white; letter-spacing: 0.5px; text-transform: uppercase;
    }
    .side-info { padding: 20px; }
    .info-row {
      display: flex; justify-content: space-between; align-items: center;
      padding: 10px 0; border-bottom: 1px solid #f0f0f5; font-size: 13px;
    }
    .info-row:last-child { border-bottom: none; }
    .info-row span:first-child { color: #aaa; font-weight: 600; }
    .info-row span:last-child { color: #1c1c1e; font-weight: 600; text-align: right; max-width: 160px; word-break: break-all; }

    /* Cards formulario */
    .form-card {
      background: white; border-radius: 18px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.08); overflow: hidden; margin-bottom: 20px;
    }
    .form-card:last-child { margin-bottom: 0; }
    .form-card-header {
      padding: 18px 24px; border-bottom: 1px solid #f0f0f5;
      display: flex; align-items: center; gap: 10px;
    }
    .form-card-header h2 {
      font-size: 15px; font-weight: 700; color: #1c1c1e; margin: 0;
    }
    .form-card-body { padding: 24px; }

    .field { margin-bottom: 16px; }
    .field label {
      display: block; font-size: 13px; font-weight: 600;
      color: #4a4a52; margin-bottom: 6px;
    }
    .field input {
      width: 100%; padding: 11px 14px; border: 2px solid #e8e8ef;
      border-radius: 10px; font-size: 14px; font-family: inherit;
      outline: none; transition: all .3s; background: #fafafa; min-height: 44px;
    }
    .field input:focus {
      border-color: #1a7a4a; background: white;
      box-shadow: 0 0 0 4px rgba(26,122,74,0.1);
    }
    .field input[readonly] { background: #f5f5f8; color: #aaa; cursor: not-allowed; }
    .pass-wrap { position: relative; }
    .pass-wrap input { padding-right: 44px; }
    .toggle-pass {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; color: #aaa; font-size: 15px;
    }
    .toggle-pass:hover { color: #1a7a4a; }

    .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    @media (max-width: 600px) { .form-grid-2 { grid-template-columns: 1fr; } }

    .btn-save {
      padding: 11px 24px; background: linear-gradient(135deg, #1a7a4a, #2eba72);
      color: white; border: none; border-radius: 10px; font-size: 14px;
      font-weight: 700; cursor: pointer; transition: all .3s;
      display: inline-flex; align-items: center; gap: 8px; font-family: inherit;
    }
    .btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,122,74,0.4); }
    .btn-save.dorado {
      background: linear-gradient(135deg, #c9a227, #e8a500);
      box-shadow: 0 4px 12px rgba(201,162,39,0.3);
    }
    .btn-save.dorado:hover { box-shadow: 0 6px 16px rgba(201,162,39,0.5); }

    .alert {
      padding: 12px 16px; border-radius: 10px; font-size: 13px;
      font-weight: 500; margin-bottom: 20px;
      display: flex; align-items: center; gap: 10px;
    }
    .alert.success { background: #e8f5ee; color: #1a7a4a; border: 1px solid #b8e0c8; }
    .alert.error   { background: #fef0f0; color: #c0392b; border: 1px solid #fcd; }

    .pass-strength { height: 4px; border-radius: 2px; background: #eee; margin-top: 6px; overflow: hidden; }
    .pass-strength-bar { height: 100%; border-radius: 2px; transition: all .3s; width: 0; }
    .pass-hint { font-size: 11px; color: #aaa; margin-top: 4px; }
  </style>
</head>
<body>

<!-- Topbar -->
<header class="portal-topbar">
  <a href="<?= BASE_URL ?>/portal/index.php" class="portal-logo">
    <img src="<?= BASE_URL ?>/public/assets/img/logo.svg" alt="<?= BRAND_SHORT ?>"
         onerror="this.style.display='none';">
  </a>
  <div class="portal-user">
    <div class="portal-avatar"><?= $iniciales ?></div>
    <span style="font-size:14px;font-weight:600;color:#1c1c1e;"><?= htmlspecialchars($cliente_nombre) ?></span>
    <a href="<?= BASE_URL ?>/portal/logout.php" class="portal-logout">
      <i class="fa-solid fa-right-from-bracket"></i> Salir
    </a>
  </div>
</header>

<div class="perfil-content">

  <a href="<?= BASE_URL ?>/portal/index.php" class="back-link">
    <i class="fa-solid fa-arrow-left"></i> Volver a mi portal
  </a>

  <h1 style="font-family:Georgia,serif;font-size:26px;color:#1c1c1e;margin:0 0 4px;">Mi Perfil</h1>
  <p style="color:#888;font-size:14px;margin-bottom:24px;">Gestiona tu información y contraseña de acceso.</p>

  <?php if ($success): ?>
  <div class="alert success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="alert error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="perfil-layout">

    <!-- Columna izquierda -->
    <div>
      <div class="side-card">
        <div class="avatar-section">
          <div class="avatar-circle"><?= $iniciales ?></div>
          <div class="avatar-name"><?= htmlspecialchars($cliente['nombre']) ?></div>
          <span class="avatar-badge">Portal Cliente</span>
        </div>
        <div class="side-info">
          <div class="info-row">
            <span>Email</span>
            <span><?= htmlspecialchars($cliente['email']) ?></span>
          </div>
          <div class="info-row">
            <span>Etapa</span>
            <span style="color:#1a7a4a;"><?= htmlspecialchars($cliente['etapa_proceso']) ?></span>
          </div>
          <div class="info-row">
            <span>Miembro desde</span>
            <span><?= date('d/m/Y', strtotime($cliente['fecha_registro'])) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- Columna derecha -->
    <div>

      <!-- Datos personales -->
      <div class="form-card">
        <div class="form-card-header">
          <i class="fa-solid fa-user" style="color:#1a7a4a;"></i>
          <h2>Datos Personales</h2>
        </div>
        <div class="form-card-body">
          <form method="POST">
            <input type="hidden" name="accion" value="datos">
            <div class="field">
              <label for="nombre">Nombre completo *</label>
              <input type="text" id="nombre" name="nombre"
                     value="<?= htmlspecialchars($cliente['nombre']) ?>" required>
            </div>
            <div class="field">
              <label>Correo electrónico</label>
              <input type="email" value="<?= htmlspecialchars($cliente['email']) ?>" readonly>
              <p style="font-size:11px;color:#aaa;margin-top:4px;">
                <i class="fa-solid fa-lock" style="font-size:10px;"></i>
                El email no se puede cambiar. Contacta a tu asesor si necesitas actualizarlo.
              </p>
            </div>
            <button type="submit" class="btn-save">
              <i class="fa-solid fa-floppy-disk"></i> Guardar cambios
            </button>
          </form>
        </div>
      </div>

      <!-- Cambiar contraseña -->
      <div class="form-card">
        <div class="form-card-header">
          <i class="fa-solid fa-lock" style="color:#c9a227;"></i>
          <h2>Cambiar Contraseña</h2>
        </div>
        <div class="form-card-body">
          <form method="POST">
            <input type="hidden" name="accion" value="password">
            <div class="field">
              <label for="password_actual">Contraseña actual *</label>
              <div class="pass-wrap">
                <input type="password" id="password_actual" name="password_actual"
                       placeholder="Tu contraseña actual" required autocomplete="current-password">
                <button type="button" class="toggle-pass" onclick="togglePass('password_actual','icon1')">
                  <i class="fa-solid fa-eye" id="icon1"></i>
                </button>
              </div>
            </div>
            <div class="form-grid-2">
              <div class="field">
                <label for="password_nueva">Nueva contraseña *</label>
                <div class="pass-wrap">
                  <input type="password" id="password_nueva" name="password_nueva"
                         placeholder="Mínimo 6 caracteres" required autocomplete="new-password"
                         oninput="checkStrength(this.value)">
                  <button type="button" class="toggle-pass" onclick="togglePass('password_nueva','icon2')">
                    <i class="fa-solid fa-eye" id="icon2"></i>
                  </button>
                </div>
                <div class="pass-strength"><div class="pass-strength-bar" id="strengthBar"></div></div>
                <div class="pass-hint" id="strengthHint">Ingresa una contraseña</div>
              </div>
              <div class="field">
                <label for="password_conf">Confirmar contraseña *</label>
                <div class="pass-wrap">
                  <input type="password" id="password_conf" name="password_conf"
                         placeholder="Repite la contraseña" required autocomplete="new-password">
                  <button type="button" class="toggle-pass" onclick="togglePass('password_conf','icon3')">
                    <i class="fa-solid fa-eye" id="icon3"></i>
                  </button>
                </div>
              </div>
            </div>
            <button type="submit" class="btn-save dorado">
              <i class="fa-solid fa-key"></i> Actualizar contraseña
            </button>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
function togglePass(inputId, iconId) {
  var input = document.getElementById(inputId);
  var icon  = document.getElementById(iconId);
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fa-solid fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fa-solid fa-eye';
  }
}

function checkStrength(val) {
  var bar  = document.getElementById('strengthBar');
  var hint = document.getElementById('strengthHint');
  if (!val) { bar.style.width='0'; hint.textContent='Ingresa una contraseña'; hint.style.color='#aaa'; return; }
  var score = 0;
  if (val.length >= 6)  score++;
  if (val.length >= 10) score++;
  if (/[A-Z]/.test(val)) score++;
  if (/[0-9]/.test(val)) score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;
  var levels = [
    {w:'20%',c:'#e74c3c',t:'Muy débil'},
    {w:'40%',c:'#e67e22',t:'Débil'},
    {w:'60%',c:'#f1c40f',t:'Regular'},
    {w:'80%',c:'#2ecc71',t:'Buena'},
    {w:'100%',c:'#1a7a4a',t:'Excelente'},
  ];
  var lvl = levels[Math.min(score-1, 4)] || levels[0];
  bar.style.width = lvl.w; bar.style.background = lvl.c;
  hint.textContent = lvl.t; hint.style.color = lvl.c;
}
</script>
</body>
</html>

