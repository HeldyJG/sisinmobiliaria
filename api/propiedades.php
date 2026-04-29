<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Endpoints p�blicos: GET detail para cat�logo
$public_actions = ($method === 'GET' && ($action === 'detail' || $action === 'list_public'));

if (!$public_actions) {
    require_auth(['gerente','asesor']);
}

$current = get_auth_user();

try {
    switch ($method) {
        case 'GET':
            if ($action === 'detail') {
                $id = (int)($_GET['id'] ?? 0);
                if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }
                $stmt = $pdo->prepare("SELECT p.*, u.nombre AS agente_nombre FROM propiedades p LEFT JOIN usuarios u ON u.id = p.agente_id WHERE p.id = ?");
                $stmt->execute([$id]);
                $prop = $stmt->fetch();
                if (!$prop) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Propiedad no encontrada']); exit; }
                $stmt2 = $pdo->prepare("SELECT * FROM propiedad_imagenes WHERE propiedad_id = ? ORDER BY orden ASC");
                $stmt2->execute([$id]);
                $prop['imagenes'] = $stmt2->fetchAll();
                echo json_encode(['success' => true, 'data' => $prop]);
            } else {
                // list
                $tipo      = $_GET['tipo'] ?? '';
                $estado    = $_GET['estado'] ?? '';
                $precio_min = (float)($_GET['precio_min'] ?? 0);
                $precio_max = (float)($_GET['precio_max'] ?? 0);
                $page      = max(1, (int)($_GET['page'] ?? 1));
                $per_page  = 12;
                $offset    = ($page - 1) * $per_page;

                $where = ['1=1'];
                $params = [];

                if ($tipo) { $where[] = 'p.tipo = ?'; $params[] = $tipo; }
                if ($estado) { $where[] = 'p.estado = ?'; $params[] = $estado; }
                if ($precio_min > 0) { $where[] = 'p.precio >= ?'; $params[] = $precio_min; }
                if ($precio_max > 0) { $where[] = 'p.precio <= ?'; $params[] = $precio_max; }

                $whereStr = implode(' AND ', $where);

                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM propiedades p WHERE $whereStr");
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();

                $params[] = $per_page;
                $params[] = $offset;

                $stmt = $pdo->prepare("
                    SELECT p.*, u.nombre AS agente_nombre,
                           (SELECT pi.ruta FROM propiedad_imagenes pi WHERE pi.propiedad_id = p.id ORDER BY pi.orden ASC LIMIT 1) AS imagen_principal
                    FROM propiedades p
                    LEFT JOIN usuarios u ON u.id = p.agente_id
                    WHERE $whereStr
                    ORDER BY p.fecha_pub DESC
                    LIMIT ? OFFSET ?
                ");
                $stmt->execute($params);
                $propiedades = $stmt->fetchAll();

                echo json_encode([
                    'success' => true,
                    'data'    => $propiedades,
                    'total'   => $total,
                    'page'    => $page,
                    'pages'   => ceil($total / $per_page)
                ]);
            }
            break;

        case 'POST':
            require_auth(['gerente','asesor']);
            // Reordenar imágenes
            if ($action === 'reorder_images') {
                $input_data = json_decode(file_get_contents('php://input'), true) ?? [];
                $orden_ids  = $input_data['orden'] ?? [];
                foreach ($orden_ids as $i => $img_id) {
                    $pdo->prepare("UPDATE propiedad_imagenes SET orden = ? WHERE id = ?")
                        ->execute([$i, (int)$img_id]);
                }
                echo json_encode(['success' => true]);
                exit;
            }
            // Handle _method=PUT override from form submissions
            if (($_POST['_method'] ?? '') === 'PUT' && !empty($_POST['id'])) {
                $id = (int)$_POST['id'];
                $fields = [];
                $params = [];
                $allowed = ['titulo','tipo','precio','ubicacion','descripcion','area_m2','dormitorios','banos','estado','agente_id'];
                foreach ($allowed as $f) {
                    if (isset($_POST[$f])) {
                        $fields[] = "$f = ?";
                        $params[] = $_POST[$f] !== '' ? sanitize($_POST[$f]) : null;
                    }
                }
                if ($fields) {
                    $params[] = $id;
                    $pdo->prepare("UPDATE propiedades SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
                }
                // Process new images
                if (!empty($_FILES['imagenes']['name'][0])) {
                    $upload_dir = __DIR__ . '/../uploads/propiedades/';
                    $stmt_count = $pdo->prepare("SELECT COUNT(*) FROM propiedad_imagenes WHERE propiedad_id = ?");
                    $stmt_count->execute([$id]);
                    $existing = (int)$stmt_count->fetchColumn();
                    $orden = $existing;
                    foreach ($_FILES['imagenes']['name'] as $i => $name) {
                        if ($existing + $i >= 30) break;
                        $file = [
                            'name' => $_FILES['imagenes']['name'][$i], 'type' => $_FILES['imagenes']['type'][$i],
                            'tmp_name' => $_FILES['imagenes']['tmp_name'][$i], 'error' => $_FILES['imagenes']['error'][$i],
                            'size' => $_FILES['imagenes']['size'][$i],
                        ];
                        if ($file['error'] !== UPLOAD_ERR_OK) continue;
                        $val = validate_image($file);
                        if (!$val['ok']) continue;
                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                        $filename = unique_filename($ext);
                        if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                            $pdo->prepare("INSERT INTO propiedad_imagenes (propiedad_id, ruta, orden) VALUES (?,?,?)")->execute([$id, 'uploads/propiedades/' . $filename, $orden++]);
                        }
                    }
                }
                echo json_encode(['success' => true]);
                exit;
            }
            $titulo     = sanitize($_POST['titulo'] ?? '');
            $tipo       = sanitize($_POST['tipo'] ?? '');
            $precio     = (float)($_POST['precio'] ?? 0);
            $ubicacion  = sanitize($_POST['ubicacion'] ?? '');
            $descripcion = sanitize($_POST['descripcion'] ?? '');
            $area_m2    = $_POST['area_m2'] !== '' ? (float)$_POST['area_m2'] : null;
            $dormitorios = $_POST['dormitorios'] !== '' ? (int)$_POST['dormitorios'] : null;
            $banos      = $_POST['banos'] !== '' ? (int)$_POST['banos'] : null;
            $estado     = sanitize($_POST['estado'] ?? 'Disponible');
            $agente_id  = $_POST['agente_id'] ? (int)$_POST['agente_id'] : null;

            if (!$titulo || !$tipo || !$precio) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'T�tulo, tipo y precio son requeridos']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO propiedades (titulo, tipo, precio, ubicacion, descripcion, area_m2, dormitorios, banos, estado, agente_id) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$titulo, $tipo, $precio, $ubicacion, $descripcion, $area_m2, $dormitorios, $banos, $estado, $agente_id]);
            $propiedad_id = (int)$pdo->lastInsertId();

            // Procesar im�genes (hasta 8)
            $imagenes_guardadas = 0;
            if (!empty($_FILES['imagenes']['name'][0])) {
                $upload_dir = __DIR__ . '/../uploads/propiedades/';
                $orden = 0;
                foreach ($_FILES['imagenes']['name'] as $i => $name) {
                    if ($imagenes_guardadas >= 30) break;
                    $file = [
                        'name'     => $_FILES['imagenes']['name'][$i],
                        'type'     => $_FILES['imagenes']['type'][$i],
                        'tmp_name' => $_FILES['imagenes']['tmp_name'][$i],
                        'error'    => $_FILES['imagenes']['error'][$i],
                        'size'     => $_FILES['imagenes']['size'][$i],
                    ];
                    if ($file['error'] !== UPLOAD_ERR_OK) continue;
                    $val = validate_image($file);
                    if (!$val['ok']) continue;
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $filename = unique_filename($ext);
                    if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                        $stmt2 = $pdo->prepare("INSERT INTO propiedad_imagenes (propiedad_id, ruta, orden) VALUES (?,?,?)");
                        $stmt2->execute([$propiedad_id, 'uploads/propiedades/' . $filename, $orden]);
                        $orden++;
                        $imagenes_guardadas++;
                    }
                }
            }

            echo json_encode(['success' => true, 'data' => ['id' => $propiedad_id, 'imagenes' => $imagenes_guardadas]]);
            break;

        case 'PUT':
            require_auth(['gerente','asesor']);
            // Support both JSON body and FormData with _method=PUT
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            if (empty($input) && !empty($_POST)) {
                $input = $_POST;
            }
            $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            $fields = [];
            $params = [];
            $allowed = ['titulo','tipo','precio','ubicacion','descripcion','area_m2','dormitorios','banos','estado','agente_id'];
            foreach ($allowed as $f) {
                if (array_key_exists($f, $input)) {
                    $fields[] = "$f = ?";
                    $params[] = $input[$f] !== '' ? $input[$f] : null;
                }
            }
            if ($fields) {
                $params[] = $id;
                $pdo->prepare("UPDATE propiedades SET " . implode(', ', $fields) . " WHERE id = ?")->execute($params);
            }

            echo json_encode(['success' => true]);
            break;

        case 'DELETE':
            require_auth(['gerente']);
            // Delete single image
            if (!empty($_GET['img_id'])) {
                $img_id = (int)$_GET['img_id'];
                $stmt = $pdo->prepare("SELECT ruta FROM propiedad_imagenes WHERE id = ?");
                $stmt->execute([$img_id]);
                $img = $stmt->fetch();
                if ($img) {
                    $filepath = __DIR__ . '/../' . $img['ruta'];
                    if (file_exists($filepath)) unlink($filepath);
                    $pdo->prepare("DELETE FROM propiedad_imagenes WHERE id = ?")->execute([$img_id]);
                }
                echo json_encode(['success' => true]);
                exit;
            }
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            // Obtener im�genes para borrar archivos f�sicos
            $stmt = $pdo->prepare("SELECT ruta FROM propiedad_imagenes WHERE propiedad_id = ?");
            $stmt->execute([$id]);
            $imagenes = $stmt->fetchAll();

            foreach ($imagenes as $img) {
                $filepath = __DIR__ . '/../' . $img['ruta'];
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }

            $pdo->prepare("DELETE FROM propiedades WHERE id = ?")->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        case 'POST':
            // Reordenar imágenes
            if ($action === 'reorder_images') {
                require_auth(['gerente','asesor']);
                $input = json_decode(file_get_contents('php://input'), true) ?? [];
                $orden_ids = $input['orden'] ?? [];
                foreach ($orden_ids as $i => $img_id) {
                    $pdo->prepare("UPDATE propiedad_imagenes SET orden = ? WHERE id = ?")
                        ->execute([$i, (int)$img_id]);
                }
                echo json_encode(['success' => true]);
                exit;
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'M�todo no permitido']);
    }
} catch (Exception $e) {
    http_response_code(500);
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Error interno del servidor';
    echo json_encode(['success' => false, 'error' => $msg]);
}


