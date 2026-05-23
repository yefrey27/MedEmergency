<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

$data = json_decode(file_get_contents('php://input'), true);

try {
    $estado = $data['activo'] ? 'activo' : 'inactivo';
    
    $stmt = $pdo->prepare("UPDATE paramedicos SET estado = ? WHERE id_paramedico = ?");
    $stmt->execute([$estado, $data['id_paramedico']]);

    echo json_encode([
        'success' => true,
        'message' => 'Estado actualizado exitosamente'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}