<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

$data = sanitizeInput(json_decode(file_get_contents("php://input"), true) ?? []);
$id = $data['id_usuario'] ?? null;
$activo = isset($data['activo']) ? (bool)$data['activo'] : null;

if (!$id || $activo === null) jsonResponse(['success'=>false,'message'=>'Faltan parámetros'],400);

try {
    $db = (new Database())->getConnection();
    $estado = $activo ? 'activo' : 'inactivo';

    $stmt = $db->prepare("UPDATE conductores SET estado = :estado WHERE id_conductor = :id");
    $stmt->execute([':estado'=>$estado, ':id'=>intval($id)]);

    jsonResponse(['success'=>true,'message'=>'Estado actualizado']);
} catch (Exception $e) {
    error_log("CONDUCTOR_TOGGLE_ERROR: " . $e->getMessage());
    jsonResponse(['success'=>false,'message'=>'Error al cambiar estado'],500);
}