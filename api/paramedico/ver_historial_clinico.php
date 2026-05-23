<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/HistorialClinico.php';

Auth::checkAccess(['paramedico', 'admin']);

if(!isset($_GET['id_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'ID de usuario requerido']);
    exit();
}

try {
    $historial = new HistorialClinico();
    $data = $historial->obtenerHistorialUsuario($_GET['id_usuario']);
    
    echo json_encode([
        'success' => true,
        'historial' => $data
    ]);
    
} catch(Exception $e) {
    error_log("Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al obtener historial']);
}
?>