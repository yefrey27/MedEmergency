<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $id = $_GET['id'] ?? 0;
    
    $stmt = $pdo->prepare("
        SELECT 
            p.*,
            a.placa as ambulancia_placa
        FROM paramedicos p
        LEFT JOIN ambulancias a ON p.id_paramedico = a.id_paramedico
        WHERE p.id_paramedico = ?
    ");
    $stmt->execute([$id]);
    $paramedico = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($paramedico) {
        unset($paramedico['password_hash']);
        echo json_encode([
            'success' => true,
            'paramedico' => $paramedico
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Paramédico no encontrado'
        ]);
    }

} catch (Exception $e) {
    error_log("Error en paramedico_detalle.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}