<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents('php://input'),true) ?? []);
$id = $data['id_solicitud'] ?? null;

if (!$id) jsonResponse(['success'=>false,'message'=>'Falta id_solicitud'],400);

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare("DELETE FROM solicitudes WHERE id_solicitud=:id");
    $stmt->execute([':id'=>$id]);

    jsonResponse(['success'=>true,'message'=>'Solicitud eliminada']);
}
catch(Exception $e){
    error_log("SOLICITUD_ELIMINAR_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al eliminar solicitud'],500);
}
