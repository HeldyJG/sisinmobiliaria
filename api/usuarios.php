<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/mail.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

require_auth(['gerente','asesor']);
$current = get_auth_user();

try {
    switch ($method) {
        case 'GET':
            require_auth(['gerente']);
            $stmt = $pdo->query("
                SELECT u.id, u.nombre, u.email, u.rol, u.telefono, u.foto_perfil, u.activo, u.fecha_registro,
                       (SELECT COUNT(*) FROM leads l WHERE l.agente_id = u.id AND l.etapa NOT IN ('Cerrado Ganado','Cerrado Perdido')) AS leads_activos,
                       (SELECT COUNT(*) FROM citas c WHERE c.agente_id = u.id AND MONTH(c.fecha_registro) = MONTH(NOW()) AND YEAR(c.fecha_registro) = YEAR(NOW())) AS citas_mes
                FROM usuarios u
                ORDER BY u.nombre ASC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'POST':
            require_auth(['gerente']);
            $nombre   = sanitize($input['nombre'] ?? '');
            $email    = sanitize($input['email'] ?? '');
            $password = $input['password'] ?? '';
            $rol      = sanitize($input['rol'] ?? 'asesor');
            $telefono = sanitize($input['telefono'] ?? '');

            if (!$nombre || !$email || !$password) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Nombre, email y contraseña son requeridos']);
                exit;
            }

            $stmtE = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
            $stmtE->execute([$email]);
            if ($stmtE->fetch()) {
                http_response_code(409);
                echo json_encode(['success' => false, 'error' => 'Ya existe un usuario con ese email']);
                exit;
            }

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, telefono) VALUES (?,?,?,?,?)");
            $stmt->execute([$nombre, $email, $hash, $rol, $telefono]);
            $user_id = (int)$pdo->lastInsertId();

            send_mail($email, 'Bienvenido al sistema — T&F Inmobiliaria', "
                <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
                  <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
                    <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
                    <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Bienvenido al sistema</p>
                  </div>
                  <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
                    <p>Hola <strong>{$nombre}</strong>, tu cuenta ha sido creada.</p>
                    <p><strong>Email:</strong> {$email}</p>
                    <p><strong>Contraseña:</strong> {$password}</p>
                    <p><a href='" . BASE_URL . "/login.php'>Ingresar al sistema</a></p>
                  </div>
                </div>
            ");

            echo json_encode(['success' => true, 'data' => ['id' => $user_id]]);
            break;

        case 'PUT':
            $id = (int)($input['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            // Solo admin puede editar otros usuarios; agente solo puede editarse a sí mismo
            if ($current['rol'] !== 'gerente' && $current['id'] !== $id) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Acceso denegado']);
                exit;
            }

            $fields = [];
            $params = [];

            if (isset($input['nombre']))   { $fields[] = 'nombre = ?';   $params[] = sanitize($input['nombre']); }
            if (isset($input['email']))    { $fields[] = 'email = ?';    $params[] = sanitize($input['email']); }
            if (isset($input['telefono'])) { $fields[] = 'telefono = ?'; $params[] = sanitize($input['telefono']); }
            if (isset($input['rol']) && $current['rol'] === 'gerente') {
                $fields[] = 'rol = ?';
                $params[] = sanitize($input['rol']);
            }
            if (isset($input['activo']) && $current['rol'] === 'gerente') {
                $fields[] = 'activo = ?';
                $params[] = (int)$input['activo'];
            }

            // Cambio de contraseña
            if (!empty($input['nueva_password'])) {
                $stmtU = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
                $stmtU->execute([$id]);
                $user = $stmtU->fetch();
                if (!$user || !password_verify($input['password_actual'] ?? '', $user['password'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Contraseña actual incorrecta']);
                    exit;
                }
                $fields[] = 'password = ?';
                $params[] = password_hash($input['nueva_password'], PASSWORD_BCRYPT);
            }

            if ($fields) {
                $params[] = $id;
                $pdo->prepare("UPDATE usuarios SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
            }

            echo json_encode(['success' => true]);
            break;

        case 'DELETE':
            require_auth(['gerente']);
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            // Verificar leads asignados
            $stmtL = $pdo->prepare("SELECT COUNT(*) FROM leads WHERE agente_id = ?");
            $stmtL->execute([$id]);
            $leads_count = (int)$stmtL->fetchColumn();

            // Verificar citas asignadas
            $stmtC = $pdo->prepare("SELECT COUNT(*) FROM citas WHERE agente_id = ?");
            $stmtC->execute([$id]);
            $citas_count = (int)$stmtC->fetchColumn();

            if ($leads_count > 0 || $citas_count > 0) {
                http_response_code(409);
                echo json_encode([
                    'success' => false,
                    'error'   => 'No se puede eliminar el agente porque tiene registros asignados. Reasigna primero.',
                    'data'    => ['leads' => $leads_count, 'citas' => $citas_count]
                ]);
                exit;
            }

            $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id]);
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

