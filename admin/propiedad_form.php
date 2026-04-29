<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_auth(['gerente','asesor']);

$id = (int)($_GET['id'] ?? 0);
$propiedad = null;
$imagenes  = [];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM propiedades WHERE id = ?");
    $stmt->execute([$id]);
    $propiedad = $stmt->fetch();
    if (!$propiedad) { header('Location: ' . BASE_URL . '/admin/propiedades.php'); exit; }
    $stmt2 = $pdo->prepare("SELECT * FROM propiedad_imagenes WHERE propiedad_id = ? ORDER BY orden ASC");
    $stmt2->execute([$id]);
    $imagenes = $stmt2->fetchAll();
}

// Agentes para selector
$agentes = $pdo->query("SELECT id, nombre FROM usuarios WHERE activo = 1 ORDER BY nombre")->fetchAll();

$page_title = $id ? 'Editar Propiedad' : 'Nueva Propiedad';
require_once '../includes/sidebar.php';
?>
<style>
.form-card {
  background: var(--blanco);
  border-radius: var(--radio-lg);
  padding: 36px 40px;
  box-shadow: 0 2px 12px rgba(0,0,0,0.06);
}
.form-header {
  display: flex;
  align-items: center;
  gap: 14px;
  padding-bottom: 24px;
  margin-bottom: 28px;
  border-bottom: 2px solid #f0f2f5;
}
.form-header-icon {
  width: 48px; height: 48px;
  border-radius: 14px;
  background: linear-gradient(135deg, rgba(46,186,114,0.12), rgba(26,122,74,0.08));
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; color: var(--verde);
  flex-shrink: 0;
}
.form-header h1 {
  font-family: var(--font-serif);
  font-size: 24px;
  margin: 0;
  color: var(--gris-oscuro);
}
.form-header p {
  font-size: 13px;
  color: #999;
  margin: 2px 0 0;
}
.form-section-label {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.2px;
  color: #aaa;
  margin: 28px 0 14px;
  padding-bottom: 8px;
  border-bottom: 1px solid #f0f2f5;
  display: flex;
  align-items: center;
  gap: 8px;
}
.form-section-label i {
  font-size: 13px;
  color: var(--verde);
}
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px 24px; }
.form-grid.cols3 { grid-template-columns: 1fr 1fr 1fr; }
@media (max-width:767px) { .form-grid, .form-grid.cols3 { grid-template-columns: 1fr; } }
.form-group { display: flex; flex-direction: column; gap: 7px; }
.form-group.full { grid-column: 1/-1; }
.form-group label {
  font-size: 13px;
  font-weight: 700;
  color: var(--gris-oscuro);
  display: flex;
  align-items: center;
  gap: 4px;
}
.form-group label .req { color: var(--rojo, #e74c3c); font-weight: 400; }
.form-group input, .form-group select, .form-group textarea {
  padding: 11px 16px;
  border: 2px solid #e8e8ef;
  border-radius: 10px;
  font-size: 14px;
  font-family: var(--font-sans);
  min-height: 46px;
  transition: all 0.2s ease;
  background: #fafbfc;
  color: var(--gris-oscuro);
}
.form-group input:hover, .form-group select:hover, .form-group textarea:hover {
  border-color: #ccc;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
  outline: none;
  border-color: var(--verde);
  box-shadow: 0 0 0 4px rgba(46,186,114,0.1);
  background: var(--blanco);
}
.form-group input::placeholder, .form-group textarea::placeholder {
  color: #bbb;
}
.form-group textarea { min-height: 110px; resize: vertical; }
.form-group select {
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23888' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 14px center;
  padding-right: 36px;
  cursor: pointer;
}
.img-preview-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 12px; margin-top: 12px; }
.img-preview-item { position: relative; border-radius: 10px; overflow: hidden; aspect-ratio: 4/3; background: #f0f0f5; transition: transform .15s, box-shadow .15s; }
.img-preview-item[draggable] { cursor: grab; }
.img-preview-item[draggable]:active { cursor: grabbing; }
.img-preview-item.drag-over { border: 2px solid var(--verde); transform: scale(1.03); box-shadow: 0 4px 16px rgba(26,122,74,0.3); }
.img-preview-item img { width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
.img-preview-item .remove-img { position: absolute; top: 6px; right: 6px; background: rgba(231,76,60,0.9); color: #fff; border: none; border-radius: 50%; width: 24px; height: 24px; cursor: pointer; font-size: 11px; display: flex; align-items: center; justify-content: center; transition: all 0.15s; }
.img-preview-item .remove-img:hover { background: #c0392b; transform: scale(1.15); }
.upload-zone {
  border: 2px dashed #d5d5e0;
  border-radius: 14px;
  padding: 36px;
  text-align: center;
  cursor: pointer;
  transition: all 0.25s ease;
  background: #fafbfc;
  margin-top: 12px;
}
.upload-zone:hover { border-color: var(--verde); background: rgba(46,186,114,0.03); }
.upload-zone.drag-active { border-color: var(--verde); background: rgba(46,186,114,0.06); transform: scale(1.01); }
.upload-zone i { font-size: 36px; color: #ccc; margin-bottom: 10px; display: block; }
.upload-zone p { color: #777; font-size: 14px; margin: 0 0 4px; font-weight: 500; }
.upload-zone small { color: #aaa; font-size: 12px; }
.form-actions { display: flex; gap: 12px; margin-top: 32px; padding-top: 24px; border-top: 2px solid #f0f2f5; }
.btn-save {
  padding: 13px 32px;
  background: linear-gradient(135deg, var(--verde), var(--verde-oscuro, #1a7a4a));
  color: #fff;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.25s ease;
  box-shadow: 0 4px 14px rgba(46,186,114,0.3);
  font-family: var(--font-sans);
}
.btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(46,186,114,0.4); }
.btn-save:active { transform: translateY(0); }
.btn-cancel {
  padding: 13px 28px;
  background: var(--blanco);
  color: var(--gris-oscuro);
  border: 2px solid #e8e8ef;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  transition: all 0.2s;
  font-family: var(--font-sans);
}
.btn-cancel:hover { border-color: #ccc; background: #f8f9fb; }
</style>

<div style="margin-bottom:20px;">
  <a href="<?= BASE_URL ?>/admin/propiedades.php" style="color:var(--verde);text-decoration:none;font-size:14px;">
    <i class="fa-solid fa-arrow-left"></i> Volver a Propiedades
  </a>
</div>

<div class="form-card">
  <div class="form-header">
    <div class="form-header-icon">
      <i class="fa-solid <?= $id ? 'fa-pen-to-square' : 'fa-building-circle-arrow-right' ?>"></i>
    </div>
    <div>
      <h1><?= $id ? 'Editar Propiedad' : 'Nueva Propiedad' ?></h1>
      <p><?= $id ? 'Modifica los datos de la propiedad' : 'Completa los datos para registrar una nueva propiedad' ?></p>
    </div>
  </div>

  <div id="alertMsg" style="display:none;padding:12px 16px;border-radius:var(--radio-sm);margin-bottom:20px;font-size:14px;"></div>

  <form id="propForm" enctype="multipart/form-data">
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="form-section-label"><i class="fa-solid fa-info-circle"></i> Información básica</div>
    <div class="form-grid">
      <div class="form-group full">
        <label>Título *</label>
        <input type="text" name="titulo" value="<?= htmlspecialchars($propiedad['titulo'] ?? '') ?>" required placeholder="Ej: Casa moderna en Pimentel">
      </div>
      <div class="form-group">
        <label>Tipo *</label>
        <select name="tipo" required>
          <option value="">Seleccionar...</option>
          <?php foreach (['Casa','Departamento','Terreno','Local'] as $t): ?>
            <option value="<?= $t ?>" <?= ($propiedad['tipo'] ?? '') === $t ? 'selected' : '' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Precio (S/) *</label>
        <input type="number" name="precio" value="<?= $propiedad['precio'] ?? '' ?>" required min="0" step="0.01" placeholder="0.00">
      </div>
      <div class="form-group full">
        <label>Ubicación</label>
        <input type="text" name="ubicacion" value="<?= htmlspecialchars($propiedad['ubicacion'] ?? '') ?>" placeholder="Ej: Urb. Santa Victoria, Chiclayo">
      </div>
      <div class="form-group full">
        <label>Descripción</label>
        <textarea name="descripcion" placeholder="Describe la propiedad..."><?= htmlspecialchars($propiedad['descripcion'] ?? '') ?></textarea>
      </div>
    </div>

    <div class="form-section-label"><i class="fa-solid fa-ruler-combined"></i> Características</div>
    <div class="form-grid cols3">
      <div class="form-group">
        <label>Área (m²)</label>
        <input type="number" name="area_m2" value="<?= $propiedad['area_m2'] ?? '' ?>" min="0" step="0.01" placeholder="0.00">
      </div>
      <div class="form-group">
        <label>Dormitorios</label>
        <input type="number" name="dormitorios" value="<?= $propiedad['dormitorios'] ?? '' ?>" min="0" max="20" placeholder="0">
      </div>
      <div class="form-group">
        <label>Baños</label>
        <input type="number" name="banos" value="<?= $propiedad['banos'] ?? '' ?>" min="0" max="20" placeholder="0">
      </div>
    </div>

    <div class="form-section-label"><i class="fa-solid fa-sliders"></i> Estado y asignación</div>
    <div class="form-grid">
      <div class="form-group">
        <label>Estado</label>
        <select name="estado">
          <?php foreach (['Disponible','Vendido','Reservado'] as $e): ?>
            <option value="<?= $e ?>" <?= ($propiedad['estado'] ?? 'Disponible') === $e ? 'selected' : '' ?>><?= $e ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Agente asignado</label>
        <select name="agente_id">
          <option value="">Sin asignar</option>
          <?php foreach ($agentes as $a): ?>
            <option value="<?= $a['id'] ?>" <?= ($propiedad['agente_id'] ?? '') == $a['id'] ? 'selected' : '' ?>><?= htmlspecialchars($a['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Imágenes -->
    <div style="margin-top:8px;">
      <div class="form-section-label"><i class="fa-solid fa-images"></i> Imágenes (máx. 30) — JPG, PNG, WEBP · máx. 5MB c/u</div>

      <?php if ($imagenes): ?>
      <div class="img-preview-grid" id="existingImages" style="cursor:grab;">
        <p style="font-size:11px;color:#aaa;margin:0 0 8px;grid-column:1/-1;"><i class="fa-solid fa-arrows-up-down-left-right"></i> Arrastra las imágenes para reordenarlas</p>
        <?php foreach ($imagenes as $img): ?>
        <div class="img-preview-item" id="img-<?= $img['id'] ?>" data-id="<?= $img['id'] ?>" draggable="true">
          <img src="<?= BASE_URL ?>/<?= htmlspecialchars($img['ruta']) ?>" alt="">
          <button type="button" class="remove-img" onclick="eliminarImagen(<?= $img['id'] ?>, <?= $id ?>)">
            <i class="fa-solid fa-xmark"></i>
          </button>
          <div style="position:absolute;bottom:4px;left:4px;background:rgba(0,0,0,0.5);color:white;font-size:10px;padding:2px 5px;border-radius:4px;" class="orden-badge"></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div class="upload-zone" id="uploadZone" onclick="document.getElementById('imagenesInput').click()">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        <p>Haz clic o arrastra imágenes aquí</p>
        <small>JPG, PNG, WEBP · máx. 5MB por imagen</small>
      </div>
      <input type="file" id="imagenesInput" name="imagenes[]" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">
      <div class="img-preview-grid" id="newImagesPreview"></div>
      <div id="imgError" style="color:#e74c3c;font-size:13px;margin-top:8px;display:none;"></div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn-save">
        <i class="fa-solid fa-floppy-disk"></i> <?= $id ? 'Guardar Cambios' : 'Crear Propiedad' ?>
      </button>
      <a href="<?= BASE_URL ?>/admin/propiedades.php" class="btn-cancel">Cancelar</a>
    </div>
  </form>
</div>

<script>
const MAX_SIZE = 5 * 1024 * 1024;
const ALLOWED  = ['image/jpeg', 'image/png', 'image/webp'];
let selectedFiles = [];

// ── Drag & Drop reordenamiento ─────────────────────────────
let dragSrc = null;

function initSortable() {
  const grid = document.getElementById('existingImages');
  if (!grid) return;
  grid.querySelectorAll('.img-preview-item[draggable]').forEach(item => {
    item.addEventListener('dragstart', function(e) {
      dragSrc = this;
      this.style.opacity = '0.4';
      e.dataTransfer.effectAllowed = 'move';
    });
    item.addEventListener('dragend', function() {
      this.style.opacity = '1';
      grid.querySelectorAll('.img-preview-item').forEach(i => i.classList.remove('drag-over'));
      actualizarBadges();
    });
    item.addEventListener('dragover', function(e) {
      e.preventDefault();
      e.dataTransfer.dropEffect = 'move';
      return false;
    });
    item.addEventListener('dragenter', function() {
      this.classList.add('drag-over');
    });
    item.addEventListener('dragleave', function() {
      this.classList.remove('drag-over');
    });
    item.addEventListener('drop', function(e) {
      e.stopPropagation();
      if (dragSrc !== this) {
        const allItems = [...grid.querySelectorAll('.img-preview-item[draggable]')];
        const srcIdx  = allItems.indexOf(dragSrc);
        const destIdx = allItems.indexOf(this);
        if (srcIdx < destIdx) {
          grid.insertBefore(dragSrc, this.nextSibling);
        } else {
          grid.insertBefore(dragSrc, this);
        }
        guardarOrden();
      }
      return false;
    });
  });
  actualizarBadges();
}

function actualizarBadges() {
  const grid = document.getElementById('existingImages');
  if (!grid) return;
  grid.querySelectorAll('.img-preview-item[draggable]').forEach((item, i) => {
    const badge = item.querySelector('.orden-badge');
    if (badge) badge.textContent = (i + 1);
  });
}

function guardarOrden() {
  const grid = document.getElementById('existingImages');
  if (!grid) return;
  const ids = [...grid.querySelectorAll('.img-preview-item[draggable]')].map(el => parseInt(el.dataset.id));
  fetch('<?= BASE_URL ?>/api/propiedades.php?action=reorder_images', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ propiedad_id: <?= $id ?: 0 ?>, orden: ids })
  }).catch(() => {});
}

document.addEventListener('DOMContentLoaded', initSortable);

document.getElementById('imagenesInput').addEventListener('change', function(e) {
  const errEl = document.getElementById('imgError');
  errEl.style.display = 'none';
  const preview = document.getElementById('newImagesPreview');
  const existing = document.querySelectorAll('#existingImages .img-preview-item').length;
  const maxNew = 30 - existing;

  Array.from(e.target.files).forEach(file => {
    if (selectedFiles.length >= maxNew) { errEl.textContent = `Máximo ${maxNew} imágenes nuevas permitidas.`; errEl.style.display = 'block'; return; }
    if (!ALLOWED.includes(file.type)) { errEl.textContent = 'Solo se permiten JPG, PNG o WEBP.'; errEl.style.display = 'block'; return; }
    if (file.size > MAX_SIZE) { errEl.textContent = 'Una imagen supera el límite de 5MB.'; errEl.style.display = 'block'; return; }
    selectedFiles.push(file);
    const reader = new FileReader();
    reader.onload = ev => {
      const div = document.createElement('div');
      div.className = 'img-preview-item';
      div.innerHTML = `<img src="${ev.target.result}" alt=""><button type="button" class="remove-img" onclick="removeNewImg(${selectedFiles.length - 1}, this.parentElement)"><i class="fa-solid fa-xmark"></i></button>`;
      preview.appendChild(div);
    };
    reader.readAsDataURL(file);
  });
});

function removeNewImg(idx, el) {
  selectedFiles.splice(idx, 1);
  el.remove();
}

function eliminarImagen(imgId, propId) {
  if (!confirm('¿Eliminar esta imagen?')) return;
  fetch(`<?= BASE_URL ?>/api/propiedades.php?action=delete_image&img_id=${imgId}&propiedad_id=${propId}`, { method: 'DELETE' })
    .then(r => r.json())
    .then(d => {
      if (d.success) document.getElementById('img-' + imgId)?.remove();
      else alert('Error al eliminar imagen');
    });
}

document.getElementById('propForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const btn = this.querySelector('.btn-save');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';

  const isEdit = <?= $id ? 'true' : 'false' ?>;
  const url = '<?= BASE_URL ?>/api/propiedades.php';
  const alertEl = document.getElementById('alertMsg');

  try {
    // 1. Guardar datos de la propiedad sin imágenes
    const formData = new FormData(this);
    // Quitar imágenes del formData principal
    formData.delete('imagenes[]');
    if (isEdit) formData.append('_method', 'PUT');

    const res = await fetch(url, { method: 'POST', body: formData });
    const d = await res.json();

    if (!d.success) {
      alertEl.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:12px 16px;border-radius:var(--radio-sm);margin-bottom:20px;font-size:14px;';
      alertEl.textContent = d.error || 'Error al guardar';
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <?= $id ? 'Guardar Cambios' : 'Crear Propiedad' ?>';
      return;
    }

    const propId = isEdit ? <?= $id ?: 0 ?> : d.data.id;

    // 2. Subir imágenes de a una
    if (selectedFiles.length > 0) {
      alertEl.style.cssText = 'display:block;background:rgba(52,152,219,0.1);color:#2980b9;border:1px solid rgba(52,152,219,0.3);padding:12px 16px;border-radius:var(--radio-sm);margin-bottom:20px;font-size:14px;';
      for (let i = 0; i < selectedFiles.length; i++) {
        alertEl.textContent = `Subiendo imagen ${i+1} de ${selectedFiles.length}...`;
        const fd = new FormData();
        fd.append('_method', 'PUT');
        fd.append('id', propId);
        fd.append('imagenes[]', selectedFiles[i]);
        await fetch(url, { method: 'POST', body: fd });
      }
    }

    alertEl.style.cssText = 'display:block;background:rgba(46,186,114,0.1);color:#1a7a4a;border:1px solid rgba(46,186,114,0.3);padding:12px 16px;border-radius:var(--radio-sm);margin-bottom:20px;font-size:14px;';
    alertEl.textContent = isEdit ? 'Propiedad actualizada correctamente.' : 'Propiedad creada correctamente.';
    setTimeout(() => window.location.href = '<?= BASE_URL ?>/admin/propiedades.php', 1200);

  } catch(err) {
    alertEl.style.cssText = 'display:block;background:rgba(231,76,60,0.1);color:#c0392b;border:1px solid rgba(231,76,60,0.3);padding:12px 16px;border-radius:var(--radio-sm);margin-bottom:20px;font-size:14px;';
    alertEl.textContent = 'Error de conexión: ' + err.message;
  }

  btn.disabled = false;
  btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> <?= $id ? 'Guardar Cambios' : 'Crear Propiedad' ?>';
});

// Drag & drop en upload zone
const zone = document.getElementById('uploadZone');
zone.addEventListener('dragover', e => { e.preventDefault(); zone.style.borderColor = 'var(--verde)'; });
zone.addEventListener('dragleave', () => { zone.style.borderColor = ''; });
zone.addEventListener('drop', e => {
  e.preventDefault();
  zone.style.borderColor = '';
  const dt = new DataTransfer();
  Array.from(e.dataTransfer.files).forEach(f => dt.items.add(f));
  document.getElementById('imagenesInput').files = dt.files;
  document.getElementById('imagenesInput').dispatchEvent(new Event('change'));
});
</script>

</main></div></div>
</body></html>

