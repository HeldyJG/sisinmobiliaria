<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/notifications.php';
require_once '../includes/mail.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

// Endpoints públicos
$public_actions = ($method === 'GET' && $action === 'disponibilidad')
               || ($method === 'POST' && !$action);

if (!$public_actions) {
    require_auth(['gerente','asesor']);
}

$current = get_auth_user();

try {
    switch ($method) {
        case 'GET':
            if ($action === 'disponibilidad') {
                $fecha = $_GET['fecha'] ?? '';
                if (!$fecha) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'Fecha requerida']); exit; }
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE fecha = ? AND estado != 'Cancelada'");
                $stmt->execute([$fecha]);
                $count = (int)$stmt->fetchColumn();
                echo json_encode(['success' => true, 'data' => ['count' => $count, 'disponible' => $count < 3]]);
            } else {
                require_auth(['gerente','asesor']);
                $fecha     = $_GET['fecha'] ?? '';
                $estado    = $_GET['estado'] ?? '';
                $agente_id = (int)($_GET['agente_id'] ?? 0);

                $where = ['1=1'];
                $params = [];
                if ($fecha) { $where[] = 'c.fecha = ?'; $params[] = $fecha; }
                if ($estado) { $where[] = 'c.estado = ?'; $params[] = $estado; }
                if ($agente_id) { $where[] = 'c.agente_id = ?'; $params[] = $agente_id; }

                $whereStr = implode(' AND ', $where);
                $stmt = $pdo->prepare("
                    SELECT c.*, u.nombre AS agente_nombre
                    FROM citas c
                    LEFT JOIN usuarios u ON u.id = c.agente_id
                    WHERE $whereStr
                    ORDER BY c.fecha ASC, c.fecha_registro ASC
                ");
                $stmt->execute($params);
                echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            }
            break;

        case 'POST':
            // Público — sin auth
            $nombre        = sanitize($input['nombre'] ?? $_POST['nombre'] ?? '');
            $email         = sanitize($input['email'] ?? $_POST['email'] ?? '');
            $telefono      = sanitize($input['telefono'] ?? $_POST['telefono'] ?? '');
            $tipo_servicio = sanitize($input['tipo_servicio'] ?? $_POST['tipo_servicio'] ?? '');
            $fecha         = sanitize($input['fecha'] ?? $_POST['fecha'] ?? '');
            $mensaje       = sanitize($input['mensaje'] ?? $_POST['mensaje'] ?? '');

            if (!$nombre || !$email || !$tipo_servicio || !$fecha) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Nombre, email, tipo de servicio y fecha son requeridos']);
                exit;
            }

            // Validar fecha no pasada
            $hoy = new DateTime('today');
            $fechaCita = new DateTime($fecha);
            if ($fechaCita < $hoy) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Fecha no disponible. Selecciona un día hábil futuro.']);
                exit;
            }

            // Validar no domingo (0 = domingo)
            if ((int)$fechaCita->format('w') === 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Fecha no disponible. Selecciona un día hábil futuro.']);
                exit;
            }

            // Validar capacidad < 3
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE fecha = ? AND estado != 'Cancelada'");
            $stmt->execute([$fecha]);
            $count = (int)$stmt->fetchColumn();
            if ($count >= 3) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Horario completo para esa fecha. Por favor elige otra fecha.']);
                exit;
            }

            $ref = generate_reference();
            $stmt = $pdo->prepare("INSERT INTO citas (nombre, email, telefono, tipo_servicio, fecha, mensaje, numero_referencia) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$nombre, $email, $telefono, $tipo_servicio, $fecha, $mensaje, $ref]);
            $cita_id = (int)$pdo->lastInsertId();

            $cita_data = ['nombre' => $nombre, 'email' => $email, 'tipo_servicio' => $tipo_servicio, 'fecha' => $fecha, 'numero_referencia' => $ref];

            // Enviar correo de confirmación al cliente
            send_mail($email, 'Confirmación de cita — T&F Inmobiliaria', mail_confirmacion_cita($cita_data));

            // Notificación al admin (usuario_id = 1) con datos completos del remitente
            $detalle_cita = "Nombre: {$nombre}\nEmail: {$email}\nTeléfono: " . ($telefono ?: 'No indicado') .
                            "\nServicio: {$tipo_servicio}\nFecha: " . date('d/m/Y', strtotime($fecha)) .
                            "\nReferencia: {$ref}" . ($mensaje ? "\nMensaje: {$mensaje}" : '');

            create_notification($pdo, 1,
                "Nueva cita: {$nombre} — {$tipo_servicio} el " . date('d/m/Y', strtotime($fecha)) . " (Ref: {$ref})",
                [
                    'detalle'          => $detalle_cita,
                    'email_remitente'  => $email,
                    'nombre_remitente' => $nombre,
                    'tipo'             => 'cita',
                    'referencia_id'    => $cita_id,
                ]
            );

            echo json_encode(['success' => true, 'data' => ['id' => $cita_id, 'numero_referencia' => $ref]]);
            break;

        case 'PUT':
            require_auth(['gerente','asesor']);
            $id     = (int)($input['id'] ?? 0);
            $estado = sanitize($input['estado'] ?? '');
            if (!$id || !$estado) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'id y estado requeridos']);
                exit;
            }

            $stmtC = $pdo->prepare("SELECT * FROM citas WHERE id = ?");
            $stmtC->execute([$id]);
            $cita = $stmtC->fetch();
            if (!$cita) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Cita no encontrada']); exit; }

            $pdo->prepare("UPDATE citas SET estado = ? WHERE id = ?")->execute([$estado, $id]);

            $cita['estado'] = $estado;
            send_mail($cita['email'], 'Actualización de tu cita — T&F Inmobiliaria', mail_estado_cita($cita));

            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    http_response_code(500);
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Error interno del servidor';
    echo json_encode(['success' => false, 'error' => $msg]);
}

