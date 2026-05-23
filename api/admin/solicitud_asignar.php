<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents('php://input'),true) ?? []);

$id = $data['id_solicitud'] ?? null;
$ambu = $data['id_ambulancia'] ?? null;
$con = $data['id_conductor'] ?? null;
$par = $data['id_paramedico'] ?? null;

if (!$id) jsonResponse(['success'=>false,'message'=>'Falta id_solicitud'],400);

try {
    $db = (new Database())->getConnection();

    $sql = "UPDATE solicitudes 
            SET id_ambulancia=:a, id_conductor=:c, id_paramedico=:p, estado='asignada'
            WHERE id_solicitud=:id";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':a'=>$ambu,
        ':c'=>$con,
        ':p'=>$par,
        ':id'=>$id
    ]);

    jsonResponse(['success'=>true,'message'=>'Solicitud asignada']);
}
catch(Exception $e){
    error_log("SOLICITUD_ASIGNAR_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al asignar solicitud'],500);
}