<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
            SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas,
            SUM(CASE WHEN estado IN ('buscando_ambulancia', 'asignada', 'aceptada', 'en_camino', 'en_ubicacion', 'paciente_abordado', 'en_traslado', 'llegada_destino') THEN 1 ELSE 0 END) as activas,
            AVG(CASE WHEN estado = 'completada' THEN TIMESTAMPDIFF(MINUTE, fecha_solicitud, fecha_finalizacion) END) as tiempo_promedio_minutos,
            AVG(CASE WHEN calificacion_usuario IS NOT NULL THEN calificacion_usuario END) as calificacion_promedio
        FROM solicitudes
        WHERE DATE(fecha_solicitud) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ");
    
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT 
            DATE(fecha_solicitud) as fecha,
            COUNT(*) as total
        FROM solicitudes
        WHERE fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(fecha_solicitud)
        ORDER BY fecha ASC
    ");
    
    $por_dia = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT 
            tipo_emergencia,
            COUNT(*) as total
        FROM solicitudes
        WHERE fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY tipo_emergencia
        ORDER BY total DESC
        LIMIT 10
    ");
    
    $por_tipo = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("
        SELECT 
            nivel_urgencia,
            COUNT(*) as total
        FROM solicitudes
        WHERE fecha_solicitud >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY nivel_urgencia
    ");
    
    $por_urgencia = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'por_dia' => $por_dia,
        'por_tipo' => $por_tipo,
        'por_urgencia' => $por_urgencia
    ]);

} catch (Exception $e) {
    error_log("Error en solicitud_estadisticas.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}