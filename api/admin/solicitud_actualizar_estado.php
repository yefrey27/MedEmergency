<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents('php://input'),true) ?? []);

$id = $data['id_solicitud'] ?? null;
$estado = $data['estado'] ?? null;

if (!$id || !$estado) 
    jsonResponse(['success'=>false,'message'=>'Faltan parámetros'],400);

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare("UPDATE solicitudes SET estado=:estado WHERE id_solicitud=:id");
    $stmt->execute([
        ':estado'=>$estado,
        ':id'=>$id
    ]);

    jsonResponse(['success'=>true,'message'=>'Estado actualizado']);
} 
catch(Exception $e){
    error_log("SOLICITUD_ESTADO_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al actualizar estado'],500);
}