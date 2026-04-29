<?php
include 'config.php';
header('Content-Type: application/json');

$type = $_GET['type']; // Puede ser 'leads' o 'propiedades'

if ($type == 'leads') {
    $result = $conn->query("SELECT * FROM leads ORDER BY fecha_registro DESC");
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
} 

if ($type == 'propiedades') {
    $result = $conn->query("SELECT * FROM propiedades ORDER BY id DESC");
    echo json_encode($result->fetch_all(MYSQLI_ASSOC));
}
?>