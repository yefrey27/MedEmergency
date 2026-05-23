<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json');

try {

    if (empty($_GET['id'])) {
        echo json_encode(['success'=>false,'message'=>'Falta ID']);
        exit;
    }

    $idAmb = (int)$_GET['id'];

    $db = (new Database())->getConnection();

    // === 1. AMBULANCIA ===
    $stmt = $db->prepare("SELECT * FROM ambulancias WHERE id_ambulancia = :id");
    $stmt->execute([':id'=>$idAmb]);
    $ambulancia = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$ambulancia) {
        echo json_encode(['success'=>false,'message'=>'Ambulancia no encontrada']);
        exit;
    }

    // === 2. CONDUCTOR ===
    $stmt = $db->prepare("
        SELECT * FROM conductores 
        WHERE id_ambulancia = :id
        LIMIT 1
    ");
    $stmt->execute([':id'=>$idAmb]);
    $conductor = $stmt->fetch(PDO::FETCH_ASSOC);

    // === 3. PARAMÉDICO ===
    $stmt = $db->prepare("
        SELECT * FROM paramedicos 
        WHERE id_ambulancia = :id
        LIMIT 1
    ");
    $stmt->execute([':id'=>$idAmb]);
    $paramedico = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'=>true,
        'data'=>[
            'ambulancia'=>$ambulancia,
            'conductor'=>$conductor,
            'paramedico'=>$paramedico
        ]
    ]);

} catch (Exception $e) {

    echo json_encode([
        'success'=>false,
        'message'=>'Error en servidor'
    ]);
}
?>