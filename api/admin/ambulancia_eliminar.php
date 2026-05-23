<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents("php://input"), true) ?? []);
$id = $data['id_ambulancia'] ?? null;

if (!$id) jsonResponse(['success'=>false,'message'=>'Falta id_ambulancia'],400);

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare("DELETE FROM ambulancias WHERE id_ambulancia = :id");
    $stmt->execute([':id'=>$id]);

    jsonResponse(['success'=>true,'message'=>'Ambulancia eliminada']);
}
catch (Exception $e) {
    error_log("AMBULANCIA_ELIMINAR_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al eliminar ambulancia'],500);
}