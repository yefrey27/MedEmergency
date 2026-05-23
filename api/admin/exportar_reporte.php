<?php
require_once '../../config/config.php';
require_once '../../config/database.php';

header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    $db = (new Database())->getConnection();

    $periodo = $_GET['periodo'] ?? 'mes';

    switch ($periodo) {
        case 'hoy':
            $where = "DATE(s.fecha_solicitud) = CURDATE()";
            break;
        case 'semana':
            $where = "YEARWEEK(s.fecha_solicitud, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'mes':
            $where = "YEAR(s.fecha_solicitud) = YEAR(CURDATE()) AND MONTH(s.fecha_solicitud) = MONTH(CURDATE())";
            break;
        case 'trimestre':
            $where = "s.fecha_solicitud >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";
            break;
        case 'ano':
            $where = "YEAR(s.fecha_solicitud) = YEAR(CURDATE())";
            break;
        default:
            $where = "1=1";
    }

    // =====================================================
    // 1 SOLICITUDES POR DÍA (GRÁFICO LÍNEA)
    // =====================================================
    $stmt = $db->prepare("
        SELECT DATE(s.fecha_solicitud) AS fecha, COUNT(*) AS total
        FROM solicitudes s
        WHERE $where
        GROUP BY DATE(s.fecha_solicitud)
        ORDER BY fecha ASC
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $dias = [];
    $cantidades = [];

    foreach ($rows as $r) {
        $dias[] = $r['fecha'];
        $cantidades[] = (int)$r['total'];
    }

    // =====================================================
    // 2 TIPOS DE AMBULANCIA (DOUGHNUT)
    // =====================================================
    $stmt = $db->prepare("
        SELECT tipo_ambulancia, COUNT(*) AS total
        FROM ambulancias
        GROUP BY tipo_ambulancia
    ");
    $stmt->execute();
    $tiposRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $tipos = [
        'basica' => 0,
        'medicalizada' => 0,
        'uci_movil' => 0
    ];

    foreach ($tiposRows as $t) {
        $tipo = strtolower($t['tipo_ambulancia']);
        if (isset($tipos[$tipo])) {
            $tipos[$tipo] = (int)$t['total'];
        }
    }

    // =====================================================
    // 3 MÉTODOS DE PAGO (PIE)
    // =====================================================
    $stmt = $db->prepare("
        SELECT metodo_pago, COUNT(*) AS total
        FROM solicitudes
        WHERE metodo_pago IS NOT NULL
        GROUP BY metodo_pago
    ");
    $stmt->execute();
    $pagosRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pagos = [
        'efectivo' => 0,
        'tarjeta' => 0,
        'seguro' => 0,
        'transferencia' => 0
    ];

    foreach ($pagosRows as $p) {
        $m = strtolower($p['metodo_pago']);
        if (isset($pagos[$m])) {
            $pagos[$m] = (int)$p['total'];
        }
    }

    // =====================================================
    // 4 TOP 5 CONDUCTORES
    // =====================================================
    $stmt = $db->prepare("
        SELECT c.id_conductor, c.nombre_completo,
            COUNT(s.id_solicitud) AS total_servicios,
            COALESCE(AVG(s.calificacion), 0) AS calificacion_promedio
        FROM conductores c
        LEFT JOIN solicitudes s ON s.id_conductor = c.id_conductor
        GROUP BY c.id_conductor
        ORDER BY total_servicios DESC
        LIMIT 5
    ");
    $stmt->execute();
    $topConductores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // =====================================================
    // 5 TOP 5 PARAMÉDICOS
    // =====================================================
    $stmt = $db->prepare("
        SELECT p.id_paramedico, p.nombre_completo,
            COUNT(s.id_solicitud) AS total_servicios,
            COALESCE(AVG(s.calificacion), 0) AS calificacion_promedio
        FROM paramedicos p
        LEFT JOIN solicitudes s ON s.id_paramedico = p.id_paramedico
        GROUP BY p.id_paramedico
        ORDER BY total_servicios DESC
        LIMIT 5
    ");
    $stmt->execute();
    $topParamedicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,

        'graficos' => [
            'dias' => $dias,
            'solicitudes' => $cantidades,
            'tipos' => array_values($tipos),
            'pagos' => array_values($pagos)
        ],

        'rankings' => [
            'top_conductores' => $topConductores,
            'top_paramedicos' => $topParamedicos
        ]
    ]);

} catch (Exception $e) {
    error_log("❌ ERROR ESTADISTICAS: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>