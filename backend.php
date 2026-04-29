<?php
$conn = new mysqli("localhost", "root", "", "tyf_inmobiliaria");

// CONFIGURACIÓN RESEND
define("RESEND_API_KEY", "re_25rLBdT7_DbKjNsscyGiKaWMaSfjHJWbR"); // Consíguela en resend.com
define("ADMIN_EMAIL", "rousbravochanta05@gmail.com");

if ($_GET['action'] == 'enviar_lead') {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $mensaje = $_POST['mensaje'];

    // 1. Guardar Lead
    $conn->query("INSERT INTO leads (nombre, email, mensaje) VALUES ('$nombre', '$email', '$mensaje')");
    
    // 2. Crear Notificación para el Panel
    $conn->query("INSERT INTO notificaciones (mensaje) VALUES ('Nuevo Lead: $nombre')");

    // 3. Enviar Correo con Resend
    $url = 'https://api.resend.com/emails';
    $data = [
        "from" => "T&F Sistema <onboarding@resend.dev>",
        "to" => [ADMIN_EMAIL],
        "subject" => "¡Nuevo Lead de $nombre!",
        "html" => "<p>Has recibido un nuevo contacto:</p><b>Nombre:</b> $nombre<br><b>Mensaje:</b> $mensaje"
    ];

    $options = [
        'http' => [
            'header'  => "Authorization: Bearer " . RESEND_API_KEY . "\r\nContent-Type: application/json\r\n",
            'method'  => 'POST',
            'content' => json_encode($data),
        ],
    ];
    $context  = stream_context_create($options);
    file_get_contents($url, false, $context);

    echo json_encode(["status" => "ok"]);
}

if ($_GET['action'] == 'get_notificaciones') {
    $res = $conn->query("SELECT * FROM notificaciones ORDER BY id DESC LIMIT 5");
    echo json_encode($res->fetch_all(MYSQLI_ASSOC));
}
?>