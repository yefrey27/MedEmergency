<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    if (!isset($_GET['id'])) {
        throw new Exception("ID obligatorio");
    }

    $id = intval($_GET['id']);

    $stmt = $pdo->prepare("
        SELECT 
            id_usuario,
            nombre_completo,
            email,
            telefono,
            tipo_sangre,
            estado,
            fecha_registro
        FROM usuarios
        WHERE id_usuario = ?
        LIMIT 1
    ");
    $stmt->execute([$id]);

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        throw new Exception("Usuario no encontrado");
    }

    echo json_encode([
        "success" => true,
        "usuario" => $usuario
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Error: " . $e->getMessage()
    ]);
}