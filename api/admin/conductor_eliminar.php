<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$in = sanitizeInput(json_decode(file_get_contents("php://input"),true) ?? []);
$id = $in['id_usuario'] ?? null;

if (!$id) jsonResponse(['success'=>false,'message'=>'Falta id_usuario'],400);

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare("DELETE FROM conductores WHERE id_conductor=:id");
    $stmt->execute([':id'=>$id]);

    jsonResponse(['success'=>true,'message'=>'Conductor eliminado']);
}
catch(Exception $e){
    error_log("ELIMINAR_CONDUCTOR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al eliminar'],500);
}