<?php
if (!function_exists('create_notification')):

/**
 * Crea una notificación interna y envía correo al destinatario vía Resend.
 *
 * @param PDO    $pdo
 * @param int    $usuario_id      ID del usuario que recibe la notificación
 * @param string $mensaje         Texto corto (aparece en el badge)
 * @param array  $extra           Datos adicionales:
 *                                  - detalle:          texto largo con toda la info
 *                                  - email_remitente:  email del cliente/lead
 *                                  - nombre_remitente: nombre del cliente/lead
 *                                  - tipo:             'cita'|'lead'|'tasacion'|'cliente'|'sistema'
 *                                  - referencia_id:    ID del registro relacionado
 */
function create_notification(PDO $pdo, int $usuario_id, string $mensaje, array $extra = []): int {
    $detalle          = $extra['detalle']          ?? null;
    $email_remitente  = $extra['email_remitente']  ?? null;
    $nombre_remitente = $extra['nombre_remitente'] ?? null;
    $tipo             = $extra['tipo']             ?? 'sistema';
    $referencia_id    = $extra['referencia_id']    ?? null;

    $stmt = $pdo->prepare("
        INSERT INTO notificaciones
            (usuario_id, mensaje, detalle, email_remitente, nombre_remitente, tipo, referencia_id)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$usuario_id, $mensaje, $detalle, $email_remitente, $nombre_remitente, $tipo, $referencia_id]);
    $notif_id = (int)$pdo->lastInsertId();

    // Enviar correo al usuario si tiene email registrado
    try {
        $stmtU = $pdo->prepare("SELECT email, nombre FROM usuarios WHERE id = ? AND activo = 1");
        $stmtU->execute([$usuario_id]);
        $user = $stmtU->fetch();
        if ($user && !empty($user['email'])) {
            $html = mail_notificacion_interna($user['nombre'], $mensaje, $detalle ?? '');
            send_mail($user['email'], 'Nueva notificación — T&F Inmobiliaria', $html);
        }
    } catch (Exception $e) {
        // Silencioso — la notificación en BD ya fue guardada
    }

    return $notif_id;
}

/**
 * Obtiene las notificaciones de un usuario con todos los campos.
 */
function get_notifications(PDO $pdo, int $usuario_id, bool $solo_no_leidas = false): array {
    $sql = "SELECT * FROM notificaciones WHERE usuario_id = ?";
    if ($solo_no_leidas) $sql .= " AND leido = 0";
    $sql .= " ORDER BY leido ASC, fecha DESC LIMIT 30";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id]);
    return $stmt->fetchAll();
}

/**
 * Cuenta las notificaciones no leídas de un usuario.
 */
function count_unread(PDO $pdo, int $usuario_id): int {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM notificaciones WHERE usuario_id = ? AND leido = 0"
    );
    $stmt->execute([$usuario_id]);
    return (int) $stmt->fetchColumn();
}

endif; // function_exists('create_notification')
