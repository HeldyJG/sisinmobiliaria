<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/mail.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action_body = $input['action'] ?? $action;

require_auth(['gerente','asesor']);
$current = get_auth_user();

try {
    switch ($method) {
        case 'GET':
            $action_get = $_GET['action'] ?? '';
            if ($action_get === 'list') {
                // Ordenar por fecha_registro ASC: el primer cliente registrado siempre es #1
                $stmt = $pdo->query("SELECT id, nombre, email, etapa_proceso, activo, fecha_registro FROM clientes_portal ORDER BY fecha_registro ASC, id ASC");
                echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
                exit;
            }
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            $stmt = $pdo->prepare("SELECT id, nombre, email, lead_id, propiedad_id, etapa_proceso, activo, fecha_registro FROM clientes_portal WHERE id = ?");
            $stmt->execute([$id]);
            $cliente = $stmt->fetch();
            if (!$cliente) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Cliente no encontrado']); exit; }

            // Citas del cliente (por email)
            $stmtC = $pdo->prepare("SELECT id, tipo_servicio, fecha, estado, numero_referencia FROM citas WHERE email = ? ORDER BY fecha DESC LIMIT 10");
            $stmtC->execute([$cliente['email']]);
            $cliente['citas'] = $stmtC->fetchAll();

            // Documentos visibles
            $stmtD = $pdo->prepare("SELECT id, nombre, ruta, fecha_subida FROM documentos_cliente WHERE cliente_id = ? AND visible_cliente = 1 ORDER BY fecha_subida DESC");
            $stmtD->execute([$id]);
            $cliente['documentos'] = $stmtD->fetchAll();

            echo json_encode(['success' => true, 'data' => $cliente]);
            break;

        case 'POST':
            if ($action_body === 'upload_doc') {
                $cliente_id = (int)($_POST['cliente_id'] ?? $input['cliente_id'] ?? 0);
                $nombre_doc = sanitize($_POST['nombre'] ?? $input['nombre'] ?? '');
                $visible    = (int)($_POST['visible_cliente'] ?? $input['visible_cliente'] ?? 1);

                if (!$cliente_id || !$nombre_doc) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'cliente_id y nombre requeridos']);
                    exit;
                }

                if (empty($_FILES['documento'])) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Archivo requerido']);
                    exit;
                }

                $val = validate_pdf($_FILES['documento']);
                if (!$val['ok']) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => $val['error']]);
                    exit;
                }

                $upload_dir = __DIR__ . '/../uploads/documentos/';
                $filename   = unique_filename('pdf');
                if (!move_uploaded_file($_FILES['documento']['tmp_name'], $upload_dir . $filename)) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'Error al guardar el archivo']);
                    exit;
                }

                $stmt = $pdo->prepare("INSERT INTO documentos_cliente (cliente_id, nombre, ruta, visible_cliente, subido_por) VALUES (?,?,?,?,?)");
                $stmt->execute([$cliente_id, $nombre_doc, 'uploads/documentos/' . $filename, $visible, $current['id']]);
                echo json_encode(['success' => true, 'data' => ['id' => (int)$pdo->lastInsertId()]]);
            } else {
                // create_account
                require_auth(['gerente']);
                $nombre      = sanitize($input['nombre'] ?? $_POST['nombre'] ?? '');
                $email       = sanitize($input['email'] ?? $_POST['email'] ?? '');
                $lead_id     = ($input['lead_id'] ?? null) ? (int)$input['lead_id'] : null;
                $propiedad_id = ($input['propiedad_id'] ?? null) ? (int)$input['propiedad_id'] : null;

                if (!$nombre || !$email) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Nombre y email requeridos']);
                    exit;
                }

                // Verificar email único
                $stmtE = $pdo->prepare("SELECT id FROM clientes_portal WHERE email = ?");
                $stmtE->execute([$email]);
                if ($stmtE->fetch()) {
                    http_response_code(409);
                    echo json_encode(['success' => false, 'error' => 'Ya existe una cuenta con ese email']);
                    exit;
                }

                // Generar contraseña temporal
                $password_plain = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 10);
                $password_hash  = password_hash($password_plain, PASSWORD_BCRYPT);

                $stmt = $pdo->prepare("INSERT INTO clientes_portal (nombre, email, password, lead_id, propiedad_id) VALUES (?,?,?,?,?)");
                $stmt->execute([$nombre, $email, $password_hash, $lead_id, $propiedad_id]);
                $cliente_id = (int)$pdo->lastInsertId();

                $cliente_data = ['nombre' => $nombre, 'email' => $email];
                send_mail($email, 'Acceso a tu portal de cliente — T&F Inmobiliaria', mail_credenciales_cliente($cliente_data, $password_plain));

                echo json_encode(['success' => true, 'data' => ['id' => $cliente_id]]);
            }
            break;

        case 'PUT':
            $id = (int)($input['id'] ?? 0);
            $etapa = sanitize($input['etapa_proceso'] ?? '');
            if (!$id || !$etapa) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'id y etapa_proceso requeridos']);
                exit;
            }

            $stmtC = $pdo->prepare("SELECT * FROM clientes_portal WHERE id = ?");
            $stmtC->execute([$id]);
            $cliente = $stmtC->fetch();
            if (!$cliente) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Cliente no encontrado']); exit; }

            $pdo->prepare("UPDATE clientes_portal SET etapa_proceso = ? WHERE id = ?")->execute([$etapa, $id]);

            $cliente['etapa_proceso'] = $etapa;
            send_mail($cliente['email'], 'Actualización de tu proceso — T&F Inmobiliaria', mail_avance_proceso($cliente));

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

