<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents("php://input"),true) ?? []);

$id = $data['id_usuario'] ?? null;
if (!$id) jsonResponse(['success'=>false,'message'=>'Falta id_usuario'],400);

try {
    $db = (new Database())->getConnection();

    $stmt = $db->prepare("DELETE FROM usuarios WHERE id_usuario = :id");
    $stmt->execute([':id'=>$id]);

    jsonResponse(['success'=>true,'message'=>'Usuario eliminado']);
}
catch (Exception $e) {
    error_log("USUARIO_ELIMINAR_ERROR: ".$e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al eliminar usuario'],500);
}