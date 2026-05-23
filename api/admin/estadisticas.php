<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {

    $periodo = $_GET['periodo'] ?? 'mes';

    $fecha_inicio = match($periodo) {
        'hoy'       => "CURDATE()",
        'semana'    => "DATE_SUB(CURDATE(), INTERVAL 7 DAY)",
        'mes'       => "DATE_SUB(CURDATE(), INTERVAL 30 DAY)",
        'trimestre' => "DATE_SUB(CURDATE(), INTERVAL 90 DAY)",
        'ano'       => "DATE_SUB(CURDATE(), INTERVAL 365 DAY)",
        default     => "DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
    };

    /* =====================================
       1. SOLICITUDES POR DÍA
    ====================================== */
    $stmt = $pdo->query("
        SELECT DATE(fecha_solicitud) AS fecha, COUNT(*) AS total
        FROM solicitudes
        WHERE fecha_solicitud >= $fecha_inicio
        GROUP BY DATE(fecha_solicitud)
        ORDER BY fecha ASC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $dias = [];
    $solicitudes = [];

    foreach ($rows as $r) {
        $dias[] = date('d/m', strtotime($r['fecha']));
        $solicitudes[] = $r['total'];
    }

    /* =====================================
       2. TIPOS DE AMBULANCIA
    ====================================== */
    $stmt = $pdo->query("
        SELECT a.tipo_ambulancia, COUNT(*) AS total
        FROM solicitudes s
        INNER JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
        WHERE s.fecha_solicitud >= $fecha_inicio
        GROUP BY a.tipo_ambulancia
    ");

    $tipos = [0, 0, 0]; // basica, medicalizada, uci_movil

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $t) {
        if ($t['tipo_ambulancia'] === 'basica') $tipos[0] = (int)$t['total'];
        if ($t['tipo_ambulancia'] === 'medicalizada') $tipos[1] = (int)$t['total'];
        if ($t['tipo_ambulancia'] === 'uci_movil') $tipos[2] = (int)$t['total'];
    }

    /* =====================================
       3. MÉTODOS DE PAGO
    ====================================== */
    $stmt = $pdo->query("
        SELECT metodo_pago, COUNT(*) AS total
        FROM pagos
        WHERE fecha_pago >= $fecha_inicio
        GROUP BY metodo_pago
    ");

    $pagos = [0,0,0,0];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        if ($p['metodo_pago'] === 'efectivo')      $pagos[0] = (int)$p['total'];
        if ($p['metodo_pago'] === 'tarjeta')       $pagos[1] = (int)$p['total'];
        if ($p['metodo_pago'] === 'seguro')        $pagos[2] = (int)$p['total'];
        if ($p['metodo_pago'] === 'transferencia') $pagos[3] = (int)$p['total'];
    }

    /* =====================================
       4. TOP CONDUCTORES
    ====================================== */
    $stmt = $pdo->query("
        SELECT 
            c.nombre_completo,
            COUNT(s.id_solicitud) AS servicios_periodo,
            (SELECT COUNT(*) FROM solicitudes s2 
             WHERE s2.id_conductor = c.id_conductor) AS total_servicios,
            4.5 AS calificacion_promedio
        FROM conductores c
        INNER JOIN solicitudes s ON s.id_conductor = c.id_conductor
        WHERE s.fecha_solicitud >= $fecha_inicio
        GROUP BY c.id_conductor
        ORDER BY servicios_periodo DESC
        LIMIT 5
    ");

    $top_conductores = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* =====================================
       5. TOP PARAMÉDICOS
    ====================================== */
    $stmt = $pdo->query("
        SELECT 
            p.nombre_completo,
            COUNT(s.id_solicitud) AS servicios_periodo,
            (SELECT COUNT(*) FROM solicitudes s2 
             WHERE s2.id_paramedico = p.id_paramedico) AS total_servicios,
            4.5 AS calificacion_promedio
        FROM paramedicos p
        INNER JOIN solicitudes s ON s.id_paramedico = p.id_paramedico
        WHERE s.fecha_solicitud >= $fecha_inicio
        GROUP BY p.id_paramedico
        ORDER BY servicios_periodo DESC
        LIMIT 5
    ");

    $top_paramedicos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* =====================================
       RESPUESTA
    ====================================== */
    echo json_encode([
        'success' => true,
        'graficos' => [
            'dias'        => $dias,
            'solicitudes' => $solicitudes,
            'tipos'       => $tipos,
            'pagos'       => $pagos
        ],
        'rankings' => [
            'top_conductores' => $top_conductores,
            'top_paramedicos' => $top_paramedicos
        ]
    ]);


} catch (Exception $e) {

    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar estadísticas: ' . $e->getMessage()
    ]);
}