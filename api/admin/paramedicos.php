<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $disponibles = isset($_GET['disponibles']) ? true : false;
    
    $query = "
        SELECT 
            p.*,
            a.placa AS ambulancia_placa
        FROM paramedicos p
        LEFT JOIN ambulancias a ON p.id_ambulancia = a.id_ambulancia
        WHERE 1=1
    ";
    
    if ($disponibles) {
        $query .= " AND p.id_ambulancia IS NULL AND p.estado = 'activo'";
    }
    
    $query .= " ORDER BY p.nombre_completo ASC";
    
    error_log("Query paramedicos: " . $query);
    
    $stmt = $pdo->query($query);
    $paramedicos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($paramedicos as &$p) {
        unset($p['password_hash']);
    }
    
    error_log("Paramedicos encontrados: " . count($paramedicos));
    
    echo json_encode([
        'success' => true,
        'paramedicos' => $paramedicos
    ]);

} catch (Exception $e) {
    error_log("Error en paramedicos.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar paramédicos: ' . $e->getMessage()
    ]);
}