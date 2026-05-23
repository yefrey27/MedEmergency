<?php
header('Content-Type: application/json');
require_once '../../config/config.php';
require_once '../../classes/Auth.php';
require_once '../../classes/HistorialClinico.php';

Auth::checkAccess(array('paramedico'));

if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('success' => false, 'message' => 'Método no permitido'));
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if(!isset($data['id_solicitud'])) {
    echo json_encode(array('success' => false, 'message' => 'ID de solicitud requerido'));
    exit();
}

$data['id_paramedico'] = $_SESSION['user_id'];

$historial = new HistorialClinico();
$result = $historial->registrar($data);

echo json_encode($result);
?>