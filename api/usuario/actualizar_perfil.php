<?php
chdir(__DIR__);
header("Content-Type: application/json");

require_once "../../config/config.php";
require_once "../../classes/Auth.php";
Auth::checkAccess(['usuario']);

$user_id = $_SESSION['user_id'] ?? 0;

if (!$user_id) {
    echo json_encode([
        "success" => false,
        "message" => "No autenticado."
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$nombre   = trim($data['nombre'] ?? "");
$telefono = trim($data['telefono'] ?? "");
$sangre   = trim($data['tipo_sangre'] ?? "");

if (!$nombre) {
    echo json_encode(["success" => false, "message" => "El nombre no puede estar vacío."]);
    exit;
}

try {

    $sql = "UPDATE usuarios 
            SET nombre_completo = :nombre,
                telefono = :telefono,
                tipo_sangre = :sangre
            WHERE id_usuario = :id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombre'   => $nombre,
        ':telefono' => $telefono,
        ':sangre'   => $sangre,
        ':id'       => $user_id
    ]);

    $_SESSION['user_name'] = $nombre;
    $_SESSION['user_telefono'] = $telefono;
    $_SESSION['user_tipo_sangre'] = $sangre;

    echo json_encode([
        "success" => true,
        "message" => "Perfil actualizado correctamente"
    ]);

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Error SQL: " . $e->getMessage()
    ]);
}