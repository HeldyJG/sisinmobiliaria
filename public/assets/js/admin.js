/**
 * admin.js — Lógica del panel admin
 * T&F Inmobiliaria · SISINMOBILIARIA
 */

'use strict';

var BASE_URL = window.BASE_URL || '';

/* ══════════════════════════════════════════════════════════
   SIDEBAR
══════════════════════════════════════════════════════════ */

function toggleSidebar() {
    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('sidebarOverlay');
    var hamburger = document.getElementById('hamburgerBtn');
    if (!sidebar) return;
    var isOpen = sidebar.classList.contains('open');
    sidebar.classList.toggle('open', !isOpen);
    if (overlay) overlay.classList.toggle('open', !isOpen);
    if (hamburger) hamburger.classList.toggle('open', !isOpen);
    document.body.style.overflow = isOpen ? '' : 'hidden';
}

/* ══════════════════════════════════════════════════════════
   HELPERS
══════════════════════════════════════════════════════════ */

function escapeHtml(str) {
    if (typeof str !== 'string') return String(str || '');
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function escapeAttr(str) {
    if (typeof str !== 'string') return String(str || '');
    return str.replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function formatRelativeTime(dateStr) {
    var date = new Date(dateStr);
    var now = new Date();
    var diff = Math.floor((now - date) / 1000);
    if (diff < 60) return 'Hace un momento';
    if (diff < 3600) return 'Hace ' + Math.floor(diff / 60) + ' min';
    if (diff < 86400) return 'Hace ' + Math.floor(diff / 3600) + ' h';
    if (diff < 604800) return 'Hace ' + Math.floor(diff / 86400) + ' días';
    return date.toLocaleDateString('es-PE', { day: '2-digit', month: 'short' });
}

function formatPrice(number) {
    var num = parseFloat(number);
    if (isNaN(num)) return 'S/ 0.00';
    return 'S/ ' + num.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

/* ══════════════════════════════════════════════════════════
   NOTIFICACIONES — LISTA (campanita)
══════════════════════════════════════════════════════════ */

var TIPO_CONFIG = {
    cita: { icon: 'fa-calendar-check', color: '#3498db', bg: '#e8f0fe', label: 'Cita' },
    lead: { icon: 'fa-users', color: '#1a7a4a', bg: '#e8f5ee', label: 'Lead' },
    tasacion: { icon: 'fa-scale-balanced', color: '#e67e22', bg: '#fef5e0', label: 'Tasación' },
    cliente: { icon: 'fa-id-card', color: '#9b59b6', bg: '#f0e8ff', label: 'Cliente' },
    mensaje: { icon: 'fa-envelope', color: '#c9a227', bg: '#fef5e0', label: 'Mensaje' },
    sistema: { icon: 'fa-bell', color: '#888', bg: '#f0f0f5', label: 'Sistema' }
};

function loadNotifications() {
    fetch(BASE_URL + '/api/notificaciones.php?action=list', { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (!data.success) return;

            var notifs = data.data || [];
            var unread = notifs.filter(function (n) { return !parseInt(n.leido); }).length;

            /* badge */
            var badge = document.getElementById('notifBadge');
            if (badge) {
                badge.textContent = unread > 9 ? '9+' : unread;
                badge.classList.toggle('hidden', unread === 0);
            }

            var list = document.getElementById('notifList');
            if (!list) return;

            if (notifs.length === 0) {
                list.innerHTML = '<div class="notif-empty"><i class="fa-regular fa-bell-slash"></i><br>Sin notificaciones</div>';
                return;
            }

            list.innerHTML = notifs.map(function (n) {
                var isUnread = !parseInt(n.leido);
                var tipo = n.tipo || 'sistema';
                var tc = TIPO_CONFIG[tipo] || TIPO_CONFIG.sistema;
                var fecha = n.fecha ? formatRelativeTime(n.fecha) : '';
                var hasEmail = n.email_remitente && n.email_remitente.trim();

                return '<div class="notif-item' + (isUnread ? ' unread' : '') + '" ' +
                    'data-id="' + n.id + '" ' +
                    'data-mensaje="' + escapeAttr(n.mensaje || '') + '" ' +
                    'data-detalle="' + escapeAttr(n.detalle || '') + '" ' +
                    'data-email="' + escapeAttr(n.email_remitente || '') + '" ' +
                    'data-nombre="' + escapeAttr(n.nombre_remitente || '') + '" ' +
                    'data-tipo="' + escapeAttr(tipo) + '" ' +
                    'data-fecha="' + escapeAttr(n.fecha || '') + '" ' +
                    'data-leido="' + n.leido + '" ' +
                    'data-refid="' + (n.referencia_id || '') + '" ' +
                    'style="cursor:pointer;" onclick="abrirNotifModal(this)">' +

                    /* icono tipo */
                    '<div style="width:34px;height:34px;border-radius:9px;flex-shrink:0;' +
                    'background:' + tc.bg + ';display:flex;align-items:center;justify-content:center;">' +
                    '<i class="fa-solid ' + tc.icon + '" style="color:' + tc.color + ';font-size:13px;"></i>' +
                    '</div>' +

                    /* texto */
                    '<div style="flex:1;min-width:0;">' +
                    '<p style="font-size:13px;color:#1c1c1e;line-height:1.4;margin:0;' +
                    (isUnread ? 'font-weight:600;' : '') + '">' +
                    escapeHtml(n.mensaje) +
                    '</p>' +
                    (hasEmail
                        ? '<span style="font-size:11px;color:#1a7a4a;display:block;margin-top:2px;">' +
                        escapeHtml(n.email_remitente) + '</span>'
                        : '') +
                    '<span style="font-size:11px;color:#aaa;display:block;margin-top:2px;">' + fecha + '</span>' +
                    '</div>' +

                    /* acciones rápidas */
                    '<div style="display:flex;flex-direction:column;gap:3px;flex-shrink:0;margin-left:6px;">' +
                    (isUnread
                        ? '<button onclick="event.stopPropagation();markNotifRead(' + n.id + ',this)" ' +
                        'title="Marcar leída" style="background:#e8f5ee;border:none;border-radius:6px;' +
                        'padding:4px 7px;cursor:pointer;color:#1a7a4a;font-size:11px;">' +
                        '<i class="fa-solid fa-check"></i></button>'
                        : '') +
                    '<button onclick="event.stopPropagation();deleteNotif(' + n.id + ',this)" ' +
                    'title="Eliminar" style="background:#fef0f0;border:none;border-radius:6px;' +
                    'padding:4px 7px;cursor:pointer;color:#c0392b;font-size:11px;">' +
                    '<i class="fa-solid fa-xmark"></i></button>' +
                    '</div>' +
                    '</div>';
            }).join('');
        })
        .catch(function () { });
}

/* ══════════════════════════════════════════════════════════
   NOTIFICACIONES — MODAL DETALLE + RESPUESTA
══════════════════════════════════════════════════════════ */

var _notifModalId = null;

function abrirNotifModal(el) {
    _notifModalId = parseInt(el.dataset.id);

    var mensaje = el.dataset.mensaje || '';
    var detalle = el.dataset.detalle || '';
    var email = el.dataset.email || '';
    var nombre = el.dataset.nombre || '';
    var tipo = el.dataset.tipo || 'sistema';
    var fecha = el.dataset.fecha || '';
    var leido = parseInt(el.dataset.leido);
    var refid = el.dataset.refid || '';

    // Guardar refid para usarlo al responder
    window._notifRefId = refid ? parseInt(refid) : null;

    var tc = TIPO_CONFIG[tipo] || TIPO_CONFIG.sistema;

    /* icono */
    var iconEl = document.getElementById('notifModalIcon');
    if (iconEl) {
        iconEl.style.background = tc.bg;
        iconEl.innerHTML = '<i class="fa-solid ' + tc.icon + '" style="color:' + tc.color + ';font-size:16px;"></i>';
    }

    /* tipo y fecha */
    var tipoEl = document.getElementById('notifModalTipo');
    if (tipoEl) tipoEl.textContent = tc.label;

    var fechaEl = document.getElementById('notifModalFecha');
    if (fechaEl) fechaEl.textContent = fecha ? formatRelativeTime(fecha) : '';

    /* mensaje */
    var msgEl = document.getElementById('notifModalMensaje');
    if (msgEl) msgEl.textContent = mensaje;

    /* detalle — si es tipo mensaje, mostrar como burbuja de chat */
    var detEl = document.getElementById('notifModalDetalle');
    if (detEl) {
        if (detalle) {
            if (tipo === 'mensaje') {
                detEl.style.cssText = 'display:block;background:#fef5e0;border-radius:12px;padding:16px 18px;margin-bottom:16px;font-size:14px;color:#1c1c1e;line-height:1.7;border-left:4px solid #c9a227;white-space:pre-wrap;';
                detEl.innerHTML = '<div style="font-size:11px;font-weight:700;color:#c9a227;margin-bottom:6px;text-transform:uppercase;letter-spacing:0.5px;"><i class="fa-solid fa-envelope" style="margin-right:4px;"></i>Mensaje del cliente</div>' + escapeHtml(detalle);
            } else {
                detEl.style.cssText = 'display:block;background:#f8f9fb;border-radius:10px;padding:14px 16px;margin-bottom:16px;font-size:13px;color:#4a4a52;line-height:1.8;white-space:pre-line;border:1px solid #eee;';
                detEl.textContent = detalle;
            }
        } else {
            detEl.style.display = 'none';
        }
    }

    /* remitente */
    var remEl = document.getElementById('notifModalRemitente');
    if (remEl) {
        if (email) {
            remEl.style.display = 'flex';
            var av = document.getElementById('notifModalAvatar');
            if (av) av.textContent = (nombre || email).charAt(0).toUpperCase();
            var nm = document.getElementById('notifModalNombreRem');
            if (nm) nm.textContent = nombre || 'Cliente';
            var em = document.getElementById('notifModalEmailRem');
            if (em) em.textContent = email;
        } else {
            remEl.style.display = 'none';
        }
    }

    /* sección respuesta */
    var respEl = document.getElementById('notifModalRespuesta');
    if (respEl) {
        if (email) {
            respEl.style.display = 'block';
            var para = document.getElementById('respPara');
            if (para) para.value = email;
            var asunto = document.getElementById('respAsunto');
            if (asunto) {
                asunto.value = tipo === 'mensaje'
                    ? 'Respuesta de tu asesor — T&F Inmobiliaria'
                    : 'Re: ' + mensaje.substring(0, 60);
            }
            var cuerpo = document.getElementById('respCuerpo');
            if (cuerpo) cuerpo.value = '';
            var alertEl = document.getElementById('respAlert');
            if (alertEl) alertEl.style.display = 'none';
        } else {
            respEl.style.display = 'none';
        }
    }

    /* botón marcar leída */
    var btnLeida = document.getElementById('btnMarcarLeida');
    if (btnLeida) btnLeida.style.display = leido ? 'none' : 'flex';

    /* mostrar modal */
    var modal = document.getElementById('notifModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    /* cerrar panel campanita */
    var panel = document.getElementById('notifPanel');
    if (panel) panel.classList.remove('open');
}

function cerrarNotifModal() {
    var modal = document.getElementById('notifModal');
    if (modal) modal.style.display = 'none';
    document.body.style.overflow = '';
    _notifModalId = null;
}

function marcarLeidaDesdeModal() {
    if (!_notifModalId) return;
    fetch(BASE_URL + '/api/notificaciones.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ id: _notifModalId })
    })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) {
                var btn = document.getElementById('btnMarcarLeida');
                if (btn) btn.style.display = 'none';
                loadNotifications();
            }
        })
        .catch(function () { });
}

function eliminarDesdeModal() {
    if (!_notifModalId) return;
    fetch(BASE_URL + '/api/notificaciones.php?id=' + _notifModalId, {
        method: 'DELETE',
        credentials: 'same-origin'
    })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) {
                cerrarNotifModal();
                loadNotifications();
            }
        })
        .catch(function () { });
}

function enviarRespuesta() {
    if (!_notifModalId) return;

    var para = (document.getElementById('respPara') || {}).value || '';
    var asunto = (document.getElementById('respAsunto') || {}).value || '';
    var cuerpo = (document.getElementById('respCuerpo') || {}).value || '';
    var alertEl = document.getElementById('respAlert');
    var btn = document.getElementById('btnEnviarResp');

    if (!cuerpo.trim()) {
        _showRespAlert('Escribe un mensaje antes de enviar.', 'error');
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span style="display:inline-block;width:16px;height:16px;border:2px solid rgba(255,255,255,0.4);border-top-color:white;border-radius:50%;animation:spin .7s linear infinite;vertical-align:middle;"></span> Enviando...';
    }

    fetch(BASE_URL + '/api/notificaciones.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
            notif_id: _notifModalId,
            para: para,
            asunto: asunto,
            cuerpo: cuerpo,
            cliente_id: window._notifRefId || null
        })
    })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) {
                _showRespAlert('Correo enviado correctamente a ' + escapeHtml(para), 'success');
                var cuerpoEl = document.getElementById('respCuerpo');
                if (cuerpoEl) cuerpoEl.value = '';
                loadNotifications();
            } else {
                _showRespAlert(d.error || 'Error al enviar el correo.', 'error');
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar respuesta';
            }
        })
        .catch(function () {
            _showRespAlert('Error de conexión. Intenta nuevamente.', 'error');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Enviar respuesta';
            }
        });
}

function _showRespAlert(msg, type) {
    var el = document.getElementById('respAlert');
    if (!el) return;
    var styles = {
        success: 'background:#e8f5ee;color:#1a7a4a;border:1px solid #b8e0c8;',
        error: 'background:#fef0f0;color:#c0392b;border:1px solid #fcd;'
    };
    el.style.cssText = 'display:block;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:10px;' + (styles[type] || styles.error);
    el.innerHTML = (type === 'success'
        ? '<i class="fa-solid fa-circle-check"></i> '
        : '<i class="fa-solid fa-circle-exclamation"></i> ') + msg;
}

/* ── Acciones rápidas desde la lista ─────────────────────── */

function markNotifRead(id, btn) {
    fetch(BASE_URL + '/api/notificaciones.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ id: id })
    })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) {
                var item = btn.closest('.notif-item');
                if (item) {
                    item.classList.remove('unread');
                    item.dataset.leido = '1';
                    btn.remove();
                }
                loadNotifications();
            }
        })
        .catch(function () { });
}

function deleteNotif(id, btn) {
    fetch(BASE_URL + '/api/notificaciones.php?id=' + id, {
        method: 'DELETE',
        credentials: 'same-origin'
    })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.success) {
                var item = btn.closest('.notif-item');
                if (item) {
                    item.style.opacity = '0';
                    item.style.transition = 'opacity 0.2s';
                    setTimeout(function () { item.remove(); loadNotifications(); }, 200);
                }
            }
        })
        .catch(function () { });
}

/* Polling cada 30s */
setInterval(loadNotifications, 30000);

/* Cerrar modal con Escape o clic fuera */
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') cerrarNotifModal();
});
document.addEventListener('click', function (e) {
    var modal = document.getElementById('notifModal');
    if (modal && e.target === modal) cerrarNotifModal();
});

/* ══════════════════════════════════════════════════════════
   TOAST
══════════════════════════════════════════════════════════ */

function showToast(message, type, duration) {
    type = type || 'success';
    duration = duration || 3500;

    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        container.id = 'toastContainer';
        document.body.appendChild(container);
    }

    var icons = { success: 'fa-circle-check', error: 'fa-circle-xmark', warning: 'fa-triangle-exclamation' };
    var toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    toast.innerHTML = '<i class="fa-solid ' + (icons[type] || icons.success) + '"></i><span>' + escapeHtml(message) + '</span>';
    container.appendChild(toast);

    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(20px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(function () { toast.remove(); }, 300);
    }, duration);
}

/* ══════════════════════════════════════════════════════════
   CONFIRM DELETE
══════════════════════════════════════════════════════════ */

function confirmDelete(message, callback) {
    var existing = document.getElementById('confirmDeleteModal');
    if (existing) existing.remove();

    var overlay = document.createElement('div');
    overlay.className = 'modal-overlay';
    overlay.id = 'confirmDeleteModal';
    overlay.innerHTML =
        '<div class="modal" style="max-width:420px;">' +
        '<div class="modal-header">' +
        '<h3><i class="fa-solid fa-triangle-exclamation" style="color:#e74c3c;margin-right:8px;"></i>Confirmar eliminación</h3>' +
        '<button class="modal-close" onclick="document.getElementById(\'confirmDeleteModal\').remove()">' +
        '<i class="fa-solid fa-xmark"></i></button>' +
        '</div>' +
        '<div class="modal-body"><p style="font-size:15px;color:#4a4a52;line-height:1.6;">' + escapeHtml(message) + '</p></div>' +
        '<div class="modal-footer">' +
        '<button class="btn btn-secondary" onclick="document.getElementById(\'confirmDeleteModal\').remove()">Cancelar</button>' +
        '<button class="btn btn-danger" id="confirmDeleteBtn"><i class="fa-solid fa-trash"></i> Eliminar</button>' +
        '</div></div>';

    document.body.appendChild(overlay);

    document.getElementById('confirmDeleteBtn').addEventListener('click', function () {
        overlay.remove();
        if (typeof callback === 'function') callback();
    });
    overlay.addEventListener('click', function (e) {
        if (e.target === overlay) overlay.remove();
    });
}

/* ══════════════════════════════════════════════════════════
   KANBAN CRM
══════════════════════════════════════════════════════════ */

function initKanban() {
    var cards = document.querySelectorAll('[draggable="true"][data-lead-id]');
    var columns = document.querySelectorAll('[data-etapa]');

    cards.forEach(function (card) {
        card.addEventListener('dragstart', function (e) {
            e.dataTransfer.setData('text/plain', card.dataset.leadId);
            card.classList.add('dragging');
        });
        card.addEventListener('dragend', function () {
            card.classList.remove('dragging');
        });
    });

    columns.forEach(function (col) {
        col.addEventListener('dragover', function (e) { e.preventDefault(); col.classList.add('drag-over'); });
        col.addEventListener('dragleave', function () { col.classList.remove('drag-over'); });
        col.addEventListener('drop', function (e) {
            e.preventDefault();
            col.classList.remove('drag-over');
            var leadId = e.dataTransfer.getData('text/plain');
            var etapa = col.dataset.etapa;
            if (leadId && etapa) moverLead(leadId, etapa);
        });
    });
}

function moverLead(leadId, nuevaEtapa) {
    fetch(BASE_URL + '/api/leads.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ id: leadId, etapa: nuevaEtapa })
    })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success) {
                showToast('Lead movido a "' + nuevaEtapa + '"', 'success');
            } else {
                showToast(data.error || 'Error al mover el lead', 'error');
            }
        })
        .catch(function () { showToast('Error de conexión', 'error'); });
}

/* ══════════════════════════════════════════════════════════
   INIT
══════════════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', function () {
    loadNotifications();
    if (document.querySelector('[data-etapa]')) initKanban();
});
