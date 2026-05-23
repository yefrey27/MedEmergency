<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = isset($input['id_usuario']) ? (int)$input['id_usuario'] : 0;
    $force = isset($input['force']) && $input['force'] == true;

    if (!$id) throw new Exception('ID de usuario inválido');

    if ($force) {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("UPDATE usuarios SET estado = 'inactivo' WHERE id_usuario = ?");
        $stmt->execute([$id]);
    }

    echo json_encode(['success'=>true, 'message' => $force ? 'Usuario eliminado' : 'Usuario marcado como inactivo']);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}