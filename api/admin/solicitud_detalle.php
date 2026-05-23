<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("
        SELECT 
            s.*,
            u.nombre_completo as usuario_nombre,
            u.email as usuario_email,
            u.telefono as usuario_telefono,
            u.tipo_sangre,
            u.alergias,
            u.enfermedades_cronicas,
            u.medicamentos_actuales,
            u.contacto_emergencia,
            u.telefono_emergencia,
            a.placa as ambulancia_placa,
            a.tipo_ambulancia as ambulancia_tipo,
            a.marca as ambulancia_marca,
            a.modelo as ambulancia_modelo,
            c.nombre_completo as conductor_nombre,
            c.telefono as conductor_telefono,
            c.numero_licencia as conductor_licencia,
            p.nombre_completo as paramedico_nombre,
            p.telefono as paramedico_telefono,
            p.numero_registro_profesional as paramedico_registro
        FROM solicitudes s
        INNER JOIN usuarios u ON s.id_usuario = u.id_usuario
        LEFT JOIN ambulancias a ON s.id_ambulancia = a.id_ambulancia
        LEFT JOIN conductores c ON s.id_conductor = c.id_conductor
        LEFT JOIN paramedicos p ON s.id_paramedico = p.id_paramedico
        WHERE s.id_solicitud = ?
    ");
    
    $stmt->execute([$id]);
    $solicitud = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($solicitud) {
        echo json_encode([
            'success' => true,
            'solicitud' => $solicitud
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Solicitud no encontrada'
        ]);
    }

} catch (Exception $e) {
    error_log("Error en solicitud_detalle.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}