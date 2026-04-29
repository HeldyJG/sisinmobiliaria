<?php
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: admin/index.php');
} elseif (isset($_SESSION['cliente_id'])) {
    header('Location: portal/index.php');
} else {
    header('Location: login.php');
}
exit;
