<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($method) {
        case 'GET':
            // Admin: listar con filtro
            if (isset($_GET['admin'])) {
                require_once '../includes/auth.php';
                require_auth(['gerente','asesor']);
                $filtro = $_GET['filtro'] ?? 'pendiente';
                $where  = $filtro === 'aprobada' ? 'WHERE aprobada = 1' : ($filtro === 'pendiente' ? 'WHERE aprobada = 0' : '');
                $stmt   = $pdo->query("SELECT * FROM resenas $where ORDER BY fecha DESC");
                echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
                exit;
            }
            // Público: listar reseñas aprobadas
            $stmt = $pdo->query("SELECT nombre, ciudad, tipo_servicio, calificacion, comentario, fecha FROM resenas WHERE aprobada = 1 ORDER BY fecha DESC LIMIT 20");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'POST':
            // Público: enviar reseña
            $nombre        = sanitize($input['nombre'] ?? '');
            $email         = sanitize($input['email'] ?? '');
            $ciudad        = sanitize($input['ciudad'] ?? '');
            $tipo_servicio = sanitize($input['tipo_servicio'] ?? '');
            $calificacion  = max(1, min(5, (int)($input['calificacion'] ?? 5)));
            $comentario    = sanitize($input['comentario'] ?? '');

            if (!$nombre || !$email || !$comentario) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Nombre, email y comentario son requeridos']);
                exit;
            }

            $pdo->prepare("INSERT INTO resenas (nombre, email, ciudad, tipo_servicio, calificacion, comentario) VALUES (?,?,?,?,?,?)")
                ->execute([$nombre, $email, $ciudad, $tipo_servicio, $calificacion, $comentario]);

            echo json_encode(['success' => true, 'message' => '¡Gracias por tu reseña! Será publicada tras revisión.']);
            break;

        case 'PUT':
            // Admin: aprobar/rechazar reseña
            require_once '../includes/auth.php';
            require_auth(['gerente']);
            $id       = (int)($input['id'] ?? 0);
            $aprobada = (int)($input['aprobada'] ?? 0);
            $pdo->prepare("UPDATE resenas SET aprobada = ? WHERE id = ?")->execute([$aprobada, $id]);
            echo json_encode(['success' => true]);
            break;

        case 'DELETE':
            require_once '../includes/auth.php';
            require_auth(['gerente']);
            $id = (int)($_GET['id'] ?? 0);
            $pdo->prepare("DELETE FROM resenas WHERE id = ?")->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => APP_ENV === 'development' ? $e->getMessage() : 'Error interno']);
}
