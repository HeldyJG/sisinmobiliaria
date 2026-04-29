<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/notifications.php';
require_once '../includes/mail.php';

header('Content-Type: application/json');

require_auth(['gerente', 'asesor']);
$current = get_auth_user();
$method  = $_SERVER['REQUEST_METHOD'];
$input   = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($method) {

        // ── GET: listar o contar ───────────────────────────────
        case 'GET':
            $action = $_GET['action'] ?? 'list';

            if ($action === 'count') {
                echo json_encode(['success' => true, 'data' => ['unread' => count_unread($pdo, $current['id'])]]);
                exit;
            }

            $stmt = $pdo->prepare("
                SELECT id, mensaje, detalle, email_remitente, nombre_remitente,
                       tipo, referencia_id, leido, fecha
                FROM notificaciones
                WHERE usuario_id = ?
                ORDER BY leido ASC, fecha DESC
                LIMIT 30
            ");
            $stmt->execute([$current['id']]);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        // ── PUT: marcar leída (una o todas) ───────────────────
        case 'PUT':
            $action = $input['action'] ?? '';

            if ($action === 'mark_all_read') {
                $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE usuario_id = ?")
                    ->execute([$current['id']]);
                echo json_encode(['success' => true]);
                exit;
            }

            $id = (int)($input['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE id = ? AND usuario_id = ?")
                ->execute([$id, $current['id']]);
            echo json_encode(['success' => true]);
            break;

        // ── DELETE: eliminar notificación ─────────────────────
        case 'DELETE':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'ID requerido']); exit; }

            $pdo->prepare("DELETE FROM notificaciones WHERE id = ? AND usuario_id = ?")
                ->execute([$id, $current['id']]);
            echo json_encode(['success' => true]);
            break;

        // ── POST: responder correo al cliente ─────────────────
        case 'POST':
            $notif_id  = (int)($input['notif_id']   ?? 0);
            $para      = trim($input['para']         ?? '');
            $asunto    = trim($input['asunto']       ?? '');
            $cuerpo    = trim($input['cuerpo']       ?? '');
            $cliente_id_resp = ($input['cliente_id'] ?? null) ? (int)$input['cliente_id'] : null;

            if (!$notif_id || !$para || !$cuerpo) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'notif_id, para y cuerpo son requeridos']);
                exit;
            }

            if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'El correo destino no es válido']);
                exit;
            }

            // Verificar que la notificación pertenece al usuario
            $stmtN = $pdo->prepare("SELECT id, nombre_remitente FROM notificaciones WHERE id = ? AND usuario_id = ?");
            $stmtN->execute([$notif_id, $current['id']]);
            $notif = $stmtN->fetch();
            if (!$notif) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Notificación no encontrada']);
                exit;
            }

            // Construir HTML del correo de respuesta
            $nombre_dest = htmlspecialchars($notif['nombre_remitente'] ?? 'Cliente');
            $asunto_final = $asunto ?: 'Respuesta de T&F Inmobiliaria';
            $html = "
            <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
              <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
                <h1 style='color:white;font-family:Georgia,serif;margin:0;font-size:20px;'>T&amp;F Inmobiliaria</h1>
                <p style='color:rgba(255,255,255,0.8);margin:6px 0 0;font-size:13px;'>Respuesta de tu asesor</p>
              </div>
              <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
                <p style='color:#333;margin-bottom:16px;'>Hola <strong>{$nombre_dest}</strong>,</p>
                <div style='background:white;border-left:4px solid #1a7a4a;padding:16px 20px;border-radius:8px;margin-bottom:20px;line-height:1.7;color:#333;'>
                  " . nl2br(htmlspecialchars($cuerpo)) . "
                </div>
                <p style='color:#555;font-size:14px;'>Atentamente,<br><strong>" . htmlspecialchars($current['nombre']) . "</strong><br>T&amp;F Inmobiliaria</p>
                <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
                <p style='color:#aaa;font-size:12px;'>T&amp;F Inmobiliaria · Chiclayo, Perú · 932 359 551</p>
              </div>
            </div>";

            $enviado = send_mail($para, $asunto_final, $html);

            if ($enviado) {
                // Marcar la notificación como leída al responder
                $pdo->prepare("UPDATE notificaciones SET leido = 1 WHERE id = ?")
                    ->execute([$notif_id]);

                // Si el remitente es un cliente del portal, guardar también en mensajes_cliente
                // Primero intentar con cliente_id enviado desde el JS
                $cid_para_msg = $cliente_id_resp;

                // Si no viene, buscar por email
                if (!$cid_para_msg) {
                    $stmtCliente = $pdo->prepare("SELECT id FROM clientes_portal WHERE email = ? AND activo = 1");
                    $stmtCliente->execute([$para]);
                    $clientePortal = $stmtCliente->fetch();
                    if ($clientePortal) $cid_para_msg = $clientePortal['id'];
                }

                if ($cid_para_msg) {
                    $pdo->prepare("
                        INSERT INTO mensajes_cliente (cliente_id, remitente, usuario_id, asunto, cuerpo)
                        VALUES (?, 'asesor', ?, ?, ?)
                    ")->execute([$cid_para_msg, $current['id'], $asunto_final, $cuerpo]);
                }

                echo json_encode(['success' => true, 'message' => 'Correo enviado correctamente a ' . $para]);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'No se pudo enviar el correo. Verifica la configuración de Resend.']);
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
