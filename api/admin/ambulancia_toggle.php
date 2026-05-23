<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents("php://input"),true) ?? []);

$id = $data['id_ambulancia'] ?? null;
if (!$id || !isset($data['disponible'])) jsonResponse(['success'=>false,'message'=>'Faltan parámetros'],400);

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare("UPDATE ambulancias SET disponible=:d WHERE id_ambulancia=:id");
    $stmt->execute([
        ':d'=>$data['disponible'],
        ':id'=>$id
    ]);

    jsonResponse(['success'=>true,'message'=>'Estado actualizado']);
}
catch(Exception $e){
    error_log("AMBULANCIA_TOGGLE_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al cambiar estado'],500);
}
