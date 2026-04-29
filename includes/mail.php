<?php
if (!function_exists('send_mail')):
function send_mail(string $to, string $subject, string $html): bool {
    $data = [
        'from'    => 'T&F Inmobiliaria <onboarding@resend.dev>',
        'to'      => [$to],
        'subject' => $subject,
        'html'    => $html,
    ];

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . RESEND_API_KEY,
        ],
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $http_code >= 200 && $http_code < 300;
}

// ── Plantillas de correo ─────────────────────────────────────

function mail_confirmacion_cita(array $cita): string {
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Confirmación de Cita</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>{$cita['nombre']}</strong>,</p>
        <p style='color:#555;'>Tu solicitud de cita ha sido registrada exitosamente.</p>
        <div style='background:white;border-left:4px solid #1a7a4a;padding:16px;border-radius:8px;margin:20px 0;'>
          <p style='margin:4px 0;'><strong>Servicio:</strong> {$cita['tipo_servicio']}</p>
          <p style='margin:4px 0;'><strong>Fecha:</strong> " . date('d/m/Y', strtotime($cita['fecha'])) . "</p>
          <p style='margin:4px 0;'><strong>Referencia:</strong> <span style='color:#1a7a4a;font-weight:700;'>{$cita['numero_referencia']}</span></p>
        </div>
        <p style='color:#555;'>Nos pondremos en contacto contigo para confirmar el horario exacto.</p>
        <p style='color:#888;font-size:13px;'>T&F Inmobiliaria · Chiclayo, Perú · 932 359 551</p>
      </div>
    </div>";
}

function mail_estado_cita(array $cita): string {
    $estados = ['Confirmada' => '#1a7a4a', 'Cancelada' => '#c0392b', 'Reprogramada' => '#e67e22'];
    $color   = $estados[$cita['estado']] ?? '#333';
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:{$color};padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Actualización de Cita</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>{$cita['nombre']}</strong>,</p>
        <p style='color:#555;'>Tu cita con referencia <strong>{$cita['numero_referencia']}</strong> ha sido <strong style='color:{$color};'>{$cita['estado']}</strong>.</p>
        <p style='color:#555;'>Si tienes dudas, contáctanos al 932 359 551.</p>
        <p style='color:#888;font-size:13px;'>T&F Inmobiliaria · Chiclayo, Perú</p>
      </div>
    </div>";
}

function mail_acuse_tasacion(array $tasacion): string {
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Solicitud de Tasación Recibida</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>{$tasacion['nombre']}</strong>,</p>
        <p style='color:#555;'>Hemos recibido tu solicitud de tasación para el inmueble en <strong>{$tasacion['direccion']}</strong>.</p>
        <p style='color:#555;'>Un especialista te contactará en un plazo máximo de <strong>48 horas hábiles</strong>.</p>
        <p style='color:#888;font-size:13px;'>T&F Inmobiliaria · Chiclayo, Perú · 932 359 551</p>
      </div>
    </div>";
}

function mail_informe_tasacion(array $tasacion): string {
    $valor = 'S/ ' . number_format($tasacion['valor_estimado'], 2, '.', ',');
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Informe de Tasación</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>{$tasacion['nombre']}</strong>,</p>
        <p style='color:#555;'>Hemos completado la tasación de tu inmueble.</p>
        <div style='background:white;border-left:4px solid #c9a227;padding:16px;border-radius:8px;margin:20px 0;'>
          <p style='margin:4px 0;'><strong>Inmueble:</strong> {$tasacion['tipo_inmueble']} en {$tasacion['direccion']}</p>
          <p style='margin:4px 0;'><strong>Área:</strong> {$tasacion['area_m2']} m²</p>
          <p style='margin:8px 0 4px;font-size:18px;'><strong>Valor estimado: <span style='color:#1a7a4a;'>{$valor}</span></strong></p>
        </div>
        " . (!empty($tasacion['observaciones']) ? "<p style='color:#555;'><strong>Observaciones:</strong> {$tasacion['observaciones']}</p>" : "") . "
        <p style='color:#888;font-size:13px;'>Este es un valor referencial. T&F Inmobiliaria · Chiclayo, Perú</p>
      </div>
    </div>";
}

function mail_credenciales_cliente(array $cliente, string $password_plain): string {
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Acceso a tu Portal de Cliente</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>{$cliente['nombre']}</strong>,</p>
        <p style='color:#555;'>Tu cuenta en el portal de clientes de T&F Inmobiliaria ha sido creada.</p>
        <div style='background:white;border-left:4px solid #1a7a4a;padding:16px;border-radius:8px;margin:20px 0;'>
          <p style='margin:4px 0;'><strong>Email:</strong> {$cliente['email']}</p>
          <p style='margin:4px 0;'><strong>Contraseña:</strong> {$password_plain}</p>
          <p style='margin:4px 0;'><strong>Portal:</strong> <a href='" . BASE_URL . "/portal/login.php'>Ingresar al portal</a></p>
        </div>
        <p style='color:#888;font-size:13px;'>Por seguridad, cambia tu contraseña al ingresar. T&F Inmobiliaria · Chiclayo, Perú</p>
      </div>
    </div>";
}

function mail_avance_proceso(array $cliente): string {
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1a7a4a;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;'>T&F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;'>Actualización de tu Proceso</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;'>Hola <strong>{$cliente['nombre']}</strong>,</p>
        <p style='color:#555;'>Tu proceso ha avanzado a la etapa: <strong style='color:#1a7a4a;'>{$cliente['etapa_proceso']}</strong>.</p>
        <p style='color:#555;'>Ingresa a tu portal para ver los detalles: <a href='" . BASE_URL . "/portal/login.php'>Ver portal</a></p>
        <p style='color:#888;font-size:13px;'>T&F Inmobiliaria · Chiclayo, Perú · 932 359 551</p>
      </div>
    </div>";
}

/**
 * Plantilla para notificaciones internas al gerente/asesor.
 */
function mail_notificacion_interna(string $nombre, string $mensaje): string {
    $panel_url = BASE_URL . '/admin/index.php';
    return "
    <div style='font-family:DM Sans,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#1c1c1e;padding:24px;border-radius:12px 12px 0 0;text-align:center;'>
        <h1 style='color:white;font-family:Georgia,serif;margin:0;font-size:20px;'>T&amp;F Inmobiliaria</h1>
        <p style='color:rgba(255,255,255,0.6);margin:6px 0 0;font-size:13px;'>Notificación del Sistema</p>
      </div>
      <div style='background:#f9f9f9;padding:32px;border-radius:0 0 12px 12px;'>
        <p style='color:#333;margin-bottom:16px;'>Hola <strong>" . htmlspecialchars($nombre) . "</strong>,</p>
        <div style='background:white;border-left:4px solid #1a7a4a;padding:16px 20px;border-radius:8px;margin:0 0 20px;'>
          <p style='color:#1c1c1e;font-size:15px;margin:0;line-height:1.6;'>" . htmlspecialchars($mensaje) . "</p>
        </div>
        <a href='{$panel_url}'
           style='display:inline-block;background:#1a7a4a;color:white;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;'>
          Ver en el Panel
        </a>
        <p style='color:#aaa;font-size:12px;margin-top:24px;'>
          T&amp;F Inmobiliaria · Chiclayo, Perú · 932 359 551<br>
          Si no deseas recibir estos correos, ignora este mensaje.
        </p>
      </div>
    </div>";
}

endif; // function_exists('send_mail')
