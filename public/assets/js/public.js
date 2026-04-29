/**
 * public.js — Lógica del sitio público
 * T&F Inmobiliaria · SISINMOBILIARIA
 */

'use strict';

const BASE_URL = window.BASE_URL || '';

/* ── Navbar hamburguesa ───────────────────────────────────── */
(function initNavbar() {
    const hamburger = document.getElementById('pubHamburger');
    const mobileMenu = document.getElementById('pubNavMobile');
    if (!hamburger || !mobileMenu) return;

    hamburger.addEventListener('click', function () {
        const isOpen = mobileMenu.classList.contains('open');
        mobileMenu.classList.toggle('open', !isOpen);
        hamburger.classList.toggle('open', !isOpen);
        hamburger.setAttribute('aria-expanded', String(!isOpen));
    });

    // Cerrar al hacer clic en un enlace
    mobileMenu.querySelectorAll('a').forEach(function (link) {
        link.addEventListener('click', function () {
            mobileMenu.classList.remove('open');
            hamburger.classList.remove('open');
            hamburger.setAttribute('aria-expanded', 'false');
        });
    });

    // Cerrar al hacer clic fuera
    document.addEventListener('click', function (e) {
        if (!hamburger.contains(e.target) && !mobileMenu.contains(e.target)) {
            mobileMenu.classList.remove('open');
            hamburger.classList.remove('open');
        }
    });
})();

/* ── Smooth scroll para anclas ────────────────────────────── */
(function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
        anchor.addEventListener('click', function (e) {
            const href = anchor.getAttribute('href');
            if (href === '#') return;
            const target = document.querySelector(href);
            if (!target) return;
            e.preventDefault();
            const offset = 80; // altura del navbar
            const top = target.getBoundingClientRect().top + window.pageYOffset - offset;
            window.scrollTo({ top: top, behavior: 'smooth' });
        });
    });
})();

/* ── Lightbox para galerías ───────────────────────────────── */
var lightbox = (function () {
    var overlay, imgEl, counterEl, images, currentIndex;

    function create() {
        if (document.getElementById('lightboxOverlay')) return;

        overlay = document.createElement('div');
        overlay.className = 'lightbox-overlay hidden';
        overlay.id = 'lightboxOverlay';
        overlay.innerHTML =
            '<div class="lightbox-container">' +
            '<button class="lightbox-nav prev" id="lbPrev" aria-label="Anterior">' +
            '<i class="fa-solid fa-chevron-left"></i>' +
            '</button>' +
            '<img class="lightbox-img" id="lbImg" src="" alt="Imagen de propiedad">' +
            '<button class="lightbox-nav next" id="lbNext" aria-label="Siguiente">' +
            '<i class="fa-solid fa-chevron-right"></i>' +
            '</button>' +
            '</div>' +
            '<button class="lightbox-close" id="lbClose" aria-label="Cerrar">' +
            '<i class="fa-solid fa-xmark"></i>' +
            '</button>' +
            '<div class="lightbox-counter" id="lbCounter"></div>';

        document.body.appendChild(overlay);

        imgEl = document.getElementById('lbImg');
        counterEl = document.getElementById('lbCounter');

        document.getElementById('lbClose').addEventListener('click', close);
        document.getElementById('lbPrev').addEventListener('click', prev);
        document.getElementById('lbNext').addEventListener('click', next);

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) close();
        });

        document.addEventListener('keydown', function (e) {
            if (overlay.classList.contains('hidden')) return;
            if (e.key === 'Escape') close();
            if (e.key === 'ArrowLeft') prev();
            if (e.key === 'ArrowRight') next();
        });
    }

    function open(imgs, index) {
        create();
        images = imgs;
        currentIndex = index || 0;
        show();
        overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function close() {
        if (!overlay) return;
        overlay.classList.add('hidden');
        document.body.style.overflow = '';
    }

    function show() {
        if (!images || images.length === 0) return;
        imgEl.src = images[currentIndex];
        imgEl.alt = 'Imagen ' + (currentIndex + 1);
        counterEl.textContent = (currentIndex + 1) + ' / ' + images.length;

        var prevBtn = document.getElementById('lbPrev');
        var nextBtn = document.getElementById('lbNext');
        if (prevBtn) prevBtn.style.visibility = images.length > 1 ? 'visible' : 'hidden';
        if (nextBtn) nextBtn.style.visibility = images.length > 1 ? 'visible' : 'hidden';
    }

    function prev() {
        if (!images) return;
        currentIndex = (currentIndex - 1 + images.length) % images.length;
        show();
    }

    function next() {
        if (!images) return;
        currentIndex = (currentIndex + 1) % images.length;
        show();
    }

    return { open: open, close: close };
})();

/**
 * Inicializa el lightbox en todos los elementos con data-gallery.
 * Uso: <img data-gallery="nombre-galeria" data-src="url" ...>
 */
function initGallery() {
    var galleries = {};

    document.querySelectorAll('[data-gallery]').forEach(function (el) {
        var name = el.dataset.gallery;
        var src = el.dataset.src || el.src || el.href;
        if (!src) return;
        if (!galleries[name]) galleries[name] = [];
        var index = galleries[name].length;
        galleries[name].push(src);

        el.style.cursor = 'pointer';
        el.addEventListener('click', function (e) {
            e.preventDefault();
            lightbox.open(galleries[name], index);
        });
    });
}

/* ── Verificar disponibilidad de citas (AJAX) ─────────────── */
/**
 * Verifica si una fecha tiene disponibilidad para citas.
 * @param {string}   fecha    Fecha en formato YYYY-MM-DD
 * @param {Function} callback function(disponible, citasActuales)
 */
function verificarDisponibilidad(fecha, callback) {
    if (!fecha) {
        callback(false, 0);
        return;
    }

    fetch(BASE_URL + '/api/citas.php?action=disponibilidad&fecha=' + encodeURIComponent(fecha), {
        credentials: 'same-origin'
    })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.json();
        })
        .then(function (data) {
            if (data.success) {
                var count = parseInt(data.data.citas_activas || 0, 10);
                callback(count < 3, count);
            } else {
                callback(false, 0);
            }
        })
        .catch(function () {
            callback(true, 0); // En caso de error, permitir continuar
        });
}

/* ── Datepicker simple ────────────────────────────────────── */
/**
 * Configura un input[type=date] para deshabilitar domingos y fechas pasadas.
 * @param {string|HTMLElement} selector  ID o elemento del input
 * @param {Function}           onChange  Callback opcional cuando cambia la fecha
 */
function initDatepicker(selector, onChange) {
    var input = typeof selector === 'string'
        ? document.getElementById(selector) || document.querySelector(selector)
        : selector;

    if (!input) return;

    // Fecha mínima: mañana
    var tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    input.min = formatDateISO(tomorrow);

    // Deshabilitar domingos y fechas pasadas al cambiar
    input.addEventListener('change', function () {
        var selected = new Date(input.value + 'T00:00:00');
        var dayOfWeek = selected.getDay(); // 0 = domingo

        if (dayOfWeek === 0) {
            showFieldError(input, 'Los domingos no están disponibles. Por favor elige otro día.');
            input.value = '';
            return;
        }

        var today = new Date();
        today.setHours(0, 0, 0, 0);
        if (selected <= today) {
            showFieldError(input, 'La fecha debe ser posterior a hoy.');
            input.value = '';
            return;
        }

        clearFieldError(input);

        // Verificar disponibilidad vía AJAX
        var disponibilidadMsg = input.closest('.form-field')
            ? input.closest('.form-field').querySelector('.disponibilidad-msg')
            : null;

        verificarDisponibilidad(input.value, function (disponible, count) {
            if (!disponible) {
                showFieldError(input, 'Esta fecha ya tiene el máximo de citas (3). Por favor elige otra fecha.');
                input.value = '';
            } else {
                if (disponibilidadMsg) {
                    disponibilidadMsg.textContent = 'Disponible (' + (3 - count) + ' cupos restantes)';
                    disponibilidadMsg.style.color = '#1a7a4a';
                }
                if (typeof onChange === 'function') onChange(input.value);
            }
        });
    });

    // Bloquear domingos en el atributo (no todos los browsers lo soportan)
    // Se maneja principalmente en el evento change
}

/**
 * Formatea una fecha como YYYY-MM-DD.
 * @param  {Date}   date
 * @return {string}
 */
function formatDateISO(date) {
    var y = date.getFullYear();
    var m = String(date.getMonth() + 1).padStart(2, '0');
    var d = String(date.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + d;
}

/**
 * Muestra un mensaje de error en un campo de formulario.
 */
function showFieldError(input, message) {
    clearFieldError(input);
    var field = input.closest('.form-field');
    if (!field) return;
    var err = document.createElement('div');
    err.className = 'form-error';
    err.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + message;
    field.appendChild(err);
    input.style.borderColor = '#c0392b';
}

/**
 * Limpia el mensaje de error de un campo.
 */
function clearFieldError(input) {
    var field = input.closest('.form-field');
    if (!field) return;
    var err = field.querySelector('.form-error');
    if (err) err.remove();
    input.style.borderColor = '';
}

/* ── Formulario de citas público ──────────────────────────── */
(function initCitaForm() {
    var form = document.getElementById('citaForm');
    if (!form) return;

    // Inicializar datepicker en el campo de fecha
    var fechaInput = form.querySelector('input[type="date"], #fecha_cita, [name="fecha"]');
    if (fechaInput) initDatepicker(fechaInput);

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var submitBtn = form.querySelector('[type="submit"]');
        var originalText = submitBtn ? submitBtn.innerHTML : '';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner"></span> Enviando...';
        }

        var formData = new FormData(form);

        fetch(form.action || (BASE_URL + '/api/citas.php'), {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    // Mostrar confirmación
                    var confirm = document.getElementById('citaConfirm');
                    if (confirm) {
                        var refEl = confirm.querySelector('.cita-ref');
                        if (refEl && data.data && data.data.numero_referencia) {
                            refEl.textContent = data.data.numero_referencia;
                        }
                        form.style.display = 'none';
                        confirm.style.display = 'block';
                    } else {
                        showPublicAlert('¡Cita agendada! Revisa tu correo para la confirmación.', 'success');
                        form.reset();
                    }
                } else {
                    showPublicAlert(data.error || 'Error al agendar la cita. Intenta nuevamente.', 'error');
                }
            })
            .catch(function () {
                showPublicAlert('Error de conexión. Por favor intenta nuevamente.', 'error');
            })
            .finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            });
    });
})();

/* ── Formulario de tasación público ───────────────────────── */
(function initTasacionForm() {
    var form = document.getElementById('tasacionForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var submitBtn = form.querySelector('[type="submit"]');
        var originalText = submitBtn ? submitBtn.innerHTML : '';

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner"></span> Enviando...';
        }

        var formData = new FormData(form);

        fetch(form.action || (BASE_URL + '/api/tasaciones.php'), {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    showPublicAlert('¡Solicitud enviada! Te contactaremos en un plazo máximo de 48 horas hábiles.', 'success');
                    form.reset();
                } else {
                    showPublicAlert(data.error || 'Error al enviar la solicitud.', 'error');
                }
            })
            .catch(function () {
                showPublicAlert('Error de conexión. Por favor intenta nuevamente.', 'error');
            })
            .finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            });
    });
})();

/* ── Alerta pública ───────────────────────────────────────── */
/**
 * Muestra un mensaje de alerta en el sitio público.
 * @param {string} message
 * @param {string} type 'success' | 'error' | 'warning'
 */
function showPublicAlert(message, type) {
    var existing = document.getElementById('pubAlert');
    if (existing) existing.remove();

    var colors = {
        success: { bg: '#e8f5ee', border: '#1a7a4a', color: '#0f5233', icon: 'fa-circle-check' },
        error: { bg: '#fef0f0', border: '#c0392b', color: '#c0392b', icon: 'fa-circle-xmark' },
        warning: { bg: '#fef5e0', border: '#e67e22', color: '#c8800a', icon: 'fa-triangle-exclamation' }
    };

    var c = colors[type] || colors.success;
    var alert = document.createElement('div');
    alert.id = 'pubAlert';
    alert.style.cssText =
        'background:' + c.bg + ';border:1px solid ' + c.border + ';color:' + c.color + ';' +
        'padding:14px 18px;border-radius:10px;margin-bottom:20px;' +
        'display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;';
    alert.innerHTML = '<i class="fa-solid ' + c.icon + '"></i><span>' + message + '</span>';

    // Insertar antes del formulario o al inicio del contenedor
    var form = document.querySelector('.pub-form-body form, #citaForm, #tasacionForm, #contactoForm');
    if (form) {
        form.parentNode.insertBefore(alert, form);
    } else {
        var main = document.querySelector('main, .pub-form-body');
        if (main) main.prepend(alert);
    }

    // Auto-eliminar después de 6s
    setTimeout(function () {
        if (alert.parentNode) alert.remove();
    }, 6000);

    // Scroll hacia el mensaje
    alert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

/* ── Inicialización ───────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
    initGallery();

    // Marcar enlace activo en navbar
    var currentPath = window.location.pathname;
    document.querySelectorAll('.pub-nav-links a, .pub-nav-mobile a').forEach(function (link) {
        if (link.getAttribute('href') && currentPath.endsWith(link.getAttribute('href'))) {
            link.classList.add('active');
        }
    });
});
