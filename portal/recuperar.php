<?php
require_once '../includes/config.php';
require_once '../includes/mail.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!empty($_SESSION['cliente_id'])) {
    header('Location: ' . BASE_URL . '/portal/index.php'); exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!$email) {
        $error = 'Ingresa tu correo electrónico.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM clientes_portal WHERE email = ? AND activo = 1");
        $stmt->execute([$email]);
        $cliente = $stmt->fetch();

        // Siempre mostrar éxito por seguridad
        if ($cliente) {
            $token = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', time() + 3600); // 1 hora
            $pdo->prepare("UPDATE clientes_portal SET reset_token = ?, reset_token_expira = ? WHERE id = ?")
                ->execute([$token, $expira, $cliente['id']]);

            $link = BASE_URL . '/portal/reset_password.php?token=' . $token;

            if (APP_ENV === 'development') {
                // En desarrollo mostrar el link directamente
                $success = 'Enlace de recuperación (modo desarrollo): <a href="' . $link . '" style="color:var(--verde);font-weight:700;">Haz clic aquí para cambiar tu contraseña</a>';
            } else {
                $html = "
                <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
                  <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
                    <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
                    <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Recuperación de Contraseña</p>
                  </div>
                  <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
                    <p style='color:#333;'>Hola <strong>{$cliente['nombre']}</strong>,</p>
                    <p style='color:#555;'>Recibimos una solicitud para restablecer tu contraseña. Haz clic en el botón para continuar:</p>
                    <div style='text-align:center;margin:28px 0;'>
                      <a href='{$link}' style='background:#1a7a4a;color:white;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;'>
                        Restablecer contraseña
                      </a>
                    </div>
                    <p style='color:#888;font-size:13px;'>Este enlace expira en 1 hora. Si no solicitaste esto, ignora este correo.</p>
                    <p style='color:#aaa;font-size:12px;'>T&F Inmobiliaria · Chiclayo, Perú</p>
                  </div>
                </div>";
                send_mail($cliente['email'], 'Recupera tu contraseña — T&F Inmobiliaria', $html);
                $success = 'Si tu correo está registrado, recibirás un enlace para restablecer tu contraseña.';
            }
        } else {
            $success = APP_ENV === 'development'
                ? 'No se encontró ninguna cuenta activa con ese correo.'
                : 'Si tu correo está registrado, recibirás un enlace para restablecer tu contraseña.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recuperar contraseña — T&F Inmobiliaria</title>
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
    .btn:hover { opacity: 0.9; }
    .back-link { display: block; text-align: center; margin-top: 20px; font-size: 13px; color: var(--verde); text-decoration: none; }
  </style>
</head>
<body>
<div class="card">
  <div class="card-header">
    <h2><i class="fa-solid fa-lock-open" style="margin-right:8px;"></i>Recuperar contraseña</h2>
    <p>Te enviaremos un enlace a tu correo</p>
  </div>
  <div class="card-body">
    <?php if ($error): ?>
    <div class="alert error"><i class="fa-solid fa-circle-exclamation"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert success"><i class="fa-solid fa-circle-check"></i><?= $success ?></div>
    <?php else: ?>
    <form method="POST">
      <div class="form-field">
        <label for="email">Correo electrónico</label>
        <input type="email" id="email" name="email" placeholder="tu@email.com" required autofocus>
      </div>
      <button type="submit" class="btn"><i class="fa-solid fa-paper-plane"></i> Enviar enlace</button>
    </form>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/portal/login.php" class="back-link">
      <i class="fa-solid fa-arrow-left"></i> Volver al login
    </a>
  </div>
</div>
</body>
</html>
