<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$action = $_GET['action'] ?? 'stats';

// CSV exports send different headers
$is_csv = in_array($action, ['csv_leads', 'csv_propiedades']);

if (!$is_csv) {
    header('Content-Type: application/json');
}

require_auth(['gerente']);

try {
    switch ($action) {
        case 'stats':
            // Total leads por etapa
            $stmt = $pdo->query("SELECT etapa, COUNT(*) AS total FROM leads GROUP BY etapa");
            $leads_etapa = $stmt->fetchAll();

            // Propiedades disponibles / vendidas
            $stmt = $pdo->query("SELECT estado, COUNT(*) AS total FROM propiedades GROUP BY estado");
            $props = $stmt->fetchAll();

            // Citas del mes
            $stmt = $pdo->query("SELECT COUNT(*) FROM citas WHERE MONTH(fecha_registro) = MONTH(NOW()) AND YEAR(fecha_registro) = YEAR(NOW())");
            $citas_mes = (int)$stmt->fetchColumn();

            // Tasa de conversión: Cerrado Ganado / total leads * 100
            $stmt = $pdo->query("SELECT COUNT(*) FROM leads");
            $total_leads = (int)$stmt->fetchColumn();
            $stmt = $pdo->query("SELECT COUNT(*) FROM leads WHERE etapa = 'Cerrado Ganado'");
            $ganados = (int)$stmt->fetchColumn();
            $tasa = $total_leads > 0 ? round($ganados / $total_leads * 100, 1) : 0;

            echo json_encode([
                'success' => true,
                'data' => [
                    'leads_etapa'   => $leads_etapa,
                    'propiedades'   => $props,
                    'citas_mes'     => $citas_mes,
                    'total_leads'   => $total_leads,
                    'tasa_conversion' => $tasa,
                ]
            ]);
            break;

        case 'leads_por_mes':
            $stmt = $pdo->query("
                SELECT DATE_FORMAT(fecha_registro, '%Y-%m') AS mes,
                       DATE_FORMAT(fecha_registro, '%b %Y') AS mes_label,
                       COUNT(*) AS total
                FROM leads
                WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY mes
                ORDER BY mes ASC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
            break;

        case 'fuentes_leads':
            $stmt = $pdo->query("SELECT COUNT(*) AS total FROM leads");
            $total = (int)$stmt->fetchColumn();
            $stmt = $pdo->query("SELECT fuente, COUNT(*) AS total FROM leads GROUP BY fuente ORDER BY total DESC");
            $fuentes = $stmt->fetchAll();
            foreach ($fuentes as &$f) {
                $f['porcentaje'] = $total > 0 ? round($f['total'] / $total * 100, 1) : 0;
            }
            echo json_encode(['success' => true, 'data' => $fuentes]);
            break;

        case 'csv_leads':
            $fecha_inicio = $_GET['fecha_inicio'] ?? '';
            $fecha_fin    = $_GET['fecha_fin'] ?? '';

            $where = ['1=1'];
            $params = [];
            if ($fecha_inicio) { $where[] = 'l.fecha_registro >= ?'; $params[] = $fecha_inicio . ' 00:00:00'; }
            if ($fecha_fin)    { $where[] = 'l.fecha_registro <= ?'; $params[] = $fecha_fin . ' 23:59:59'; }
            $whereStr = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT l.id, l.nombre, l.email, l.telefono, l.fuente, l.estado, l.etapa,
                       u.nombre AS agente, p.titulo AS propiedad, l.fecha_registro
                FROM leads l
                LEFT JOIN usuarios u ON u.id = l.agente_id
                LEFT JOIN propiedades p ON p.id = l.propiedad_id
                WHERE $whereStr
                ORDER BY l.fecha_registro DESC
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="leads_' . date('Ymd') . '.csv"');
            header('Pragma: no-cache');

            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
            fputcsv($out, ['ID', 'Nombre', 'Email', 'Teléfono', 'Fuente', 'Estado', 'Etapa', 'asesor', 'Propiedad', 'Fecha Registro']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['id'], $row['nombre'], $row['email'], $row['telefono'],
                    $row['fuente'], $row['estado'], $row['etapa'], $row['asesor'],
                    $row['propiedad'], $row['fecha_registro']
                ]);
            }
            fclose($out);
            exit;

        case 'csv_propiedades':
            $fecha_inicio = $_GET['fecha_inicio'] ?? '';
            $fecha_fin    = $_GET['fecha_fin'] ?? '';

            $where = ['1=1'];
            $params = [];
            if ($fecha_inicio) { $where[] = 'p.fecha_pub >= ?'; $params[] = $fecha_inicio . ' 00:00:00'; }
            if ($fecha_fin)    { $where[] = 'p.fecha_pub <= ?'; $params[] = $fecha_fin . ' 23:59:59'; }
            $whereStr = implode(' AND ', $where);

            $stmt = $pdo->prepare("
                SELECT p.id, p.titulo, p.tipo, p.precio, p.ubicacion, p.area_m2,
                       p.dormitorios, p.banos, p.estado, u.nombre AS agente, p.fecha_pub
                FROM propiedades p
                LEFT JOIN usuarios u ON u.id = p.agente_id
                WHERE $whereStr
                ORDER BY p.fecha_pub DESC
            ");
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="propiedades_' . date('Ymd') . '.csv"');
            header('Pragma: no-cache');

            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['ID', 'Título', 'Tipo', 'Precio', 'Ubicación', 'Área m²', 'Dormitorios', 'Baños', 'Estado', 'asesor', 'Fecha Publicación']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['id'], $row['titulo'], $row['tipo'], $row['precio'],
                    $row['ubicacion'], $row['area_m2'], $row['dormitorios'],
                    $row['banos'], $row['estado'], $row['asesor'], $row['fecha_pub']
                ]);
            }
            fclose($out);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    }
} catch (Exception $e) {
    http_response_code(500);
    $msg = APP_ENV === 'development' ? $e->getMessage() : 'Error interno del servidor';
    echo json_encode(['success' => false, 'error' => $msg]);
}

