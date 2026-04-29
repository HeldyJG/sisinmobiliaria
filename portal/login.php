<?php
require_once '../includes/config.php';
require_once '../includes/notifications.php';
require_once '../includes/brand.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si ya está autenticado como cliente, redirigir al portal
if (!empty($_SESSION['cliente_id'])) {
    header('Location: ' . BASE_URL . '/portal/index.php');
    exit;
}

$error   = '';
$success = '';

// Pre-llenar email si viene de registro exitoso
$email_prefill = htmlspecialchars($_GET['email'] ?? '');
if (isset($_GET['registered'])) {
    $success = '¡Cuenta creada exitosamente! Ingresa con tus credenciales.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Por favor completa todos los campos.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM clientes_portal WHERE email = ? AND activo = 1");
            $stmt->execute([$email]);
            $cliente = $stmt->fetch();

            if (!$cliente) {
                $error = 'Credenciales incorrectas.';
            } else {
                // Verificar bloqueo
                if (!empty($cliente['bloqueado_hasta']) && strtotime($cliente['bloqueado_hasta']) > time()) {
                    $minutos = ceil((strtotime($cliente['bloqueado_hasta']) - time()) / 60);
                    $error = "Cuenta bloqueada. Intenta nuevamente en {$minutos} minuto(s).";
                } elseif (!password_verify($password, $cliente['password'])) {
                    // Incrementar intentos fallidos
                    $intentos = (int)$cliente['intentos_fallidos'] + 1;

                    if ($intentos >= 3) {
                        // Bloquear por 15 minutos
                        $bloqueado_hasta = date('Y-m-d H:i:s', time() + 15 * 60);
                        $pdo->prepare("UPDATE clientes_portal SET intentos_fallidos = ?, bloqueado_hasta = ? WHERE id = ?")
                            ->execute([$intentos, $bloqueado_hasta, $cliente['id']]);

                        // Notificar al admin (usuario_id = 1)
                        create_notification(
                            $pdo,
                            1,
                            "Cuenta de portal bloqueada: {$cliente['nombre']} ({$cliente['email']}) tras 3 intentos fallidos."
                        );

                        $error = 'Cuenta bloqueada por 15 minutos tras 3 intentos fallidos. Se ha notificado al administrador.';
                    } else {
                        $pdo->prepare("UPDATE clientes_portal SET intentos_fallidos = ? WHERE id = ?")
                            ->execute([$intentos, $cliente['id']]);
                        $restantes = 3 - $intentos;
                        $error = "Credenciales incorrectas. Te quedan {$restantes} intento(s) antes del bloqueo.";
                    }
                } else {
                    // Login exitoso — resetear intentos
                    $pdo->prepare("UPDATE clientes_portal SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?")
                        ->execute([$cliente['id']]);

                    $_SESSION['cliente_id']     = $cliente['id'];
                    $_SESSION['cliente_nombre'] = $cliente['nombre'];
                    $_SESSION['cliente_email']  = $cliente['email'];

                    header('Location: ' . BASE_URL . '/portal/index.php');
                    exit;
                }
            }
        } catch (Exception $e) {
            $error = 'Error del sistema. Intenta nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Cliente — T&amp;F Asesoría y Consultoría Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <style>
    body { background: linear-gradient(135deg, var(--verde-oscuro) 0%, #1a7a4a 50%, #2d9e62 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .login-card { background: var(--blanco); border-radius: var(--radio-xl); box-shadow: var(--sombra-xl); width: 100%; max-width: 420px; overflow: hidden; }
    .login-header { background: linear-gradient(135deg, var(--verde-oscuro), var(--verde)); padding: 32px; text-align: center; }
    .login-logo { display: flex; align-items: center; justify-content: center; gap: 12px; margin-bottom: 16px; }
    .login-logo-icon { width: 48px; height: 48px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 22px; }
    .login-logo span { font-family: var(--font-serif); font-size: 22px; font-weight: 700; color: white; }
    .login-header h2 { font-family: var(--font-serif); font-size: 20px; color: white; margin-bottom: 6px; }
    .login-header p { font-size: 13px; color: rgba(255,255,255,0.8); }
    .login-body { padding: 32px; }
    .login-alert { padding: 12px 16px; border-radius: var(--radio); font-size: 13px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .login-alert.error { background: var(--rojo-suave); color: var(--rojo); border: 1px solid #fcd; }
    .login-alert.success { background: var(--verde-suave); color: var(--verde); border: 1px solid #b8e0c8; }
    .login-submit { width: 100%; padding: 14px; background: linear-gradient(135deg, var(--verde), var(--verde-claro)); color: white; border: none; border-radius: var(--radio); font-size: 15px; font-weight: 700; cursor: pointer; transition: var(--trans); display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 8px; }
    .login-submit:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(26,122,74,0.4); }
    .login-footer { padding: 16px 32px 24px; text-align: center; border-top: 1px solid #f0f0f5; }
    .login-footer a { color: var(--verde); font-size: 13px; text-decoration: none; font-weight: 500; }
    .login-footer a:hover { text-decoration: underline; }
    .show-pass-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #aaa; font-size: 15px; padding: 4px; }
    .pass-wrapper { position: relative; }
    .pass-wrapper input { padding-right: 40px; }
  </style>
</head>
<body>
  <div class="login-card">
    <div class="login-header">
      <div class="login-logo">
        <img src="<?= BASE_URL ?>/public/assets/img/logo.svg" alt="T&F Inmobiliaria"
             style="height:44px;width:auto;filter:brightness(0) invert(1);"
             onerror="this.style.display='none';document.getElementById('portalLogoFb').style.display='flex';">
        <div id="portalLogoFb" style="display:none;align-items:center;gap:10px;">
          <div class="login-logo-icon"><i class="fa-solid fa-building"></i></div>
          <span>T&amp;F Inmobiliaria</span>
        </div>
      </div>
      <h2>Portal del Cliente</h2>
      <p>Accede para ver el estado de tu proceso</p>
    </div>
    <div class="login-body">
      <?php if ($error): ?>
      <div class="login-alert error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <?= htmlspecialchars($error) ?>
      </div>
      <?php endif; ?>
      <?php if ($success): ?>
      <div class="login-alert success">
        <i class="fa-solid fa-circle-check"></i>
        <?= htmlspecialchars($success) ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="" novalidate>
        <div class="form-field">
          <label for="email">Correo electrónico</label>
          <input type="email" id="email" name="email" placeholder="tu@email.com"
                 value="<?= $email_prefill ?: htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-field">
          <label for="password">Contraseña</label>
          <div class="pass-wrapper">
            <input type="password" id="password" name="password" placeholder="Tu contraseña" required>
            <button type="button" class="show-pass-btn" onclick="togglePass()" aria-label="Mostrar contraseña">
              <i class="fa-solid fa-eye" id="passIcon"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="login-submit">
          <i class="fa-solid fa-right-to-bracket"></i> Ingresar al Portal
        </button>
        <div style="text-align:right;margin-top:10px;">
          <a href="<?= BASE_URL ?>/portal/recuperar.php" style="font-size:13px;color:var(--verde);text-decoration:none;">
            <i class="fa-solid fa-lock"></i> ¿Olvidaste tu contraseña?
          </a>
        </div>
      </form>
    </div>
    <div class="login-footer">
      <a href="<?= BASE_URL ?>/portal/registro.php" style="display:block;margin-bottom:10px;color:#1a7a4a;font-size:13px;font-weight:600;text-decoration:none;">
        <i class="fa-solid fa-user-plus"></i> ¿No tienes cuenta? Regístrate gratis
      </a>
      <a href="<?= BASE_URL ?>/public/index.php">
        <i class="fa-solid fa-arrow-left"></i> Volver al sitio web
      </a>
    </div>
  </div>

  <script>
  function togglePass() {
    var input = document.getElementById('password');
    var icon  = document.getElementById('passIcon');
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

