<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';

Auth::checkAccess(['paramedico']);

$input = json_decode(file_get_contents("php://input"), true);

if (!$input || !isset($input['id_solicitud'])) {
    echo json_encode([
        "success" => false,
        "message" => "ID de solicitud no recibido."
    ]);
    exit;
}

$id_solicitud = intval($input['id_solicitud']);
$id_paramedico = $_SESSION['user_id'];

$queryCheck = $conn->prepare("
    SELECT id_solicitud, estado, id_paramedico 
    FROM solicitudes
    WHERE id_solicitud = ?
");
$queryCheck->bind_param("i", $id_solicitud);
$queryCheck->execute();
$result = $queryCheck->get_result();

if ($result->num_rows === 0) {
    echo json_encode([
        "success" => false,
        "message" => "La solicitud no existe."
    ]);
    exit;
}

$data = $result->fetch_assoc();

if ($data['id_paramedico'] != $id_paramedico) {
    echo json_encode([
        "success" => false,
        "message" => "Esta solicitud no está asignada a usted."
    ]);
    exit;
}

$queryUpdate = $conn->prepare("
    UPDATE solicitudes
    SET estado = 'en_ubicacion',
        fecha_llegada_recogida = NOW()
    WHERE id_solicitud = ?
");
$queryUpdate->bind_param("i", $id_solicitud);

if ($queryUpdate->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Llegada marcada correctamente.",
        "estado" => "en_ubicacion",
        "hora" => date("Y-m-d H:i:s")
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Error al actualizar: " . $conn->error
    ]);
}
?>