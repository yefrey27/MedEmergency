<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $estado = $_GET['estado'] ?? '';
    $fecha = $_GET['fecha'] ?? '';
    
    $query = "
        SELECT 
            s.*,
            u.nombre_completo as usuario_nombre,
            u.telefono as usuario_telefono,
            a.placa as ambulancia_placa,
            a.tipo_ambulancia as ambulancia_tipo,
            c.nombre_completo as conductor_nombre,
            p.nombre_completo as paramedico_nombre
        FROM solicitudes s
        INNER JOIN usuarios u ON s.id_usuario = u.id_usuario
        LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
        LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
        LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($estado) {
        $query .= " AND s.estado = ?";
        $params[] = $estado;
    }
    
    if ($fecha) {
        $query .= " AND DATE(s.fecha_solicitud) = ?";
        $params[] = $fecha;
    }
    
    $query .= " ORDER BY s.fecha_solicitud DESC LIMIT 200";
    
    error_log("Query solicitudes: " . $query);
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    error_log("Solicitudes encontradas: " . count($solicitudes));
    
    echo json_encode([
        'success' => true,
        'solicitudes' => $solicitudes,
        'total' => count($solicitudes)
    ]);

} catch (Exception $e) {
    error_log("Error en solicitudes.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar solicitudes: ' . $e->getMessage()
    ]);
}