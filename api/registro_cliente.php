<?php
/**
 * api/registro_cliente.php
 * Registro público de clientes en el portal.
 * No requiere autenticación — cualquier visitante puede registrarse.
 */
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/mail.php';
require_once '../includes/notifications.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];

$nombre   = sanitize($input['nombre']   ?? $_POST['nombre']   ?? '');
$email    = sanitize($input['email']    ?? $_POST['email']    ?? '');
$password = $input['password'] ?? $_POST['password'] ?? '';
$password2 = $input['password2'] ?? $_POST['password2'] ?? '';

// Validaciones
if (!$nombre || !$email || !$password) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Nombre, email y contraseña son requeridos.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'El correo electrónico no es válido.']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres.']);
    exit;
}

if ($password2 && $password !== $password2) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Las contraseñas no coinciden.']);
    exit;
}

try {
    // Verificar si ya existe cuenta con ese email
    $stmt = $pdo->prepare("SELECT id FROM clientes_portal WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'error'   => 'Ya existe una cuenta con ese correo. Puedes iniciar sesión directamente.',
            'redirect' => BASE_URL . '/portal/login.php'
        ]);
        exit;
    }

    // Buscar si tiene citas registradas con ese email para vincularlas
    $stmtCita = $pdo->prepare(
        "SELECT id FROM citas WHERE email = ? ORDER BY fecha_registro DESC LIMIT 1"
    );
    $stmtCita->execute([$email]);
    $cita_existente = $stmtCita->fetch();

    // Buscar si tiene lead registrado con ese email
    $stmtLead = $pdo->prepare(
        "SELECT id FROM leads WHERE email = ? ORDER BY fecha_registro DESC LIMIT 1"
    );
    $stmtLead->execute([$email]);
    $lead_existente = $stmtLead->fetch();

    // Crear cuenta
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare(
        "INSERT INTO clientes_portal (nombre, email, password, lead_id, etapa_proceso, activo)
         VALUES (?, ?, ?, ?, 'Primer contacto', 1)"
    );
    $stmt->execute([
        $nombre,
        $email,
        $hash,
        $lead_existente ? $lead_existente['id'] : null,
    ]);
    $cliente_id = (int)$pdo->lastInsertId();

    // Notificar al gerente (id=1)
    create_notification(
        $pdo,
        1,
        "Nuevo cliente registrado en el portal: {$nombre} ({$email})",
        [
            'email_remitente'  => $email,
            'nombre_remitente' => $nombre,
            'tipo'             => 'cliente',
            'referencia_id'    => $cliente_id,
            'detalle'          => "Nombre: {$nombre}\nEmail: {$email}\nFecha de registro: " . date('d/m/Y H:i'),
        ]
    );

    // Enviar correo de bienvenida al cliente
    $html_bienvenida = "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Bienvenido a tu Portal</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>" . htmlspecialchars($nombre) . "</strong>,</p>
        <p style='color:#555;'>Tu cuenta en el portal de clientes de T&F Inmobiliaria ha sido creada exitosamente.</p>
        <div style='background:white;border-left:4px solid #1a7a4a;padding:16px;border-radius:8px;margin:20px 0;'>
          <p style='margin:4px 0;'><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
          <p style='margin:4px 0;'><strong>Portal:</strong> <a href='" . BASE_URL . "/portal/login.php' style='color:#1a7a4a;'>Ingresar al portal</a></p>
        </div>
        <p style='color:#555;'>Desde tu portal podrás:</p>
        <ul style='color:#555;padding-left:20px;line-height:1.8;'>
          <li>Ver el estado de tu proceso inmobiliario</li>
          <li>Consultar tus citas agendadas</li>
          <li>Descargar documentos compartidos por tu asesor</li>
          <li>Ver la propiedad de tu interés</li>
        </ul>
        <p style='color:#888;font-size:13px;margin-top:20px;'>T&F Inmobiliaria · Chiclayo, Perú · 932 359 551</p>
      </div>
    </div>";

    send_mail($email, 'Bienvenido a tu Portal — T&F Inmobiliaria', $html_bienvenida);

    echo json_encode([
        'success'    => true,
        'cliente_id' => $cliente_id,
        'message'    => '¡Cuenta creada! Ahora puedes ingresar a tu portal.',
        'redirect'   => BASE_URL . '/portal/login.php?registered=1&email=' . urlencode($email)
    ]);

} catch (Exception $e) {
    http_response_code(500);
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Error al crear la cuenta. Intenta nuevamente.';
    echo json_encode(['success' => false, 'error' => $msg]);
}
