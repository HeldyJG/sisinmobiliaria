<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/notifications.php';
require_once 'includes/brand.php';

// Si ya hay sesión activa, redirigir según tipo
if (isset($_SESSION['usuario_id'])) {
  header('Location: admin/index.php');
  exit;
}
if (isset($_SESSION['cliente_id'])) {
  header('Location: portal/index.php');
  exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $pass = $_POST['password'] ?? '';

  if (!$email || !$pass) {
    $error = 'Completa todos los campos.';
  } else {

    // ── 1. Buscar en usuarios (gerente / asesor) ──────────
    $stmt = $pdo->prepare(
      "SELECT id, nombre, email, password, rol, activo, intentos_fallidos, bloqueado_hasta
             FROM usuarios WHERE email = ? LIMIT 1"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
      if ($user['bloqueado_hasta'] && strtotime($user['bloqueado_hasta']) > time()) {
        $min = ceil((strtotime($user['bloqueado_hasta']) - time()) / 60);
        $error = "Cuenta bloqueada. Intenta en {$min} minuto(s).";
      } elseif (!$user['activo']) {
        $error = 'Esta cuenta está desactivada. Contacta al gerente.';
      } elseif (password_verify($pass, $user['password'])) {
        $pdo->prepare("UPDATE usuarios SET intentos_fallidos=0, bloqueado_hasta=NULL WHERE id=?")
          ->execute([$user['id']]);
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['user_name'] = $user['nombre'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['rol'] = $user['rol'];
        header('Location: admin/index.php');
        exit;
      } else {
        $intentos = $user['intentos_fallidos'] + 1;
        if ($intentos >= 3) {
          $bloqueo = date('Y-m-d H:i:s', strtotime('+15 minutes'));
          $pdo->prepare("UPDATE usuarios SET intentos_fallidos=?, bloqueado_hasta=? WHERE id=?")
            ->execute([$intentos, $bloqueo, $user['id']]);
          $error = 'Demasiados intentos. Cuenta bloqueada 15 minutos.';
        } else {
          $pdo->prepare("UPDATE usuarios SET intentos_fallidos=? WHERE id=?")
            ->execute([$intentos, $user['id']]);
          $error = 'Contraseña incorrecta. Quedan ' . (3 - $intentos) . ' intento(s).';
        }
      }
    } else {
      // ── 2. Buscar en clientes_portal ──────────────────
      $stmt2 = $pdo->prepare(
        "SELECT id, nombre, email, password, activo, intentos_fallidos, bloqueado_hasta
                 FROM clientes_portal WHERE email = ? LIMIT 1"
      );
      $stmt2->execute([$email]);
      $cliente = $stmt2->fetch();

      if ($cliente) {
        if ($cliente['bloqueado_hasta'] && strtotime($cliente['bloqueado_hasta']) > time()) {
          $min = ceil((strtotime($cliente['bloqueado_hasta']) - time()) / 60);
          $error = "Cuenta bloqueada. Intenta en {$min} minuto(s).";
        } elseif (!$cliente['activo']) {
          $error = 'Tu cuenta está desactivada. Contacta a tu asesor.';
        } elseif (password_verify($pass, $cliente['password'])) {
          $pdo->prepare("UPDATE clientes_portal SET intentos_fallidos=0, bloqueado_hasta=NULL WHERE id=?")
            ->execute([$cliente['id']]);
          $_SESSION['cliente_id'] = $cliente['id'];
          $_SESSION['cliente_nombre'] = $cliente['nombre'];
          $_SESSION['cliente_email'] = $cliente['email'];
          header('Location: portal/index.php');
          exit;
        } else {
          $intentos = $cliente['intentos_fallidos'] + 1;
          if ($intentos >= 3) {
            $bloqueo = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $pdo->prepare("UPDATE clientes_portal SET intentos_fallidos=?, bloqueado_hasta=? WHERE id=?")
              ->execute([$intentos, $bloqueo, $cliente['id']]);
            // Notificar al gerente (id=1)
            create_notification($pdo, 1, "Portal bloqueado: {$cliente['nombre']} ({$cliente['email']}) tras 3 intentos fallidos.");
            $error = 'Cuenta bloqueada 15 minutos. Se notificó al equipo.';
          } else {
            $pdo->prepare("UPDATE clientes_portal SET intentos_fallidos=? WHERE id=?")
              ->execute([$intentos, $cliente['id']]);
            $error = 'Contraseña incorrecta. Quedan ' . (3 - $intentos) . ' intento(s).';
          }
        }
      } else {
        $error = 'No encontramos una cuenta con ese correo.';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ingresar — T&amp;F Asesoría y Consultoría Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/logo2.jpeg">
  <link rel="shortcut icon" href="<?= BASE_URL ?>/public/assets/img/logo2.jpeg">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600&display=swap"
    rel="stylesheet">
  <style>
    :root {
      --verde: #1a7a4a;
      --verde-oscuro: #0f5233;
      --verde-claro: #2eba72;
      --verde-suave: #e8f5ee;
      --dorado: #c9a227;
      --gris-oscuro: #1c1c1e;
      --gris-medio: #4a4a52;
      --trans: all .3s cubic-bezier(.4, 0, .2, 1);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'DM Sans', sans-serif;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #0f5233 0%, #1a7a4a 45%, #2eba72 100%);
      position: relative;
      overflow: hidden;
      padding: 20px;
    }

    .bg-shapes span {
      position: absolute;
      border-radius: 50%;
      background: rgba(255, 255, 255, .04);
      animation: float 8s ease-in-out infinite;
    }

    .bg-shapes span:nth-child(1) {
      width: 420px;
      height: 420px;
      top: -120px;
      right: -100px;
    }

    .bg-shapes span:nth-child(2) {
      width: 260px;
      height: 260px;
      bottom: -60px;
      left: -60px;
      animation-delay: 2s;
    }

    .bg-shapes span:nth-child(3) {
      width: 160px;
      height: 160px;
      top: 50%;
      left: 8%;
      animation-delay: 4s;
    }

    @keyframes float {

      0%,
      100% {
        transform: translateY(0);
      }

      50% {
        transform: translateY(-20px);
      }
    }

    .card {
      background: #fff;
      border-radius: 24px;
      padding: 48px 44px;
      width: 440px;
      max-width: 95vw;
      box-shadow: 0 40px 80px rgba(0, 0, 0, .28);
      position: relative;
      z-index: 2;
      animation: slideUp .6s ease both;
    }

    @keyframes slideUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .logo {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-bottom: 28px;
    }

    .logo-icon {
      width: 56px;
      height: 56px;
      background: linear-gradient(135deg, var(--verde), var(--verde-claro));
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      color: #fff;
      box-shadow: 0 8px 20px rgba(26, 122, 74, .4);
      flex-shrink: 0;
    }

    .logo h1 {
      font-family: 'Playfair Display', serif;
      font-size: 22px;
      color: var(--gris-oscuro);
      line-height: 1;
    }

    .logo p {
      font-size: 13px;
      color: var(--gris-medio);
      margin-top: 3px;
    }

    h2 {
      font-family: 'Playfair Display', serif;
      font-size: 26px;
      color: var(--gris-oscuro);
      margin-bottom: 6px;
    }

    .sub {
      font-size: 14px;
      color: var(--gris-medio);
      margin-bottom: 24px;
    }

    /* Selector de tipo de usuario */
    .role-tabs {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 8px;
      margin-bottom: 24px;
    }

    .role-tab {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      padding: 12px 8px;
      border-radius: 12px;
      border: 2px solid #e8e8ef;
      cursor: pointer;
      transition: var(--trans);
      background: #fafafa;
      font-size: 12px;
      font-weight: 600;
      color: var(--gris-medio);
      text-align: center;
    }

    .role-tab i {
      font-size: 20px;
    }

    .role-tab:hover {
      border-color: var(--verde-claro);
      background: var(--verde-suave);
      color: var(--verde);
    }

    .role-tab.active {
      border-color: var(--verde);
      background: var(--verde-suave);
      color: var(--verde);
    }

    .role-tab.active i {
      color: var(--verde);
    }

    .field {
      margin-bottom: 18px;
    }

    .field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: var(--gris-medio);
      margin-bottom: 7px;
    }

    .field-wrap {
      position: relative;
    }

    .field input {
      width: 100%;
      padding: 13px 44px 13px 16px;
      border: 2px solid #e8e8ef;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-size: 14px;
      outline: none;
      transition: var(--trans);
      background: #fafafa;
      min-height: 44px;
    }

    .field input:focus {
      border-color: var(--verde);
      background: #fff;
      box-shadow: 0 0 0 4px rgba(26, 122, 74, .1);
    }

    .toggle-pass {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: #aaa;
      font-size: 15px;
      padding: 4px;
    }

    .toggle-pass:hover {
      color: var(--verde);
    }

    .btn-login {
      width: 100%;
      padding: 14px;
      background: linear-gradient(135deg, var(--verde), var(--verde-claro));
      color: #fff;
      border: none;
      border-radius: 10px;
      font-family: 'DM Sans', sans-serif;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      transition: var(--trans);
      box-shadow: 0 8px 20px rgba(26, 122, 74, .4);
      min-height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }

    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 28px rgba(26, 122, 74, .5);
    }

    .error-msg {
      background: #fef0f0;
      border: 1px solid #fcd;
      border-radius: 8px;
      padding: 10px 14px;
      font-size: 13px;
      color: #c0392b;
      margin-bottom: 16px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .role-hint {
      border-radius: 10px;
      padding: 11px 14px;
      margin-bottom: 20px;
      font-size: 13px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .role-hint.gerente {
      background: #e8f5ee;
      color: #0f5233;
    }

    .role-hint.asesor {
      background: #fef5e0;
      color: #7a5c00;
    }

    .role-hint.cliente {
      background: #e8f0fe;
      color: #1a4a8a;
    }

    .pub-link {
      display: block;
      text-align: center;
      margin-top: 18px;
      font-size: 13px;
      color: var(--gris-medio);
      text-decoration: none;
    }

    .pub-link:hover {
      color: var(--verde);
    }

    @media(max-width:480px) {
      .card {
        padding: 32px 20px;
      }

      .role-tab {
        padding: 10px 4px;
        font-size: 11px;
      }
    }
  </style>
</head>

<body>
  <div class="bg-shapes"><span></span><span></span><span></span></div>

  <div class="card">
    <div class="logo">
      <img src="<?= BASE_URL ?>/public/assets/img/logo3.svg" alt="T&F Inmobiliaria" style="height:52px;width:auto;"
        onerror="this.style.display='none';document.getElementById('logoFallback').style.display='flex';">
      <div id="logoFallback" style="display:none;align-items:center;gap:10px;">
        <div class="logo-icon"><i class="fa-solid fa-building"></i></div>
        <div>
          <h1>T&amp;F Asesoría y Consultoría Inmobiliaria</h1>
          <p>Sistema de Gestión</p>
        </div>
      </div>
    </div>

    <h2>Bienvenido</h2>
    <p class="sub">Selecciona tu tipo de acceso e ingresa tus credenciales</p>

    <!-- Selector de rol -->
    <div class="role-tabs">
      <div class="role-tab active" id="tab-gerente" onclick="setRole('gerente')">
        <i class="fa-solid fa-user-tie"></i>
        Gerente
      </div>
      <div class="role-tab" id="tab-asesor" onclick="setRole('asesor')">
        <i class="fa-solid fa-user-check"></i>
        Asesor
      </div>
      <div class="role-tab" id="tab-cliente" onclick="setRole('cliente')">
        <i class="fa-solid fa-user"></i>
        Cliente
      </div>
    </div>

    <!-- Hint según rol -->
    <div class="role-hint gerente" id="hint-gerente">
      <i class="fa-solid fa-crown"></i>
      Acceso total al sistema: propiedades, leads, reportes y configuración.
    </div>
    <div class="role-hint asesor" id="hint-asesor" style="display:none;">
      <i class="fa-solid fa-briefcase"></i>
      Acceso a tus leads, citas y propiedades asignadas.
    </div>
    <div class="role-hint cliente" id="hint-cliente" style="display:none;">
      <i class="fa-solid fa-house-circle-check"></i>
      Accede a tu portal para ver el estado de tu proceso.
    </div>

    <?php if ($error): ?>
      <div class="error-msg">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <div class="field">
        <label for="email">Correo electrónico</label>
        <div class="field-wrap">
          <input type="email" id="email" name="email" placeholder="correo@ejemplo.com"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
        </div>
      </div>
      <div class="field">
        <label for="password">Contraseña</label>
        <div class="field-wrap">
          <input type="password" id="password" name="password" placeholder="••••••••" required
            autocomplete="current-password">
          <button type="button" class="toggle-pass" onclick="togglePass()" aria-label="Mostrar contraseña">
            <i class="fa-solid fa-eye" id="passIcon"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn-login" id="btnLogin">
        <i class="fa-solid fa-right-to-bracket"></i>
        <span id="btnText">Ingresar como Gerente</span>
      </button>
    </form>

    <a href="<?= BASE_URL ?>/public/index.php" class="pub-link">
      <i class="fa-solid fa-globe"></i> Ver sitio web público
    </a>
  </div>

  <script>
    const labels = {
      gerente: 'Ingresar como Gerente',
      asesor: 'Ingresar como Asesor',
      cliente: 'Ingresar al Portal Cliente',
    };

    function setRole(role) {
      ['gerente', 'asesor', 'cliente'].forEach(r => {
        document.getElementById('tab-' + r).classList.toggle('active', r === role);
        document.getElementById('hint-' + r).style.display = r === role ? 'flex' : 'none';
      });
      document.getElementById('btnText').textContent = labels[role];
      document.getElementById('email').focus();
    }

    function togglePass() {
      const input = document.getElementById('password');
      const icon = document.getElementById('passIcon');
      if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-solid fa-eye-slash';
      } else {
        input.type = 'password';
        icon.className = 'fa-solid fa-eye';
      }
    }
  </script>
</body>

</html>