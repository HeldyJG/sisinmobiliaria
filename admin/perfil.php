<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente', 'asesor']);

$current = get_auth_user();
$user_id = $current['id'];

// Cargar datos actuales del usuario
$stmt = $pdo->prepare("SELECT id, nombre, email, telefono, rol, foto_perfil, avatar_color FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

$success = '';
$error   = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'datos') {
        // Actualizar nombre, email, teléfono
        $nombre   = trim($_POST['nombre']   ?? '');
        $email    = trim($_POST['email']    ?? '');
        $telefono = trim($_POST['telefono'] ?? '');

        if (!$nombre || !$email) {
            $error = 'Nombre y email son requeridos.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El correo electrónico no es válido.';
        } else {
            // Verificar que el email no esté en uso por otro usuario
            $stmtE = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
            $stmtE->execute([$email, $user_id]);
            if ($stmtE->fetch()) {
                $error = 'Ese correo ya está en uso por otro usuario.';
            } else {
                $pdo->prepare("UPDATE usuarios SET nombre = ?, email = ?, telefono = ? WHERE id = ?")
                    ->execute([$nombre, $email, $telefono, $user_id]);
                // Actualizar sesión
                $_SESSION['user_name']  = $nombre;
                $_SESSION['user_email'] = $email;
                $usuario['nombre']   = $nombre;
                $usuario['email']    = $email;
                $usuario['telefono'] = $telefono;
                $success = 'Datos actualizados correctamente.';
            }
        }

    } elseif ($accion === 'password') {
        // Cambiar contraseña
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
            $stmtP = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
            $stmtP->execute([$user_id]);
            $row = $stmtP->fetch();
            if (!$row || !password_verify($pass_actual, $row['password'])) {
                $error = 'La contraseña actual es incorrecta.';
            } else {
                $hash = password_hash($pass_nueva, PASSWORD_BCRYPT);
                $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
                $success = 'Contraseña actualizada correctamente.';
            }
        }

    } elseif ($accion === 'foto') {
        // Subir foto de perfil
        if (!empty($_FILES['foto']['name'])) {
            require_once '../includes/functions.php';
            $val = validate_image($_FILES['foto']);
            if (!$val['ok']) {
                $error = $val['error'];
            } else {
                $upload_dir = __DIR__ . '/../uploads/avatares/';
                $ext      = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $filename)) {
                    // Eliminar foto anterior si existe
                    if (!empty($usuario['foto_perfil'])) {
                        $old = __DIR__ . '/../' . $usuario['foto_perfil'];
                        if (file_exists($old)) unlink($old);
                    }
                    $ruta = 'uploads/avatares/' . $filename;
                    $pdo->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id = ?")->execute([$ruta, $user_id]);
                    $usuario['foto_perfil'] = $ruta;
                    $success = 'Foto de perfil actualizada.';
                } else {
                    $error = 'No se pudo guardar la imagen.';
                }
            }
        } else {
            $error = 'Selecciona una imagen.';
        }
    }
}

$page_title = 'Mi Perfil';
require_once '../includes/sidebar.php';

$rol_label  = $usuario['rol'] === 'gerente' ? 'Gerente' : 'Asesor';
$rol_color  = $usuario['rol'] === 'gerente' ? '#1a7a4a' : '#c9a227';
$rol_bg     = $usuario['rol'] === 'gerente' ? '#e8f5ee'  : '#fef5e0';
$iniciales  = strtoupper(substr($usuario['nombre'], 0, 2));
?>
<style>
.perfil-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 24px;
  max-width: 960px;
}
@media (max-width: 900px) { .perfil-layout { grid-template-columns: 1fr; } }

.perfil-card {
  background: var(--blanco);
  border-radius: var(--radio-lg);
  box-shadow: var(--sombra-md);
  overflow: hidden;
}
.perfil-card-header {
  padding: 18px 22px;
  border-bottom: 1px solid #f0f0f5;
  display: flex;
  align-items: center;
  gap: 10px;
}
.perfil-card-header h2 {
  font-family: var(--font-mono);
  font-size: 15px;
  font-weight: 700;
  color: var(--gris-oscuro);
  margin: 0;
}
.perfil-card-body { padding: 24px; }

/* Avatar lateral */
.avatar-section {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 32px 24px;
  text-align: center;
}
.avatar-circle {
  width: 96px;
  height: 96px;
  border-radius: 50%;
  background: linear-gradient(135deg, #1a7a4a, #2eba72);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 32px;
  font-weight: 800;
  color: white;
  margin-bottom: 16px;
  overflow: hidden;
  flex-shrink: 0;
}
.avatar-circle img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.avatar-name {
  font-family: var(--font-serif);
  font-size: 18px;
  font-weight: 700;
  color: var(--gris-oscuro);
  margin-bottom: 6px;
}
.avatar-rol {
  display: inline-block;
  padding: 4px 14px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 700;
  background: <?= $rol_bg ?>;
  color: <?= $rol_color ?>;
  margin-bottom: 20px;
}
.avatar-email {
  font-size: 13px;
  color: var(--gris-medio);
  word-break: break-all;
  margin-bottom: 20px;
}
.upload-foto-btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 9px 18px;
  background: var(--gris-claro);
  border: 2px dashed #ccc;
  border-radius: var(--radio);
  font-size: 13px;
  font-weight: 600;
  color: var(--gris-medio);
  cursor: pointer;
  transition: var(--trans);
  width: 100%;
  justify-content: center;
}
.upload-foto-btn:hover {
  border-color: var(--verde);
  color: var(--verde);
  background: var(--verde-suave);
}

/* Formulario */
.form-section { margin-bottom: 28px; }
.form-section:last-child { margin-bottom: 0; }
.form-section-title {
  font-size: 13px;
  font-weight: 700;
  color: var(--gris-medio);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 16px;
  padding-bottom: 8px;
  border-bottom: 1px solid #f0f0f5;
}
.form-grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
@media (max-width: 600px) { .form-grid-2 { grid-template-columns: 1fr; } }

.field { margin-bottom: 16px; }
.field label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--gris-medio);
  margin-bottom: 6px;
}
.field input {
  width: 100%;
  padding: 11px 14px;
  border: 2px solid #e8e8ef;
  border-radius: var(--radio);
  font-size: 14px;
  font-family: var(--font-sans);
  outline: none;
  transition: var(--trans);
  background: #fafafa;
  min-height: 44px;
}
.field input:focus {
  border-color: var(--verde);
  background: white;
  box-shadow: 0 0 0 4px rgba(26,122,74,0.1);
}
.field input[readonly] {
  background: #f5f5f8;
  color: #aaa;
  cursor: not-allowed;
}
.pass-wrap { position: relative; }
.pass-wrap input { padding-right: 44px; }
.toggle-pass {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: #aaa;
  font-size: 15px;
}
.toggle-pass:hover { color: var(--verde); }

.btn-save {
  padding: 11px 24px;
  background: linear-gradient(135deg, var(--verde), var(--verde-claro));
  color: white;
  border: none;
  border-radius: var(--radio);
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  transition: var(--trans);
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-family: var(--font-sans);
}
.btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(26,122,74,0.4); }

.alert {
  padding: 12px 16px;
  border-radius: var(--radio);
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
}
.alert.success { background: #e8f5ee; color: #1a7a4a; border: 1px solid #b8e0c8; }
.alert.error   { background: #fef0f0; color: #c0392b; border: 1px solid #fcd; }

.pass-strength { height: 4px; border-radius: 2px; background: #eee; margin-top: 6px; overflow: hidden; }
.pass-strength-bar { height: 100%; border-radius: 2px; transition: all .3s; width: 0; }
.pass-hint { font-size: 11px; color: #aaa; margin-top: 4px; }
</style>

<div style="margin-bottom:24px;">
  <h1 style="font-family:var(--font-serif);font-size:26px;color:var(--gris-oscuro);margin:0 0 4px;">Mi Perfil</h1>
  <p style="color:#888;font-size:14px;">Gestiona tu información personal y credenciales de acceso.</p>
</div>

<?php if ($success): ?>
<div class="alert success" style="max-width:960px;">
  <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert error" style="max-width:960px;">
  <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="perfil-layout">

  <!-- ── Columna izquierda: avatar ─────────────────────────── -->
  <div>
    <div class="perfil-card">
      <div class="avatar-section">
        <div class="avatar-circle" id="avatarPreview">
          <?php if (!empty($usuario['foto_perfil'])): ?>
            <img src="<?= BASE_URL ?>/<?= htmlspecialchars($usuario['foto_perfil']) ?>" alt="Foto de perfil">
          <?php else: ?>
            <?= $iniciales ?>
          <?php endif; ?>
        </div>
        <div class="avatar-name"><?= htmlspecialchars($usuario['nombre']) ?></div>
        <div class="avatar-rol"><?= $rol_label ?></div>
        <div class="avatar-email"><?= htmlspecialchars($usuario['email']) ?></div>

        <!-- Subir foto -->
        <form method="POST" enctype="multipart/form-data" style="width:100%;">
          <input type="hidden" name="accion" value="foto">
          <input type="file" id="fotoInput" name="foto" accept="image/jpeg,image/png,image/webp"
                 style="display:none;" onchange="previewFoto(this); this.form.submit();">
          <label for="fotoInput" class="upload-foto-btn">
            <i class="fa-solid fa-camera"></i> Cambiar foto
          </label>
        </form>
        <p style="font-size:11px;color:#aaa;margin-top:8px;">JPG, PNG o WEBP · máx. 5MB</p>
      </div>

      <!-- Info de cuenta -->
      <div style="padding:0 24px 24px;">
        <div style="background:#f8f9fb;border-radius:var(--radio);padding:14px 16px;">
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
            <span style="font-size:12px;color:#aaa;">Rol</span>
            <span style="font-size:13px;font-weight:700;color:<?= $rol_color ?>;"><?= $rol_label ?></span>
          </div>
          <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
            <span style="font-size:12px;color:#aaa;">ID de usuario</span>
            <span style="font-size:13px;font-weight:600;color:var(--gris-oscuro);">#<?= $user_id ?></span>
          </div>
          <?php if (!empty($usuario['telefono'])): ?>
          <div style="display:flex;justify-content:space-between;">
            <span style="font-size:12px;color:#aaa;">Teléfono</span>
            <span style="font-size:13px;color:var(--gris-oscuro);"><?= htmlspecialchars($usuario['telefono']) ?></span>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Columna derecha: formularios ─────────────────────── -->
  <div style="display:flex;flex-direction:column;gap:20px;">

    <!-- Datos personales -->
    <div class="perfil-card">
      <div class="perfil-card-header">
        <i class="fa-solid fa-user" style="color:var(--verde);"></i>
        <h2>Datos Personales</h2>
      </div>
      <div class="perfil-card-body">
        <form method="POST">
          <input type="hidden" name="accion" value="datos">
          <div class="form-grid-2">
            <div class="field">
              <label for="nombre">Nombre completo *</label>
              <input type="text" id="nombre" name="nombre"
                     value="<?= htmlspecialchars($usuario['nombre']) ?>" required>
            </div>
            <div class="field">
              <label for="telefono">Teléfono</label>
              <input type="tel" id="telefono" name="telefono"
                     value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>"
                     placeholder="999 999 999">
            </div>
          </div>
          <div class="field">
            <label for="email">Correo electrónico *</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($usuario['email']) ?>" required>
          </div>
          <div class="field">
            <label>Rol</label>
            <input type="text" value="<?= $rol_label ?>" readonly>
          </div>
          <button type="submit" class="btn-save">
            <i class="fa-solid fa-floppy-disk"></i> Guardar cambios
          </button>
        </form>
      </div>
    </div>

    <!-- Cambiar contraseña -->
    <div class="perfil-card">
      <div class="perfil-card-header">
        <i class="fa-solid fa-lock" style="color:var(--dorado);"></i>
        <h2>Cambiar Contraseña</h2>
      </div>
      <div class="perfil-card-body">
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
              <label for="password_conf">Confirmar nueva contraseña *</label>
              <div class="pass-wrap">
                <input type="password" id="password_conf" name="password_conf"
                       placeholder="Repite la contraseña" required autocomplete="new-password">
                <button type="button" class="toggle-pass" onclick="togglePass('password_conf','icon3')">
                  <i class="fa-solid fa-eye" id="icon3"></i>
                </button>
              </div>
            </div>
          </div>
          <button type="submit" class="btn-save" style="background:linear-gradient(135deg,var(--dorado),#e8a500);box-shadow:0 4px 12px rgba(201,162,39,0.3);">
            <i class="fa-solid fa-key"></i> Actualizar contraseña
          </button>
        </form>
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

function previewFoto(input) {
  if (!input.files || !input.files[0]) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var av = document.getElementById('avatarPreview');
    av.innerHTML = '<img src="' + e.target.result + '" alt="Preview" style="width:100%;height:100%;object-fit:cover;">';
  };
  reader.readAsDataURL(input.files[0]);
}
</script>

</main></div></div>
</body></html>
