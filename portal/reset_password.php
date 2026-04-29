<?php
require_once '../includes/config.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['cliente_id'])) {
    header('Location: ' . BASE_URL . '/portal/index.php'); exit;
}

$token = trim($_GET['token'] ?? '');
$error = '';
$success = '';
$cliente = null;

if (!$token) {
    header('Location: ' . BASE_URL . '/portal/login.php'); exit;
}

// Verificar token válido y no expirado
$stmt = $pdo->prepare("SELECT * FROM clientes_portal WHERE reset_token = ? AND reset_token_expira > NOW() AND activo = 1");
$stmt->execute([$token]);
$cliente = $stmt->fetch();

if (!$cliente) {
    $error = 'El enlace es inválido o ha expirado. Solicita uno nuevo.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cliente) {
    $pass1 = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if (strlen($pass1) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($pass1 !== $pass2) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE clientes_portal SET password = ?, reset_token = NULL, reset_token_expira = NULL, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?")
            ->execute([$hash, $cliente['id']]);
        $success = '¡Contraseña actualizada! Ya puedes ingresar con tu nueva contraseña.';
        $cliente = null;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Nueva contraseña — T&F Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <style>
    body { background: linear-gradient(135deg, var(--verde-oscuro) 0%, #1a7a4a 50%, #2d9e62 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .card { background: white; border-radius: var(--radio-xl); box-shadow: var(--sombra-xl); width: 100%; max-width: 420px; overflow: hidden; }
    .card-header { background: linear-gradient(135deg, var(--verde-oscuro), var(--verde)); padding: 28px 32px; text-align: center; }
    .card-header h2 { font-family: var(--font-serif); font-size: 20px; color: white; margin: 0 0 6px; }
    .card-header p { font-size: 13px; color: rgba(255,255,255,0.8); margin: 0; }
    .card-body { padding: 32px; }
    .alert { padding: 12px 16px; border-radius: var(--radio); font-size: 13px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
    .alert.error { background: #fef0f0; color: #c0392b; border: 1px solid #fcd; }
    .alert.success { background: var(--verde-suave); color: var(--verde); border: 1px solid #b8e0c8; }
    .btn { width: 100%; padding: 14px; background: linear-gradient(135deg, var(--verde), var(--verde-claro)); color: white; border: none; border-radius: var(--radio); font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 8px; }
    .pass-wrapper { position: relative; }
    .pass-wrapper input { padding-right: 40px; }
    .show-pass-btn { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #aaa; font-size: 15px; }
    .back-link { display: block; text-align: center; margin-top: 20px; font-size: 13px; color: var(--verde); text-decoration: none; }
  </style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <h2><i class="fa-solid fa-key" style="margin-right:8px;"></i>Nueva contraseña</h2>
    <p>Elige una contraseña segura</p>
  </div>
  <div class="card-body">
    <?php if ($error): ?>
    <div class="alert error"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert success"><i class="fa-solid fa-circle-check"></i><?= htmlspecialchars($success) ?></div>
    <a href="<?= BASE_URL ?>/portal/login.php" class="btn" style="display:block;text-align:center;text-decoration:none;margin-top:16px;">
      <i class="fa-solid fa-right-to-bracket"></i> Ir al login
    </a>
    <?php elseif ($cliente): ?>
    <form method="POST">
      <div class="form-field">
        <label>Nueva contraseña</label>
        <div class="pass-wrapper">
          <input type="password" name="password" id="pass1" placeholder="Mínimo 6 caracteres" required>
          <button type="button" class="show-pass-btn" onclick="toggle('pass1','icon1')"><i id="icon1" class="fa-solid fa-eye"></i></button>
        </div>
      </div>
      <div class="form-field">
        <label>Confirmar contraseña</label>
        <div class="pass-wrapper">
          <input type="password" name="password2" id="pass2" placeholder="Repite la contraseña" required>
          <button type="button" class="show-pass-btn" onclick="toggle('pass2','icon2')"><i id="icon2" class="fa-solid fa-eye"></i></button>
        </div>
      </div>
      <button type="submit" class="btn"><i class="fa-solid fa-floppy-disk"></i> Guardar contraseña</button>
    </form>
    <?php endif; ?>
    <?php if (!$success): ?>
    <a href="<?= BASE_URL ?>/portal/recuperar.php" class="back-link">
      <i class="fa-solid fa-arrow-left"></i> Solicitar nuevo enlace
    </a>
    <?php endif; ?>
  </div>
</div>
<script>
function toggle(inputId, iconId) {
  var i = document.getElementById(inputId);
  var ic = document.getElementById(iconId);
  i.type = i.type === 'password' ? 'text' : 'password';
  ic.className = i.type === 'password' ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
}
</script>
</body>
</html>
