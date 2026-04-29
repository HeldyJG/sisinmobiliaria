<?php
require_once '../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destruir solo la sesión del portal cliente
unset($_SESSION['cliente_id']);
unset($_SESSION['cliente_nombre']);
unset($_SESSION['cliente_email']);

// Si no quedan datos de sesión, destruir completamente
if (empty($_SESSION)) {
    session_destroy();
}

header('Location: ' . BASE_URL . '/portal/login.php');
exit;
