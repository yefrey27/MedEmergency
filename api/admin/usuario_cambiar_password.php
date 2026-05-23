<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id_usuario']) ? (int)$input['id_usuario'] : 0;
    $newpass = isset($input['new_password']) ? trim($input['new_password']) : '';

    if (!$id) throw new Exception('ID inválido');
    if (strlen($newpass) < 8) throw new Exception('La contraseña debe tener al menos 8 caracteres');

    $hash = password_hash($newpass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?");
    $stmt->execute([$hash, $id]);

    echo json_encode(['success'=>true,'message'=>'Contraseña actualizada']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}