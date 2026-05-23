<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

$data = json_decode(file_get_contents('php://input'), true);

try {
    if (empty($data['id_solicitud'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID de solicitud no especificado'
        ]);
        exit;
    }

    $motivo = $data['motivo_cancelacion'] ?? 'Cancelada por administrador';

    $stmt = $pdo->prepare("
        UPDATE solicitudes 
        SET estado = 'cancelada',
            motivo_cancelacion = ?,
            fecha_cancelacion = NOW()
        WHERE id_solicitud = ?
    ");
    
    $stmt->execute([$motivo, $data['id_solicitud']]);

    $stmt = $pdo->prepare("
        UPDATE ambulancias a
        INNER JOIN solicitudes s ON a.id_ambulancia = s.id_ambulancia
        SET a.disponible = 1
        WHERE s.id_solicitud = ?
    ");
    $stmt->execute([$data['id_solicitud']]);

    echo json_encode([
        'success' => true,
        'message' => 'Solicitud cancelada exitosamente'
    ]);

} catch (Exception $e) {
    error_log("Error en solicitud_cancelar.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}