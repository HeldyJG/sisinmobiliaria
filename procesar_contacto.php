<?php
include 'config.php';

// Datos de configuración de Resend
$resend_api_key = 're_25rLBdT7_DbKjNsscyGiKaWMaSfjHJWbR'; // Consíguela en resend.com
$admin_email = 'rousbravochanta05@gmail.com'; // Tu correo donde llegarán las alertas

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $msg = $_POST['mensaje'];

    // 1. Guardar en la Base de Datos
    $stmt = $conn->prepare("INSERT INTO leads (nombre, email, mensaje) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nombre, $email, $msg);
    $stmt->execute();
    $lead_id = $stmt->insert_id;

    // 2. Crear notificación interna para la campanita
    $notif_msg = "Nuevo lead registrado: $nombre";
    $conn->query("INSERT INTO notificaciones (usuario_id, mensaje) VALUES (1, '$notif_msg')");

    // 3. Enviar notificación por Resend (vía API CURL)
    $data = [
        "from" => "Sistema T&F <onboarding@resend.dev>",
        "to" => [$admin_email],
        "subject" => "NUEVO CONTACTO: " . $nombre,
        "html" => "<h3>Tienes un nuevo interesado</h3>
                   <p><strong>Nombre:</strong> $nombre</p>
                   <p><strong>Email:</strong> $email</p>
                   <p><strong>Mensaje:</strong> $msg</p>
                   <hr>
                   <a href='http://tusitio.com/admin'>Ver en el Panel Administrativo</a>"
    ];

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $resend_api_key
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

    echo json_encode(["status" => "success", "message" => "Información enviada correctamente"]);
}
?>