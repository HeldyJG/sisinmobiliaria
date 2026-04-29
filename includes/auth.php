<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('require_auth')):

/**
 * Verifica que el usuario esté autenticado y tenga el rol requerido.
 * Roles válidos: 'gerente', 'asesor'
 * Si no cumple, redirige al login.
 */
function require_auth(array $roles = []): void {
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
    if (!empty($roles) && !in_array($_SESSION['rol'] ?? '', $roles, true)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;text-align:center;padding:60px;">
            <h2 style="color:#c0392b;">Acceso denegado</h2>
            <p>No tienes permisos para ver esta sección.</p>
            <a href="' . BASE_URL . '/admin/index.php" style="color:#1a7a4a;">Volver al panel</a>
        </div>');
    }
}

/**
 * Verifica que haya sesión de cliente del portal.
 */
function require_cliente_auth(): void {
    if (!isset($_SESSION['cliente_id'])) {
        header('Location: ' . BASE_URL . '/portal/login.php');
        exit;
    }
}

/**
 * Retorna los datos del usuario autenticado (gerente/asesor) o null.
 */
function get_auth_user(): ?array {
    if (!isset($_SESSION['usuario_id'])) return null;
    return [
        'id'     => $_SESSION['usuario_id'],
        'nombre' => $_SESSION['user_name'] ?? '',
        'rol'    => $_SESSION['rol'] ?? '',
        'email'  => $_SESSION['user_email'] ?? '',
    ];
}

/**
 * Verifica si el usuario tiene un rol específico.
 */
function has_role(string $rol): bool {
    return ($_SESSION['rol'] ?? '') === $rol;
}

/**
 * Verifica si el usuario es gerente (acceso total).
 */
function is_gerente(): bool {
    return ($_SESSION['rol'] ?? '') === 'gerente';
}

/**
 * Verifica si el usuario es asesor (acceso limitado).
 */
function is_asesor(): bool {
    return ($_SESSION['rol'] ?? '') === 'asesor';
}

endif; // function_exists('require_auth')
