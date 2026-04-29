<?php
/**
 * api/mensajes.php
 * Mensajería entre asesor/gerente y cliente del portal.
 * GET  ?cliente_id=X          → listar mensajes (requiere auth admin)
 * GET  ?portal=1              → listar mensajes del cliente logueado (sesión portal)
 * POST (admin)                → asesor envía mensaje al cliente
 * POST ?portal=1              → cliente responde al asesor
 * PUT  ?id=X&leido=1          → marcar como leído
 */
require_once '../includes/config.php';
require_once '../includes/brand.php';
require_once '../includes/mail.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) session_start();

$method  = $_SERVER['REQUEST_METHOD'];
$input   = json_decode(file_get_contents('php://input'), true) ?? [];
$es_portal = isset($_GET['portal']) || isset($input['portal']);

// ── Autenticación ────────────────────────────────────────────
$usuario_id = null;
$cliente_id_sesion = null;

if ($es_portal) {
    if (empty($_SESSION['cliente_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'No autenticado']);
        exit;
    }
    $cliente_id_sesion = (int)$_SESSION['cliente_id'];
} else {
    require_once '../includes/auth.php';
    require_auth(['gerente', 'asesor']);
    $current    = get_auth_user();
    $usuario_id = $current['id'];
}

try {
    switch ($method) {

        // ── GET: listar mensajes ─────────────────────────────
        case 'GET':
            if ($es_portal) {
                $stmt = $pdo->prepare("
                    SELECT m.*, u.nombre AS nombre_asesor
                    FROM mensajes_cliente m
                    LEFT JOIN usuarios u ON u.id = m.usuario_id
                    WHERE m.cliente_id = ?
                    ORDER BY m.fecha ASC
                ");
                $stmt->execute([$cliente_id_sesion]);

                // Marcar como leídos los del asesor
                $pdo->prepare("
                    UPDATE mensajes_cliente SET leido = 1
                    WHERE cliente_id = ? AND remitente = 'asesor' AND leido = 0
                ")->execute([$cliente_id_sesion]);

            } else {
                $cid = (int)($_GET['cliente_id'] ?? 0);
                if (!$cid) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'cliente_id requerido']);
                    exit;
                }
                $stmt = $pdo->prepare("
                    SELECT m.*, u.nombre AS nombre_asesor
                    FROM mensajes_cliente m
                    LEFT JOIN usuarios u ON u.id = m.usuario_id
                    WHERE m.cliente_id = ?
                    ORDER BY m.fecha ASC
                ");
                $stmt->execute([$cid]);

                // Marcar como leídos los del cliente
                $pdo->prepare("
                    UPDATE mensajes_cliente SET leido = 1
                    WHERE cliente_id = ? AND remitente = 'cliente' AND leido = 0
                ")->execute([$cid]);
            }

            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        // ── POST: enviar mensaje ─────────────────────────────
        case 'POST':
            // Soportar tanto JSON como multipart/form-data (con archivo)
            $is_multipart = isset($_POST['cuerpo']) || isset($_FILES['archivo']);
            if ($is_multipart) {
                $asunto = sanitize($_POST['asunto'] ?? '');
                $cuerpo = sanitize($_POST['cuerpo'] ?? '');
                $es_portal = isset($_POST['portal']);
                if ($es_portal && empty($_SESSION['cliente_id'])) {
                    http_response_code(401); echo json_encode(['success'=>false,'error'=>'No autenticado']); exit;
                }
                if ($es_portal) $cliente_id_sesion = (int)$_SESSION['cliente_id'];
                if (!$es_portal && !$usuario_id) {
                    require_once '../includes/auth.php';
                    require_auth(['gerente','asesor']);
                    $current = get_auth_user();
                    $usuario_id = $current['id'];
                }
            } else {
                $asunto = sanitize($input['asunto'] ?? '');
                $cuerpo = sanitize($input['cuerpo'] ?? '');
            }

            // Procesar archivo adjunto si existe
            $archivos_data = [];

            if (!empty($_FILES['archivos'])) {
                $files = $_FILES['archivos'];
                $max_size = 100 * 1024 * 1024; // 100MB por archivo
                $allowed  = ['jpg','jpeg','png','gif','webp','pdf','doc','docx','xls','xlsx','txt','zip','rar','ppt','pptx','csv','mp4','mp3'];
                $count = is_array($files['name']) ? count($files['name']) : 1;

                for ($i = 0; $i < $count; $i++) {
                    $name  = is_array($files['name'])  ? $files['name'][$i]     : $files['name'];
                    $tmp   = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
                    $size  = is_array($files['size'])  ? $files['size'][$i]     : $files['size'];
                    $type  = is_array($files['type'])  ? $files['type'][$i]     : $files['type'];
                    $error = is_array($files['error']) ? $files['error'][$i]    : $files['error'];

                    if ($error !== UPLOAD_ERR_OK) continue;
                    if ($size > $max_size) { http_response_code(400); echo json_encode(['success'=>false,'error'=>"El archivo '{$name}' supera 100MB"]); exit; }
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed)) { http_response_code(400); echo json_encode(['success'=>false,'error'=>"Tipo de archivo no permitido: .{$ext}"]); exit; }

                    $nombre_unico = uniqid('msg_') . '.' . $ext;
                    $destino = __DIR__ . '/../uploads/mensajes/' . $nombre_unico;
                    if (move_uploaded_file($tmp, $destino)) {
                        $archivos_data[] = ['ruta' => 'uploads/mensajes/' . $nombre_unico, 'nombre' => $name, 'tipo' => $type];
                    }
                }
            }

            $archivo_ruta   = !empty($archivos_data) ? json_encode(array_column($archivos_data, 'ruta'))   : null;
            $archivo_nombre = !empty($archivos_data) ? json_encode(array_column($archivos_data, 'nombre')) : null;
            $archivo_tipo   = !empty($archivos_data) ? json_encode(array_column($archivos_data, 'tipo'))   : null;

            if (!$cuerpo && empty($archivos_data)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'El mensaje no puede estar vacío']);
                exit;
            }

            if ($es_portal) {
                // Cliente responde al asesor
                $cid = $cliente_id_sesion;

                $stmt = $pdo->prepare("
                    INSERT INTO mensajes_cliente (cliente_id, remitente, usuario_id, asunto, cuerpo, archivo_ruta, archivo_nombre, archivo_tipo)
                    VALUES (?, 'cliente', NULL, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$cid, $asunto, $cuerpo, $archivo_ruta, $archivo_nombre, $archivo_tipo]);

                // Obtener datos del cliente para notificar al asesor
                $stmtC = $pdo->prepare("SELECT nombre, email FROM clientes_portal WHERE id = ?");
                $stmtC->execute([$cid]);
                $cliente_data = $stmtC->fetch();

                // Notificar a TODOS los gerentes y asesores activos
                require_once '../includes/notifications.php';
                $stmtU = $pdo->query("SELECT id FROM usuarios WHERE activo = 1");
                $todos_usuarios = $stmtU->fetchAll();
                foreach ($todos_usuarios as $u) {
                    create_notification($pdo, $u['id'],
                        "Mensaje de cliente: {$cliente_data['nombre']}",
                        [
                            'detalle'          => $cuerpo ?: '[Archivo adjunto]',
                            'email_remitente'  => $cliente_data['email'],
                            'nombre_remitente' => $cliente_data['nombre'],
                            'tipo'             => 'mensaje',
                            'referencia_id'    => $cid,
                        ]
                    );
                }

                echo json_encode(['success' => true, 'message' => 'Mensaje enviado al asesor']);

            } else {
                // Asesor/gerente envía mensaje al cliente
                $cid = (int)($input['cliente_id'] ?? 0);
                if (!$cid) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'cliente_id requerido']);
                    exit;
                }

                // Obtener datos del cliente
                $stmtC = $pdo->prepare("SELECT nombre, email FROM clientes_portal WHERE id = ?");
                $stmtC->execute([$cid]);
                $cliente_data = $stmtC->fetch();
                if (!$cliente_data) {
                    http_response_code(404);
                    echo json_encode(['success' => false, 'error' => 'Cliente no encontrado']);
                    exit;
                }

                // Guardar mensaje
                $stmt = $pdo->prepare("
                    INSERT INTO mensajes_cliente (cliente_id, remitente, usuario_id, asunto, cuerpo, archivo_ruta, archivo_nombre, archivo_tipo)
                    VALUES (?, 'asesor', ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$cid, $usuario_id, $asunto, $cuerpo, $archivo_ruta, $archivo_nombre, $archivo_tipo]);

                // Enviar correo al cliente vía Resend
                $nombre_asesor = $current['nombre'] ?? 'Tu asesor';
                $html = "
                <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
                  <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
                    <h1 style='color:white;font-family:Georgia,serif;margin:0;font-size:20px;'>T&amp;F Inmobiliaria</h1>
                    <p style='color:rgba(255,255,255,0.8);margin:6px 0 0;font-size:13px;'>Mensaje de tu asesor</p>
                  </div>
                  <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
                    <p style='color:#333;margin-bottom:16px;'>Hola <strong>" . htmlspecialchars($cliente_data['nombre']) . "</strong>,</p>
                    " . ($asunto ? "<p style='font-weight:700;color:#1c1c1e;margin-bottom:12px;'>Asunto: " . htmlspecialchars($asunto) . "</p>" : "") . "
                    <div style='background:white;border-left:4px solid #1a7a4a;padding:16px 20px;border-radius:8px;margin-bottom:20px;line-height:1.7;color:#333;'>
                      " . nl2br(htmlspecialchars($cuerpo)) . "
                    </div>
                    <p style='color:#555;font-size:14px;'>Atentamente,<br><strong>" . htmlspecialchars($nombre_asesor) . "</strong><br>T&amp;F Asesoría y Consultoría Inmobiliaria</p>
                    <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
                    <p style='text-align:center;'>
                      <a href='" . BASE_URL . "/portal/login.php' style='display:inline-block;background:#1a7a4a;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;'>
                        Ver en mi portal
                      </a>
                    </p>
                    <p style='color:#aaa;font-size:12px;margin-top:16px;text-align:center;'>T&amp;F Inmobiliaria · Chiclayo, Perú · 932 359 551</p>
                  </div>
                </div>";

                $asunto_email = $asunto ?: 'Mensaje de tu asesor — T&F Inmobiliaria';
                send_mail($cliente_data['email'], $asunto_email, $html);

                echo json_encode(['success' => true, 'message' => 'Mensaje enviado y correo notificado al cliente']);
            }
            break;

        // ── GET no autenticado ───────────────────────────────
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    }

} catch (Exception $e) {
    http_response_code(500);
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Error interno del servidor';
    echo json_encode(['success' => false, 'error' => $msg]);
}
