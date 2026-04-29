<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente']);
$page_title = 'Usuarios';
require_once '../includes/sidebar.php';
?>
<style>
.page-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:24px; flex-wrap:wrap; gap:12px; }
.page-header h1 { font-family:var(--font-serif); font-size:24px; color:var(--gris-oscuro); margin:0; }
.table-card { background:var(--blanco); border-radius:var(--radio-lg); box-shadow:var(--sombra-sm); overflow:hidden; }
.table-wrap { overflow-x:auto; }
table { width:100%; border-collapse:collapse; }
thead th { background:#f8f9fa; padding:12px 16px; text-align:left; font-size:12px; font-weight:700; color:#888; text-transform:uppercase; border-bottom:1px solid #eee; white-space:nowrap; }
tbody td { padding:14px 16px; font-size:14px; color:var(--gris-oscuro); border-bottom:1px solid #f5f5f8; vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
tbody tr:hover { background:#fafeff; }
.badge { display:inline-flex; align-items:center; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:600; }
.badge-green  { background:rgba(46,186,114,0.12); color:#1a7a4a; }
.badge-red    { background:rgba(231,76,60,0.1); color:#c0392b; }
.badge-blue   { background:rgba(52,152,219,0.12); color:#2980b9; }
.user-avatar { width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:14px; color:#fff; flex-shrink:0; }
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
.modal-box { background:#fff; border-radius:var(--radio-lg); padding:32px; max-width:500px; width:90%; max-height:90vh; overflow-y:auto; }
.modal-title { font-family:var(--font-serif); font-size:20px; margin:0 0 20px; color:var(--gris-oscuro); }
.form-group { display:flex; flex-direction:column; gap:6px; margin-bottom:16px; }
.form-group label { font-size:12px; font-weight:600; color:#888; }
.form-group input, .form-group select { padding:10px 14px; border:1px solid var(--gris-borde); border-radius:var(--radio-sm); font-size:14px; font-family:var(--font-sans); min-height:44px; }
.btn-primary { padding:11px 24px; background:var(--verde); color:#fff; border:none; border-radius:var(--radio-md); font-size:14px; font-weight:600; cursor:pointer; transition:var(--trans); }
.btn-cancel  { padding:11px 20px; background:var(--gris-claro); color:var(--gris-oscuro); border:1px solid var(--gris-borde); border-radius:var(--radio-md); font-size:14px; cursor:pointer; }
.btn-danger  { padding:11px 20px; background:#e74c3c; color:#fff; border:none; border-radius:var(--radio-md); font-size:14px; font-weight:600; cursor:pointer; }
.metric-chip { display:inline-flex; align-items:center; gap:4px; font-size:12px; color:#666; background:var(--gris-claro); padding:3px 8px; border-radius:20px; }
</style>

<div class="page-header">
  <h1><i class="fa-solid fa-user-gear" style="color:var(--verde);margin-right:10px;"></i>Usuarios y Agentes</h1>
  <button onclick="abrirModalCrear()" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:var(--verde);color:#fff;border:none;border-radius:var(--radio-md);cursor:pointer;font-weight:600;font-size:14px;">
    <i class="fa-solid fa-plus"></i> Nuevo Usuario
  </button>
</div>

<div class="table-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Usuario</th><th>Email</th><th>Rol</th><th>Leads Activos</th><th>Citas (mes)</th><th>Estado</th><th>Acciones</th>
        </tr>
      </thead>
      <tbody id="usuariosBody">
        <tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Cargando...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal crear/editar -->
<div class="modal-overlay" id="modalUsuario">
  <div class="modal-box">
    <h2 class="modal-title" id="modalUsuarioTitle">Nuevo Usuario</h2>
    <input type="hidden" id="userId">
    <div id="usuarioAlert" style="display:none;padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;"></div>

    <div class="form-group">
      <label>Nombre *</label>
      <input type="text" id="uNombre" placeholder="Nombre completo">
    </div>
    <div class="form-group">
      <label>Email *</label>
      <input type="email" id="uEmail" placeholder="correo@ejemplo.com">
    </div>
    <div class="form-group">
      <label>Teléfono</label>
      <input type="tel" id="uTelefono" placeholder="+51 999 999 999">
    </div>
    <div class="form-group">
      <label>Rol</label>
      <select id="uRol">
        <option value="asesor">Asesor</option>
        <option value="gerente">Gerente</option>
      </select>
    </div>
    <div id="passwordSection">
      <div class="form-group">
        <label id="passwordLabel">Contraseña *</label>
        <input type="password" id="uPassword" placeholder="Contraseña">
      </div>
    </div>
    <div id="changePasswordSection" style="display:none;">
      <hr style="margin:16px 0;border:none;border-top:1px solid #eee;">
      <p style="font-size:12px;color:#888;margin-bottom:12px;">Cambiar contraseña (opcional)</p>
      <div class="form-group">
        <label>Contraseña actual</label>
        <input type="password" id="uPasswordActual" placeholder="Contraseña actual">
      </div>
      <div class="form-group">
        <label>Nueva contraseña</label>
        <input type="password" id="uPasswordNueva" placeholder="Nueva contraseña">
      </div>
    </div>

    <div class="form-group">
      <label>Foto de perfil</label>
      <input type="file" id="uFoto" accept="image/jpeg,image/png,image/webp">
    </div>

    <div style="display:flex;gap:12px;margin-top:8px;">
      <button class="btn-primary" onclick="guardarUsuario()"><i class="fa-solid fa-save"></i> Guardar</button>
      <button class="btn-cancel" onclick="cerrarModal()">Cancelar</button>
    </div>
  </div>
</div>

<!-- Modal eliminar -->
<div class="modal-overlay" id="modalEliminar">
  <div class="modal-box" style="max-width:400px;text-align:center;">
    <i class="fa-solid fa-triangle-exclamation" style="font-size:40px;color:#e74c3c;margin-bottom:16px;display:block;"></i>
    <h3 style="margin:0 0 8px;font-family:var(--font-serif);">¿Eliminar usuario?</h3>
    <p id="eliminarMsg" style="color:#888;font-size:14px;margin-bottom:24px;">Esta acción no se puede deshacer.</p>
    <input type="hidden" id="eliminarId">
    <div style="display:flex;gap:12px;justify-content:center;">
      <button class="btn-cancel" onclick="document.getElementById('modalEliminar').style.display='none'">Cancelar</button>
      <button class="btn-danger" onclick="confirmarEliminar()"><i class="fa-solid fa-trash"></i> Eliminar</button>
    </div>
  </div>
</div>

<script>
function cargarUsuarios() {
  fetch('<?= BASE_URL ?>/api/usuarios.php')
    .then(r => r.json())
    .then(d => {
      const tbody = document.getElementById('usuariosBody');
      if (!d.success || !d.data.length) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px;color:#aaa;">Sin usuarios</td></tr>';
        return;
      }
      tbody.innerHTML = d.data.map(u => {
        const initials = u.nombre.charAt(0).toUpperCase();
        const colors   = ['#1a7a4a','#c9a227','#3498db','#e67e22','#9b59b6'];
        const color    = colors[u.id % colors.length];
        return `
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:12px;">
                ${u.foto_perfil
                  ? `<img src="<?= BASE_URL ?>/${u.foto_perfil}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;">`
                  : `<div class="user-avatar" style="background:${color};">${initials}</div>`}
                <div>
                  <strong>${u.nombre}</strong>
                  ${u.telefono ? `<br><small style="color:#888;">${u.telefono}</small>` : ''}
                </div>
              </div>
            </td>
            <td>${u.email}</td>
            <td><span class="badge ${u.rol === 'gerente' ? 'badge-blue' : 'badge-green'}">${u.rol}</span></td>
            <td><span class="metric-chip"><i class="fa-solid fa-users" style="font-size:10px;"></i> ${u.leads_activos}</span></td>
            <td><span class="metric-chip"><i class="fa-solid fa-calendar" style="font-size:10px;"></i> ${u.citas_mes}</span></td>
            <td><span class="badge ${u.activo ? 'badge-green' : 'badge-red'}">${u.activo ? 'Activo' : 'Inactivo'}</span></td>
            <td>
              <div style="display:flex;gap:6px;">
                <button onclick='abrirModalEditar(${JSON.stringify(u)})' style="padding:6px 12px;background:var(--gris-claro);border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:12px;font-weight:600;">
                  <i class="fa-solid fa-pen"></i>
                </button>
                <button onclick="abrirModalEliminar(${u.id}, '${u.nombre}')" style="padding:6px 12px;background:rgba(231,76,60,0.1);border:none;border-radius:var(--radio-sm);cursor:pointer;font-size:12px;color:#e74c3c;font-weight:600;">
                  <i class="fa-solid fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }).catch(() => {});
}

function abrirModalCrear() {
  document.getElementById('userId').value = '';
  document.getElementById('uNombre').value = '';
  document.getElementById('uEmail').value = '';
  document.getElementById('uTelefono').value = '';
  document.getElementById('uRol').value = 'asesor';
  document.getElementById('uPassword').value = '';
  document.getElementById('usuarioAlert').style.display = 'none';
  document.getElementById('modalUsuarioTitle').textContent = 'Nuevo Usuario';
  document.getElementById('passwordSection').style.display = 'block';
  document.getElementById('changePasswordSection').style.display = 'none';
  document.getElementById('passwordLabel').textContent = 'Contraseña *';
  document.getElementById('modalUsuario').style.display = 'flex';
}

function abrirModalEditar(u) {
  document.getElementById('userId').value = u.id;
  document.getElementById('uNombre').value = u.nombre;
  document.getElementById('uEmail').value = u.email;
  document.getElementById('uTelefono').value = u.telefono || '';
  document.getElementById('uRol').value = u.rol;
  document.getElementById('usuarioAlert').style.display = 'none';
  document.getElementById('modalUsuarioTitle').textContent = 'Editar Usuario';
  document.getElementById('passwordSection').style.display = 'none';
  document.getElementById('changePasswordSection').style.display = 'block';
  document.getElementById('uPasswordActual').value = '';
  document.getElementById('uPasswordNueva').value = '';
  document.getElementById('modalUsuario').style.display = 'flex';
}

function cerrarModal() {
  document.getElementById('modalUsuario').style.display = 'none';
}

async function guardarUsuario() {
  const id = document.getElementById('userId').value;
  const isEdit = !!id;

  const data = {
    nombre:   document.getElementById('uNombre').value.trim(),
    email:    document.getElementById('uEmail').value.trim(),
    telefono: document.getElementById('uTelefono').value.trim(),
    rol:      document.getElementById('uRol').value,
  };

  if (!data.nombre || !data.email) {
    showAlert('usuarioAlert', 'Nombre y email son requeridos.', 'error');
    return;
  }

  if (isEdit) {
    data.id = parseInt(id);
    const passActual = document.getElementById('uPasswordActual').value;
    const passNueva  = document.getElementById('uPasswordNueva').value;
    if (passNueva) {
      data.password_actual = passActual;
      data.nueva_password  = passNueva;
    }
  } else {
    data.password = document.getElementById('uPassword').value;
    if (!data.password) { showAlert('usuarioAlert', 'La contraseña es requerida.', 'error'); return; }
  }

  const method = isEdit ? 'PUT' : 'POST';
  const res = await fetch('<?= BASE_URL ?>/api/usuarios.php', {
    method,
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const d = await res.json();

  if (d.success) {
    showAlert('usuarioAlert', isEdit ? 'Usuario actualizado.' : 'Usuario creado y correo enviado.', 'success');
    setTimeout(() => { cerrarModal(); cargarUsuarios(); }, 1200);
  } else {
    showAlert('usuarioAlert', d.error || 'Error', 'error');
  }
}

function abrirModalEliminar(id, nombre) {
  document.getElementById('eliminarId').value = id;
  document.getElementById('eliminarMsg').textContent = `¿Eliminar al usuario "${nombre}"? Esta acción no se puede deshacer.`;
  document.getElementById('modalEliminar').style.display = 'flex';
}

function confirmarEliminar() {
  const id = document.getElementById('eliminarId').value;
  fetch(`<?= BASE_URL ?>/api/usuarios.php?id=${id}`, { method: 'DELETE' })
    .then(r => r.json())
    .then(d => {
      document.getElementById('modalEliminar').style.display = 'none';
      if (d.success) {
        cargarUsuarios();
      } else {
        const msg = d.data ? `${d.error} (${d.data.leads} leads, ${d.data.citas} citas asignadas)` : d.error;
        alert(msg);
      }
    });
}

function showAlert(id, msg, type) {
  const el = document.getElementById(id);
  const colors = {
    success: 'background:rgba(46,186,114,0.1);color:#1a7a4a;border:1px solid rgba(46,186,114,0.3);',
    error:   'background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);'
  };
  el.style.cssText = `display:block;${colors[type]}padding:10px 14px;border-radius:var(--radio-sm);margin-bottom:16px;font-size:13px;`;
  el.textContent = msg;
}

cargarUsuarios();
</script>

</main></div></div>
</body></html>

