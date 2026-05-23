<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/Seguimiento.php';

Auth::checkAccess(array('conductor'));

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false, 'message' => 'Método no permitido'));
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if(!isset($data['id_solicitud']) || !isset($data['latitud']) || !isset($data['longitud'])) {
    echo json_encode(array('success' => false, 'message' => 'Datos incompletos'));
    exit();
}

$seguimiento = new Seguimiento();
$result = $seguimiento->actualizarUbicacion(
    $data['id_solicitud'],
    $_SESSION['ambulancia_id'],
    array(
        'latitud' => $data['latitud'],
        'longitud' => $data['longitud'],
        'velocidad' => isset($data['velocidad']) ? $data['velocidad'] : null,
        'rumbo' => isset($data['rumbo']) ? $data['rumbo'] : null
    )
);

echo json_encode($result);
?>