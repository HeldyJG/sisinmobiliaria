<?php
if (!function_exists('sanitize')):
/**
 * Sanitiza un string de entrada.
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Formatea un precio en soles peruanos.
 */
function format_price(float $price): string {
    return 'S/ ' . number_format($price, 2, '.', ',');
}

/**
 * Genera un código de referencia único para citas.
 * Formato: TYF-YYYYMMDD-XXXX
 */
function generate_reference(): string {
    return 'TYF-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -4));
}

/**
 * Calcula los días transcurridos desde una fecha.
 */
function days_since(string $date): int {
    $then = new DateTime($date);
    $now  = new DateTime();
    return (int) $now->diff($then)->days;
}

/**
 * Genera un nombre de archivo único para uploads.
 */
function unique_filename(string $extension): string {
    return uniqid('tyf_', true) . '.' . strtolower($extension);
}

/**
 * Valida que un archivo subido sea imagen válida y no supere el tamaño máximo.
 * Retorna ['ok' => true] o ['ok' => false, 'error' => '...']
 */
function validate_image(array $file): array {
    $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Error al subir el archivo.'];
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['ok' => false, 'error' => 'La imagen supera el límite de 5MB.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed_mime, true)) {
        return ['ok' => false, 'error' => 'Tipo de archivo no permitido. Solo JPG, PNG o WEBP.'];
    }
    return ['ok' => true];
}

/**
 * Valida que un archivo subido sea PDF y no supere 10MB.
 */
function validate_pdf(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Error al subir el archivo.'];
    }
    if ($file['size'] > UPLOAD_MAX_SIZE_DOC) {
        return ['ok' => false, 'error' => 'El documento supera el límite de 10MB.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return ['ok' => false, 'error' => 'Solo se permiten archivos PDF.'];
    }
    return ['ok' => true];
}

/**
 * Detecta leads inactivos (> 7 días sin contacto) y crea notificaciones.
 */
function check_inactive_leads(PDO $pdo): void {
    $etapas_activas = ['Contactado', 'En Negociación', 'Propuesta Enviada'];
    $placeholders   = implode(',', array_fill(0, count($etapas_activas), '?'));
    $stmt = $pdo->prepare("
        SELECT l.id, l.nombre, l.agente_id
        FROM leads l
        WHERE l.etapa IN ($placeholders)
          AND l.agente_id IS NOT NULL
          AND (
            l.fecha_ultimo_contacto IS NULL
            OR l.fecha_ultimo_contacto < DATE_SUB(NOW(), INTERVAL 7 DAY)
          )
          AND NOT EXISTS (
            SELECT 1 FROM notificaciones n
            WHERE n.usuario_id = l.agente_id
              AND n.mensaje LIKE CONCAT('%lead #', l.id, '%inactividad%')
              AND n.fecha > DATE_SUB(NOW(), INTERVAL 7 DAY)
          )
    ");
    $stmt->execute($etapas_activas);
    $leads = $stmt->fetchAll();
    foreach ($leads as $lead) {
        create_notification(
            $pdo,
            $lead['agente_id'],
            "Seguimiento pendiente: lead #{$lead['id']} ({$lead['nombre']}) lleva más de 7 días sin actividad (inactividad)"
        );
    }
}

endif; // function_exists('sanitize')
