<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

$data = json_decode(file_get_contents('php://input'), true);

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM ambulancias WHERE id_paramedico = ?");
    $stmt->execute([$data['id_paramedico']]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['total'] > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'No se puede eliminar: tiene ambulancia asignada'
        ]);
        exit;
    }

    $stmt = $pdo->prepare("DELETE FROM paramedicos WHERE id_paramedico = ?");
    $stmt->execute([$data['id_paramedico']]);

    echo json_encode([
        'success' => true,
        'message' => 'Paramédico eliminado exitosamente'
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}