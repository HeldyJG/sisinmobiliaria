<?php
// includes/header.php
// Uso: <?php require_once __DIR__ . '/../includes/header.php'; ?>
// O desde la misma carpeta: <?php require_once 'includes/header.php'; ?>

// Permite pasar un título personalizado: $pageTitle = 'Mi página';
$pageTitle = $pageTitle ?? 'TyF Inmobiliaria';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/public/assets/img/favicon.svg">
</head>
