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

// POST create es público
$is_public = ($method === 'POST' && !$action);

if (!$is_public) {
    require_auth(['gerente','asesor']);
}

try {
    switch ($method) {
        case 'GET':
            require_auth(['gerente','asesor']);
            $estado = $_GET['estado'] ?? '';
            $where  = ['1=1'];
            $params = [];
            if ($estado) { $where[] = 'estado = ?'; $params[] = $estado; }
            $whereStr = implode(' AND ', $where);
            $stmt = $pdo->prepare("SELECT t.*, u.nombre AS agente_nombre FROM tasaciones t LEFT JOIN usuarios u ON u.id = t.agente_id WHERE $whereStr ORDER BY t.fecha_solicitud DESC");
            $stmt->execute($params);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'POST':
            // Público
            $nombre          = sanitize($input['nombre'] ?? $_POST['nombre'] ?? '');
            $email           = sanitize($input['email'] ?? $_POST['email'] ?? '');
            $telefono        = sanitize($input['telefono'] ?? $_POST['telefono'] ?? '');
            $tipo_inmueble   = sanitize($input['tipo_inmueble'] ?? $_POST['tipo_inmueble'] ?? '');
            $direccion       = sanitize($input['direccion'] ?? $_POST['direccion'] ?? '');
            $area_m2         = (float)($input['area_m2'] ?? $_POST['area_m2'] ?? 0);
            $num_pisos       = (int)($input['num_pisos'] ?? $_POST['num_pisos'] ?? 1);
            $antiguedad_anos = (int)($input['antiguedad_anos'] ?? $_POST['antiguedad_anos'] ?? 0);
            $estado_inmueble = sanitize($input['estado_inmueble'] ?? $_POST['estado_inmueble'] ?? '');

            if (!$nombre || !$email || !$tipo_inmueble || !$direccion || !$area_m2) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Nombre, email, tipo, dirección y área son requeridos']);
                exit;
            }

            $stmt = $pdo->prepare("INSERT INTO tasaciones (nombre, email, telefono, tipo_inmueble, direccion, area_m2, num_pisos, antiguedad_anos, estado_inmueble) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$nombre, $email, $telefono, $tipo_inmueble, $direccion, $area_m2, $num_pisos, $antiguedad_anos, $estado_inmueble]);
            $tas_id = (int)$pdo->lastInsertId();

            $tas_data = ['nombre' => $nombre, 'email' => $email, 'tipo_inmueble' => $tipo_inmueble, 'direccion' => $direccion, 'area_m2' => $area_m2];
            send_mail($email, 'Solicitud de tasación recibida — T&F Inmobiliaria', mail_acuse_tasacion($tas_data));

            $detalle_tas = "Nombre: {$nombre}\nEmail: {$email}\nTeléfono: " . ($telefono ?: 'No indicado') .
                           "\nTipo: {$tipo_inmueble}\nDirección: {$direccion}\nÁrea: {$area_m2} m²" .
                           "\nPisos: {$num_pisos}\nAntigüedad: {$antiguedad_anos} años" .
                           ($estado_inmueble ? "\nEstado del inmueble: {$estado_inmueble}" : '');

            create_notification($pdo, 1,
                "Nueva tasación: {$nombre} — {$tipo_inmueble} en {$direccion}",
                [
                    'detalle'          => $detalle_tas,
                    'email_remitente'  => $email,
                    'nombre_remitente' => $nombre,
                    'tipo'             => 'tasacion',
                    'referencia_id'    => $tas_id,
                ]
            );

            echo json_encode(['success' => true, 'data' => ['id' => $tas_id]]);
            break;

        case 'PUT':
            require_auth(['gerente']);
            $id             = (int)($input['id'] ?? 0);
            $valor_estimado = (float)($input['valor_estimado'] ?? 0);
            $observaciones  = sanitize($input['observaciones'] ?? '');

            if (!$id || !$valor_estimado) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'id y valor_estimado requeridos']);
                exit;
            }

            $stmtT = $pdo->prepare("SELECT * FROM tasaciones WHERE id = ?");
            $stmtT->execute([$id]);
            $tas = $stmtT->fetch();
            if (!$tas) { http_response_code(404); echo json_encode(['success' => false, 'error' => 'Tasación no encontrada']); exit; }

            // Calcular rango referencial: precio promedio por m² de propiedades similares
            $stmtR = $pdo->prepare("SELECT AVG(precio / area_m2) AS precio_m2_avg FROM propiedades WHERE tipo = ? AND area_m2 > 0 AND estado = 'Disponible'");
            $stmtR->execute([$tas['tipo_inmueble']]);
            $ref = $stmtR->fetch();
            $precio_m2_avg = $ref['precio_m2_avg'] ? (float)$ref['precio_m2_avg'] : null;
            $rango_min = $precio_m2_avg ? round($precio_m2_avg * $tas['area_m2'] * 0.9, 2) : null;
            $rango_max = $precio_m2_avg ? round($precio_m2_avg * $tas['area_m2'] * 1.1, 2) : null;

            $pdo->prepare("UPDATE tasaciones SET valor_estimado = ?, observaciones = ?, estado = 'Completada', fecha_completada = NOW() WHERE id = ?")->execute([$valor_estimado, $observaciones, $id]);

            $tas['valor_estimado'] = $valor_estimado;
            $tas['observaciones']  = $observaciones;
            send_mail($tas['email'], 'Informe de tasación — T&F Inmobiliaria', mail_informe_tasacion($tas));

            echo json_encode(['success' => true, 'data' => ['rango_min' => $rango_min, 'rango_max' => $rango_max]]);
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

