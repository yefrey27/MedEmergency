<?php
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

header('Content-Type: application/json');
Auth::checkAccess(['admin']);

try {
    $input = json_decode(file_get_contents("php://input"), true);

    if (!$input) {
        throw new Exception("JSON inválido");
    }

    $id = intval($input['id_usuario']);

    $stmt = $pdo->prepare("
        UPDATE usuarios SET
            nombre_completo = :nombre,
            email = :email,
            telefono = :telefono,
            tipo_sangre = :sangre,
            estado = :estado
        WHERE id_usuario = :id
    ");

    $ok = $stmt->execute([
        ":nombre" => $input['nombre_completo'],
        ":email"  => $input['email'],
        ":telefono" => $input['telefono'],
        ":sangre" => $input['tipo_sangre'],
        ":estado" => $input['estado'],
        ":id" => $id
    ]);

    echo json_encode([
        "success" => $ok,
        "message" => $ok ? "Usuario actualizado" : "No se pudo actualizar"
    ]);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => "Error: " . $e->getMessage()
    ]);
}