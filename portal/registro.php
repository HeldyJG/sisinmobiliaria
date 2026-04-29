<?php
require_once '../includes/config.php';
require_once '../includes/brand.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Si ya está logueado, redirigir
if (!empty($_SESSION['cliente_id'])) {
    header('Location: ' . BASE_URL . '/portal/index.php');
    exit;
}

// Email pre-llenado si viene desde la confirmación de cita
$email_prefill = htmlspecialchars($_GET['email'] ?? '');
$nombre_prefill = htmlspecialchars($_GET['nombre'] ?? '');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Crear Cuenta — T&amp;F Asesoría y Consultoría Inmobiliaria</title>
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg?v=2">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/public/assets/css/main.css">
  <style>
    body {
      background: linear-gradient(135deg, #0f5233 0%, #1a7a4a 50%, #2d9e62 100%);
      min-height: 100vh; display: flex; align-items: center;
      justify-content: center; padding: 20px;
      font-family: 'DM Sans', sans-serif;
    }
    .reg-card {
      background: white; border-radius: 24px;
      box-shadow: 0 40px 80px rgba(0,0,0,0.25);
      width: 100%; max-width: 480px; overflow: hidden;
    }
    .reg-header {
      background: linear-gradient(135deg, #0f5233, #1a7a4a);
      padding: 28px 32px; text-align: center;
    }
    .reg-logo {
      display: flex; align-items: center; justify-content: center;
      gap: 10px; margin-bottom: 14px;
    }
    .reg-logo-icon {
      width: 44px; height: 44px; background: rgba(255,255,255,0.2);
      border-radius: 11px; display: flex; align-items: center;
      justify-content: center; color: white; font-size: 20px;
    }
    .reg-logo span {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 20px; font-weight: 700; color: white;
    }
    .reg-header h2 {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 22px; color: white; margin: 0 0 6px;
    }
    .reg-header p { font-size: 13px; color: rgba(255,255,255,0.8); margin: 0; }
    .reg-body { padding: 32px; }
    .reg-steps {
      display: flex; gap: 0; margin-bottom: 24px;
      background: #f0f2f5; border-radius: 10px; overflow: hidden;
    }
    .reg-step {
      flex: 1; padding: 10px 8px; text-align: center;
      font-size: 12px; font-weight: 600; color: #aaa;
      display: flex; align-items: center; justify-content: center; gap: 6px;
    }
    .reg-step.done { background: #e8f5ee; color: #1a7a4a; }
    .reg-step.active { background: #1a7a4a; color: white; }
    .reg-step i { font-size: 13px; }
    .alert {
      padding: 12px 16px; border-radius: 10px; font-size: 13px;
      font-weight: 500; margin-bottom: 18px;
      display: flex; align-items: flex-start; gap: 10px;
    }
    .alert.error   { background: #fef0f0; color: #c0392b; border: 1px solid #fcd; }
    .alert.success { background: #e8f5ee; color: #1a7a4a; border: 1px solid #b8e0c8; }
    .alert.info    { background: #e8f0fe; color: #1a4a8a; border: 1px solid #c5d8f8; }
    .form-field { margin-bottom: 16px; }
    .form-field label {
      display: block; font-size: 13px; font-weight: 600;
      color: #4a4a52; margin-bottom: 7px;
    }
    .form-field input {
      width: 100%; padding: 12px 14px; border: 2px solid #e8e8ef;
      border-radius: 10px; font-size: 14px; outline: none;
      transition: all .3s; background: #fafafa; min-height: 44px;
      font-family: inherit;
    }
    .form-field input:focus {
      border-color: #1a7a4a; background: white;
      box-shadow: 0 0 0 4px rgba(26,122,74,0.1);
    }
    .pass-wrap { position: relative; }
    .pass-wrap input { padding-right: 44px; }
    .toggle-pass {
      position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; color: #aaa; font-size: 15px;
    }
    .pass-strength {
      height: 4px; border-radius: 2px; margin-top: 6px;
      background: #eee; overflow: hidden;
    }
    .pass-strength-bar {
      height: 100%; border-radius: 2px; transition: all .3s;
      width: 0;
    }
    .pass-hint { font-size: 11px; color: #aaa; margin-top: 4px; }
    .btn-submit {
      width: 100%; padding: 14px; background: linear-gradient(135deg, #1a7a4a, #2eba72);
      color: white; border: none; border-radius: 10px; font-size: 15px;
      font-weight: 700; cursor: pointer; transition: all .3s;
      display: flex; align-items: center; justify-content: center; gap: 8px;
      min-height: 48px; margin-top: 8px; font-family: inherit;
    }
    .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(26,122,74,0.4); }
    .btn-submit:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
    .divider {
      text-align: center; margin: 20px 0; position: relative;
      font-size: 13px; color: #aaa;
    }
    .divider::before, .divider::after {
      content: ''; position: absolute; top: 50%;
      width: 40%; height: 1px; background: #eee;
    }
    .divider::before { left: 0; }
    .divider::after  { right: 0; }
    .link-login {
      display: block; text-align: center; color: #1a7a4a;
      font-size: 14px; font-weight: 600; text-decoration: none;
      padding: 12px; border: 2px solid #e8f5ee; border-radius: 10px;
      transition: all .3s;
    }
    .link-login:hover { background: #e8f5ee; }
    .back-link {
      display: block; text-align: center; margin-top: 16px;
      font-size: 13px; color: #aaa; text-decoration: none;
    }
    .back-link:hover { color: #1a7a4a; }
    /* Pantalla de éxito */
    .success-screen {
      display: none; text-align: center; padding: 20px 0;
    }
    .success-icon {
      width: 72px; height: 72px; background: #e8f5ee; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      margin: 0 auto 20px; font-size: 32px; color: #1a7a4a;
    }
    .success-screen h3 {
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 22px; color: #1c1c1e; margin-bottom: 10px;
    }
    .success-screen p { font-size: 14px; color: #4a4a52; line-height: 1.7; }
    .btn-portal {
      display: inline-flex; align-items: center; gap: 8px;
      margin-top: 20px; padding: 13px 28px;
      background: linear-gradient(135deg, #1a7a4a, #2eba72);
      color: white; border-radius: 10px; font-size: 15px;
      font-weight: 700; text-decoration: none; transition: all .3s;
    }
    .btn-portal:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(26,122,74,0.4); }
    @media (max-width: 480px) {
      .reg-body { padding: 24px 20px; }
      .reg-header { padding: 24px 20px; }
    }
  </style>
</head>
<body>
<div class="reg-card">
  <div class="reg-header">
    <div class="reg-logo">
      <img src="<?= BASE_URL ?>/public/assets/img/logo.svg" alt="T&F Inmobiliaria"
           style="height:44px;width:auto;filter:brightness(0) invert(1);"
           onerror="this.style.display='none';document.getElementById('regLogoFb').style.display='flex';">
      <div id="regLogoFb" style="display:none;align-items:center;gap:10px;">
        <div class="reg-logo-icon"><i class="fa-solid fa-building"></i></div>
        <span>T&amp;F Inmobiliaria</span>
      </div>
    </div>
    <h2>Crea tu cuenta</h2>
    <p>Accede a tu portal y sigue el estado de tu proceso</p>
  </div>

  <div class="reg-body">
    <!-- Pasos visuales -->
    <div class="reg-steps">
      <div class="reg-step done">
        <i class="fa-solid fa-calendar-check"></i> Cita agendada
      </div>
      <div class="reg-step active">
        <i class="fa-solid fa-user-plus"></i> Crear cuenta
      </div>
      <div class="reg-step">
        <i class="fa-solid fa-chart-line"></i> Ver progreso
      </div>
    </div>

    <!-- Info contextual -->
    <div class="alert info">
      <i class="fa-solid fa-circle-info" style="flex-shrink:0;margin-top:1px;"></i>
      <span>Crea tu cuenta con el mismo correo que usaste al agendar tu cita para que podamos vincular tu proceso automáticamente.</span>
    </div>

    <!-- Alerta de error/éxito -->
    <div id="alertMsg" style="display:none;" class="alert"></div>

    <!-- Formulario de registro -->
    <div id="formSection">
      <form id="registroForm" novalidate>
        <div class="form-field">
          <label for="reg_nombre">Nombre completo *</label>
          <input type="text" id="reg_nombre" name="nombre"
                 placeholder="Tu nombre completo"
                 value="<?= $nombre_prefill ?>" required autocomplete="name">
        </div>
        <div class="form-field">
          <label for="reg_email">Correo electrónico *</label>
          <input type="email" id="reg_email" name="email"
                 placeholder="El mismo que usaste en tu cita"
                 value="<?= $email_prefill ?>" required autocomplete="email">
        </div>
        <div class="form-field">
          <label for="reg_pass">Contraseña *</label>
          <div class="pass-wrap">
            <input type="password" id="reg_pass" name="password"
                   placeholder="Mínimo 6 caracteres" required
                   autocomplete="new-password" oninput="checkStrength(this.value)">
            <button type="button" class="toggle-pass" onclick="togglePass('reg_pass','icon1')" aria-label="Ver contraseña">
              <i class="fa-solid fa-eye" id="icon1"></i>
            </button>
          </div>
          <div class="pass-strength"><div class="pass-strength-bar" id="strengthBar"></div></div>
          <div class="pass-hint" id="strengthHint">Ingresa una contraseña</div>
        </div>
        <div class="form-field">
          <label for="reg_pass2">Confirmar contraseña *</label>
          <div class="pass-wrap">
            <input type="password" id="reg_pass2" name="password2"
                   placeholder="Repite tu contraseña" required
                   autocomplete="new-password">
            <button type="button" class="toggle-pass" onclick="togglePass('reg_pass2','icon2')" aria-label="Ver contraseña">
              <i class="fa-solid fa-eye" id="icon2"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn-submit" id="btnRegistro">
          <i class="fa-solid fa-user-plus"></i> Crear mi cuenta
        </button>
      </form>

      <div class="divider">¿Ya tienes cuenta?</div>
      <a href="<?= BASE_URL ?>/portal/login.php" class="link-login">
        <i class="fa-solid fa-right-to-bracket"></i> Iniciar sesión
      </a>
    </div>

    <!-- Pantalla de éxito -->
    <div class="success-screen" id="successScreen">
      <div class="success-icon"><i class="fa-solid fa-circle-check"></i></div>
      <h3>¡Cuenta creada!</h3>
      <p>Tu cuenta ha sido creada exitosamente. Hemos enviado un correo de bienvenida a <strong id="successEmail"></strong>.</p>
      <p style="margin-top:10px;">Ahora puedes ingresar a tu portal y ver el estado de tu proceso.</p>
      <a href="" id="btnIrPortal" class="btn-portal">
        <i class="fa-solid fa-arrow-right"></i> Ir a mi portal
      </a>
    </div>

    <a href="<?= BASE_URL ?>/public/index.php" class="back-link">
      <i class="fa-solid fa-arrow-left"></i> Volver al sitio web
    </a>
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
  if (!val) {
    bar.style.width = '0'; bar.style.background = '#eee';
    hint.textContent = 'Ingresa una contraseña'; hint.style.color = '#aaa';
    return;
  }
  var score = 0;
  if (val.length >= 6)  score++;
  if (val.length >= 10) score++;
  if (/[A-Z]/.test(val)) score++;
  if (/[0-9]/.test(val)) score++;
  if (/[^A-Za-z0-9]/.test(val)) score++;

  var levels = [
    { w: '20%', c: '#e74c3c', t: 'Muy débil' },
    { w: '40%', c: '#e67e22', t: 'Débil' },
    { w: '60%', c: '#f1c40f', t: 'Regular' },
    { w: '80%', c: '#2ecc71', t: 'Buena' },
    { w: '100%', c: '#1a7a4a', t: 'Excelente' },
  ];
  var lvl = levels[Math.min(score - 1, 4)] || levels[0];
  bar.style.width = lvl.w;
  bar.style.background = lvl.c;
  hint.textContent = lvl.t;
  hint.style.color = lvl.c;
}

document.getElementById('registroForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var btn = document.getElementById('btnRegistro');
  var alertEl = document.getElementById('alertMsg');

  var nombre = document.getElementById('reg_nombre').value.trim();
  var email  = document.getElementById('reg_email').value.trim();
  var pass   = document.getElementById('reg_pass').value;
  var pass2  = document.getElementById('reg_pass2').value;

  // Validación client-side
  if (!nombre || !email || !pass) {
    showAlert('Completa todos los campos requeridos.', 'error');
    return;
  }
  if (pass.length < 6) {
    showAlert('La contraseña debe tener al menos 6 caracteres.', 'error');
    return;
  }
  if (pass !== pass2) {
    showAlert('Las contraseñas no coinciden.', 'error');
    return;
  }

  btn.disabled = true;
  btn.innerHTML = '<span style="display:inline-block;width:18px;height:18px;border:2px solid rgba(255,255,255,0.4);border-top-color:white;border-radius:50%;animation:spin .7s linear infinite;"></span> Creando cuenta...';

  fetch('<?= BASE_URL ?>/api/registro_cliente.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ nombre: nombre, email: email, password: pass, password2: pass2 })
  })
  .then(function(r) { return r.json(); })
  .then(function(d) {
    if (d.success) {
      // Mostrar pantalla de éxito
      document.getElementById('formSection').style.display = 'none';
      document.getElementById('successEmail').textContent = email;
      document.getElementById('btnIrPortal').href = '<?= BASE_URL ?>/portal/login.php?email=' + encodeURIComponent(email);
      document.getElementById('successScreen').style.display = 'block';
    } else {
      showAlert(d.error || 'Error al crear la cuenta.', 'error');
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Crear mi cuenta';
    }
  })
  .catch(function() {
    showAlert('Error de conexión. Intenta nuevamente.', 'error');
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-user-plus"></i> Crear mi cuenta';
  });
});

function showAlert(msg, type) {
  var el = document.getElementById('alertMsg');
  var icons = { error: 'fa-circle-exclamation', success: 'fa-circle-check', info: 'fa-circle-info' };
  el.className = 'alert ' + type;
  el.innerHTML = '<i class="fa-solid ' + (icons[type] || icons.info) + '" style="flex-shrink:0;"></i><span>' + msg + '</span>';
  el.style.display = 'flex';
  el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>
</body>
</html>

