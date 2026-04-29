<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/notifications.php';
require_once '../includes/mail.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// POST create es público (formulario de contacto)
$is_public = ($method === 'POST' && $action === '' && !isset($_GET['action']));
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action_body = $input['action'] ?? $action;

if (!$is_public) {
    require_auth(['gerente','asesor']);
}

$current = get_auth_user();

try {
    switch ($method) {
        case 'GET':
            require_auth(['gerente','asesor']);
            $etapa     = $_GET['etapa'] ?? '';
            $agente_id = (int)($_GET['agente_id'] ?? 0);

            $where = ['1=1'];
            $params = [];

            // Agentes solo ven sus propios leads
            if ($current && $current['rol'] === 'asesor') {
                $where[] = 'l.agente_id = ?';
                $params[] = $current['id'];
            } elseif ($agente_id) {
                $where[] = 'l.agente_id = ?';
                $params[] = $agente_id;
            }

            if ($etapa) { $where[] = 'l.etapa = ?'; $params[] = $etapa; }

            $whereStr = implode(' AND ', $where);
            $stmt = $pdo->prepare("
                SELECT l.*, u.nombre AS agente_nombre, p.titulo AS propiedad_titulo
                FROM leads l
                LEFT JOIN usuarios u ON u.id = l.agente_id
                LEFT JOIN propiedades p ON p.id = l.propiedad_id
                WHERE $whereStr
                ORDER BY l.fecha_registro DESC
            ");
            $stmt->execute($params);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'POST':
            $act = $action_body ?: ($input['action'] ?? '');

            if ($act === 'add_note') {
                require_auth(['gerente','asesor']);
                $lead_id     = (int)($input['lead_id'] ?? 0);
                $descripcion = sanitize($input['descripcion'] ?? '');
                if (!$lead_id || !$descripcion) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'lead_id y descripcion requeridos']);
                    exit;
                }
                $stmt = $pdo->prepare("INSERT INTO lead_historial (lead_id, usuario_id, tipo, descripcion) VALUES (?,?,?,?)");
                $stmt->execute([$lead_id, $current['id'], 'nota', $descripcion]);
                // Actualizar fecha_ultimo_contacto
                $pdo->prepare("UPDATE leads SET fecha_ultimo_contacto = NOW() WHERE id = ?")->execute([$lead_id]);
                echo json_encode(['success' => true, 'data' => ['id' => (int)$pdo->lastInsertId()]]);
            } else {
                // create lead (público o autenticado)
                $nombre      = sanitize($input['nombre'] ?? $_POST['nombre'] ?? '');
                $email       = sanitize($input['email'] ?? $_POST['email'] ?? '');
                $telefono    = sanitize($input['telefono'] ?? $_POST['telefono'] ?? '');
                $mensaje     = sanitize($input['mensaje'] ?? $_POST['mensaje'] ?? '');
                $fuente      = sanitize($input['fuente'] ?? $_POST['fuente'] ?? 'Web Pública');
                $agente_id   = ($input['agente_id'] ?? $_POST['agente_id'] ?? null) ? (int)($input['agente_id'] ?? $_POST['agente_id']) : null;
                $propiedad_id = ($input['propiedad_id'] ?? $_POST['propiedad_id'] ?? null) ? (int)($input['propiedad_id'] ?? $_POST['propiedad_id']) : null;

                if (!$nombre || !$email) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Nombre y email son requeridos']);
                    exit;
                }

                $stmt = $pdo->prepare("INSERT INTO leads (nombre, email, telefono, mensaje, fuente, agente_id, propiedad_id) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$nombre, $email, $telefono, $mensaje, $fuente, $agente_id, $propiedad_id]);
                $lead_id = (int)$pdo->lastInsertId();

                // Notificar al agente si está asignado
                if ($agente_id) {
                    $stmtA = $pdo->prepare("SELECT email, nombre FROM usuarios WHERE id = ?");
                    $stmtA->execute([$agente_id]);
                    $agente = $stmtA->fetch();
                    if ($agente) {
                        send_mail($agente['email'], 'Nuevo lead asignado', "<p>Hola {$agente['nombre']}, se te ha asignado un nuevo lead: <strong>{$nombre}</strong>.</p>");
                    }
                }

                echo json_encode(['success' => true, 'data' => ['id' => $lead_id]]);
            }
            break;

        case 'PUT':
            require_auth(['gerente','asesor']);
            $act = $action_body ?: ($input['action'] ?? '');

            if ($act === 'assign') {
                require_auth(['gerente']);
                $lead_id   = (int)($input['lead_id'] ?? 0);
                $agente_id = (int)($input['agente_id'] ?? 0);
                if (!$lead_id || !$agente_id) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'lead_id y agente_id requeridos']);
                    exit;
                }
                $pdo->prepare("UPDATE leads SET agente_id = ? WHERE id = ?")->execute([$agente_id, $lead_id]);

                $stmtA = $pdo->prepare("SELECT email, nombre FROM usuarios WHERE id = ?");
                $stmtA->execute([$agente_id]);
                $agente = $stmtA->fetch();
                if ($agente) {
                    send_mail($agente['email'], 'Lead asignado', "<p>Hola {$agente['nombre']}, se te ha asignado el lead #{$lead_id}.</p>");
                }
                echo json_encode(['success' => true]);
            } else {
                // update_stage
                $lead_id   = (int)($input['id'] ?? $input['lead_id'] ?? 0);
                $etapa_nueva = sanitize($input['etapa'] ?? '');
                if (!$lead_id || !$etapa_nueva) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'id y etapa requeridos']);
                    exit;
                }

                $stmtL = $pdo->prepare("SELECT etapa FROM leads WHERE id = ?");
                $stmtL->execute([$lead_id]);
                $lead = $stmtL->fetch();
                if (!$lead) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Lead no encontrado']); exit; }

                $etapa_anterior = $lead['etapa'];
                $pdo->prepare("UPDATE leads SET etapa = ?, fecha_ultimo_contacto = NOW() WHERE id = ?")->execute([$etapa_nueva, $lead_id]);

                $desc = "Etapa cambiada de '{$etapa_anterior}' a '{$etapa_nueva}'";
                $stmt = $pdo->prepare("INSERT INTO lead_historial (lead_id, usuario_id, tipo, descripcion, etapa_anterior, etapa_nueva) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$lead_id, $current['id'], 'cambio_etapa', $desc, $etapa_anterior, $etapa_nueva]);

                echo json_encode(['success' => true]);
            }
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

